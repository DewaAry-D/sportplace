# syntax=docker/dockerfile:1

# ==============================================================================
# Stage 1: Frontend Builder (Vite 8 + Tailwind CSS 4)
# ==============================================================================
FROM node:22-alpine AS frontend-builder

WORKDIR /app

COPY package.json ./
RUN --mount=type=cache,target=/root/.npm \
    npm install --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
COPY app ./app

RUN npm run build

# ==============================================================================
# Stage 2: Vendor Builder (Composer Production Dependencies Only)
# ==============================================================================
FROM composer:2 AS vendor-builder

WORKDIR /app

COPY composer.json composer.lock ./
RUN --mount=type=cache,target=/tmp/composer-cache \
    COMPOSER_CACHE_DIR=/tmp/composer-cache \
    composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --prefer-dist \
        --optimize-autoloader \
        --no-scripts \
        --ignore-platform-req=ext-gd \
        --ignore-platform-req=ext-zip \
        --ignore-platform-req=ext-intl \
        --ignore-platform-req=ext-pdo_pgsql

# ==============================================================================
# Stage 3: Production Runtime (FrankenPHP 1 + PHP 8.4 Alpine)
# ==============================================================================
FROM dunglas/frankenphp:1-php8.4-alpine AS production

LABEL org.opencontainers.image.title="sportplace" \
      org.opencontainers.image.description="Sportplace Laravel 13 application (FrankenPHP + Neon DB + Cloudflare R2)"

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    PORT=80 \
    CADDY_GLOBAL_OPTIONS="auto_https off" \
    XDG_CONFIG_HOME=/config \
    XDG_DATA_HOME=/data

WORKDIR /app

# Install required PHP extensions, configure production php.ini, create non-root user,
# grant CAP_NET_BIND_SERVICE for port 80, and clean up build-time tools in one layer.
RUN install-php-extensions \
        pdo_pgsql \
        mbstring \
        bcmath \
        intl \
        zip \
        gd \
        opcache \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && apk add --no-cache libcap \
    && setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && apk del libcap \
    && addgroup -g 10001 -S appuser \
    && adduser -u 10001 -S -G appuser appuser \
    && mkdir -p \
        /app/storage/app/private \
        /app/storage/app/public \
        /app/storage/framework/cache/data \
        /app/storage/framework/sessions \
        /app/storage/framework/views \
        /app/storage/logs \
        /app/bootstrap/cache \
        /data/caddy \
        /config/caddy \
    && rm -rf /var/cache/apk/* /tmp/*

COPY <<'EOF' /usr/local/etc/php/conf.d/99-production.ini
memory_limit=256M
upload_max_filesize=20M
post_max_size=25M
opcache.enable=1
opcache.validate_timestamps=0
opcache.memory_consumption=128
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=10000
EOF

COPY <<'EOF' /etc/caddy/Caddyfile
{
    auto_https off
    frankenphp
}

:{$PORT:80} {
    root * /app/public
    encode zstd br gzip
    php_server
}
EOF

# Copy only runtime-required application files (no raw COPY . .)
COPY --link --chown=10001:10001 artisan composer.json composer.lock ./
COPY --link --chown=10001:10001 app ./app
COPY --link --chown=10001:10001 bootstrap ./bootstrap
COPY --link --chown=10001:10001 config ./config
COPY --link --chown=10001:10001 database ./database
COPY --link --chown=10001:10001 public ./public
COPY --link --chown=10001:10001 resources/views ./resources/views
COPY --link --chown=10001:10001 routes ./routes
COPY --link --chown=10001:10001 storage ./storage

# Copy compiled vendor & frontend assets from builder stages
COPY --link --from=vendor-builder --chown=10001:10001 /app/vendor ./vendor
COPY --link --from=frontend-builder --chown=10001:10001 /app/public/build ./public/build

# Ensure writable permissions and discover Laravel packages as non-root user
RUN chown -R appuser:appuser /app/storage /app/bootstrap/cache /data/caddy /config/caddy \
    && chmod -R 775 /app/storage /app/bootstrap/cache

USER appuser

RUN php artisan package:discover --ansi

EXPOSE 80

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile", "--adapter", "caddyfile"]
