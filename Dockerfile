FROM composer:2 AS vendor
WORKDIR /src
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-plugins --no-scripts
# Remove debug-only views and bundles before vendor enters any runtime layer.
RUN cd vendor/laravel/framework/src/Illuminate/Foundation/resources/exceptions \
    && test -f renderer/dist/scripts.js && test -f renderer/dist/styles.css \
    && rm -r renderer

FROM node:24-bookworm-slim AS assets
WORKDIR /src
COPY package*.json ./
RUN npm ci
COPY resources resources
RUN npx @tailwindcss/cli -i resources/style.css -o /assets/style.css --minify && cp node_modules/alpinejs/dist/cdn.min.js /assets/alpine.js

RUN npx esbuild resources/markdown.js --bundle --minify --outfile=/assets/markdown.js
COPY docker/asset-notices.mjs docker/alpine-*.LICENSE docker/
RUN node docker/asset-notices.mjs /assets

FROM php:8.4-fpm-bookworm AS runtime
RUN apt-get update && apt-get install -y --no-install-recommends nginx supervisor curl util-linux libzip-dev \
    && rm -rf /var/lib/apt/lists/* && docker-php-ext-install pcntl zip \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && echo 'zend.exception_ignore_args=On' > "$PHP_INI_DIR/conf.d/privacy.ini" \
    && echo '[www]\nlisten = 127.0.0.1:9000\naccess.log = /dev/null' > /usr/local/etc/php-fpm.d/zz-wrenderr.conf
RUN printf 'upload_max_filesize=1024M\npost_max_size=1030M\nmax_input_time=600\nmax_execution_time=600\n' > "$PHP_INI_DIR/conf.d/uploads.ini"
WORKDIR /app
COPY --from=vendor /src/vendor vendor
COPY --from=assets /assets public/assets
COPY . .
RUN test -s "docker/Console_Getopt-$(pear list | awk '$1=="Console_Getopt" {print $2}').LICENSE" \
    && mkdir -p /usr/local/share/doc/php \
    && tar -xJf /usr/src/php.tar.xz -C /usr/local/share/doc/php --strip-components=1 \
        "php-$PHP_VERSION/LICENSE" "php-$PHP_VERSION/Zend/LICENSE"
ARG WRENDERR_VERSION=1.0.0-rc.1
RUN test "$(tr -d '\r\n' < VERSION)" = "$WRENDERR_VERSION"
LABEL org.opencontainers.image.licenses="AGPL-3.0-only"
LABEL org.opencontainers.image.title="Wrenderr" org.opencontainers.image.version="${WRENDERR_VERSION}"
RUN sed '/^fastcgi_param[[:space:]]*HTTP_HOST/d' /etc/nginx/fastcgi_params > docker/fastcgi_params \
    && touch /tmp/wrenderr-files.lock && chmod 644 /tmp/wrenderr-files.lock \
    && mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && chown -R www-data:www-data bootstrap/cache storage
HEALTHCHECK --interval=5s --timeout=3s --start-period=15s --retries=3 CMD curl -fsS http://127.0.0.1:8080/health || exit 1
ENTRYPOINT ["/bin/bash", "/app/docker/start"]


