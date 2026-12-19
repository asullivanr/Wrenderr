# Wrenderr - Licensing

Copyright © 2026 Andrew Sullivan

Wrenderr is free software licensed under the [GNU Affero General Public License, version 3 only](../LICENSE) (`AGPL-3.0-only`), without warranty to the extent permitted by law. This guide summarizes the license. The license text governs.

## Hosting and redistribution

Commercial hosting and redistribution are permitted. If you modify Wrenderr and users interact with your version remotely over a network, prominently offer those users free access to the corresponding source of that version over the network (section 13). You do not need to submit your changes upstream.

When sharing copies, preserve applicable copyright and license notices, include the license and identify changes and their dates. Follow sections 4–6 for the form you distribute. For downloadable images and offline packages, provide access to matching corresponding source, including build scripts, alongside the downloads. Keep installation keys, databases, uploads and backups out of source archives.

The image includes `/app/LICENSE` and `/app/docs/licensing.md`. The offline package includes both files relative to its root.

## Provider attribution

“Powered by Wrenderr” is optional for everyone, including managed hosting providers. Wrenderr imposes no additional branding terms. Legal notices and source offers remain separate obligations where applicable.

## Themes and site content

The license covers Wrenderr's original code, bundled themes and original artwork. Third-party components retain their own licenses. Free and paid themes are welcome. Licensing of independent themes depends on their relationship to Wrenderr and any code or assets they incorporate. Using Wrenderr alone does not change the license of your posts or uploads.

## Third-party notices

The Docker build appends license texts to the browser assets after minification. Keep these comments when redistributing the files.

| Asset | Included software | License |
| --- | --- | --- |
| `alpine.js` | Alpine.js, Vue reactivity and Vue shared utilities | MIT |
| `markdown.js` | highlight.js | BSD-3-Clause |
| `style.css` | Tailwind CSS | MIT |

Alpine's npm package omits its license file. When upgrading Alpine, copy the matching upstream tag's [LICENSE.md](https://github.com/alpinejs/alpine/blob/v3.17.6/LICENSE.md) to `docker/alpine-<version>.LICENSE` and update the link. The build reads the other notices from installed packages. Review the bundle list in `docker/asset-notices.mjs` when changing frontend dependencies.

PHP dependencies retain their licenses and source under `/app/vendor`, including Composer's loader. The PHP source archive is at `/usr/src/php.tar.xz`. PHP and Zend licenses are also under `/usr/local/share/doc/php`. PEAR includes notices in its PHP files and documentation under `/usr/local/lib/php`. The image includes the licenses for [Console_Getopt](https://github.com/pear/Console_Getopt/blob/v1.4.3/LICENSE) and [Docker's PHP helpers](https://github.com/docker-library/php/blob/master/LICENSE) under `/app/docker`. Debian package notices are at `/usr/share/doc/<package>/copyright` with shared texts in `/usr/share/common-licenses`.

Wrenderr disables debug mode. The Composer build stage excludes Laravel's debug exception views and their compiled JavaScript and CSS before copying dependencies into the production image. The framework's license and production error handling remain in place.

This product includes PHP software, freely available from <http://www.php.net/software/>.

This product includes the Zend Engine, freely available at <http://www.zend.com>.

The Zend Engine is freely available at <http://www.zend.com>.

## Obtaining the source

In a full offline package, open `source/` for the exact Wrenderr build context, including the Dockerfile, installer, frontend inputs and dependency locks. Follow the [source installation steps](../INSTALLATION.md#from-source) from that directory. Rebuilding requires network access to download dependencies. Base tags and package indexes can change, so rebuilt images can differ.

`browser-source/` contains the upstream frontend source archives. Vue's archive covers both Vue packages. `debian-source/packages.tsv` maps each installed Debian package and version to its source package and version. The same directory contains the corresponding Debian source descriptors, archives and patches. Verify the package checksums before use. A local review package without both dependency directories is incomplete for distribution.

For registry downloads, publish the matching sources alongside each image and provide a direct, freely accessible link with the download instructions. Check access without signing in. Keep old sources available for recipients of earlier builds.
