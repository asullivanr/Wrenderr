#!/bin/sh
# Run only in a disposable container from the image being packaged.
set -eu
cd /sources
sed -i 's/^Types: deb$/Types: deb-src/;s|http://deb.debian.org|https://deb.debian.org|' /etc/apt/sources.list.d/debian.sources
apt-get -o APT::Update::Error-Mode=any -qq update
dpkg-query -W -f='${Package}\t${Version}\t${source:Package}=${source:Version}\n' > packages.tsv
cut -f3 packages.tsv | sort -u > versions.txt
while read -r name rest; do
    test -s "/usr/share/doc/$name/copyright" || { echo "Missing copyright for $name" >&2; exit 1; }
done < packages.tsv
# Request exact source versions, including Debian patches. Never unpack or build them.
set -- $(cat versions.txt)
apt-get -qq --print-uris --only-source source "$@" > /tmp/uris
awk '$4 ~ /^SHA256:/ {print substr($4,8) "  " $2}' /tmp/uris > SHA256SUMS
test -s SHA256SUMS
apt-get -qq --download-only --only-source source "$@"
sha256sum --quiet -c SHA256SUMS
test "$(find . -name '*.dsc' | wc -l)" -eq "$(wc -l < versions.txt)"
