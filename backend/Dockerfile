FROM php:8.3-fpm

# No nodejs/npm on purpose. Two reasons:
#   1. Vite assets are built on the dev machine and committed (public/build), so
#      the server never needs a JS toolchain — see backend/.gitignore.
#   2. Debian bookworm ships Node 18, but vite@8 and laravel-vite-plugin@3.1 both
#      require ^20.19 || >=22.12, so `npm run build` could never have run here.
# Dropping it also takes ~250MB off the image, which matters on a 20GB VPS.
RUN apt-get update && apt-get install -y --no-install-recommends \
    git curl zip unzip libpq-dev libzip-dev \
    && docker-php-ext-install pdo pdo_pgsql zip opcache \
    && rm -rf /var/lib/apt/lists/*

# Composer is still needed: vendor/ is installed into the bind mount after `up`.
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# zz- prefix so these load last and win over the stock php.ini-production values.
COPY docker/php.ini      /usr/local/etc/php/conf.d/zz-stickynotes.ini
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-stickynotes.conf

WORKDIR /var/www

# Deliberately no COPY / composer install / npm build / key:generate here.
# docker-compose.yml bind-mounts ./backend over /var/www, and a bind mount
# REPLACES the directory rather than merging into it — so everything baked in
# above this line would be invisible at runtime. Install vendor/ into the mount
# after `docker compose up` instead (see the deploy runbook).

EXPOSE 9000
CMD ["php-fpm"]
