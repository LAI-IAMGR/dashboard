# Dashboard IAMGR (Laravel 13 + Livewire 3), servido pelo Apache com PHP 8.4.
#
#   docker compose up --build          (ver compose.yaml)
#
# ou sem Compose:
#   docker build -t iamgr-dashboard --build-arg VITE_GOOGLE_MAPS_KEY=... .
#   docker run --rm -p 8080:80 --env-file .env -e API_ENDPOINT=http://host.docker.internal:8000 iamgr-dashboard

# --- 1. Dependências PHP ---------------------------------------------------------------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# sem scripts: o artisan ainda não está aqui; o package:discover corre na imagem final
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --ignore-platform-reqs


# --- 2. Assets (Vite) -----------------------------------------------------------------------------
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
# o Tailwind procura classes nas views da paginação do Laravel (resources/css/app.css)
COPY --from=vendor /app/vendor/laravel/framework/src/Illuminate/Pagination/resources/views ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views
# a chave do Google Maps fica no JavaScript compilado (import.meta.env), por isso é dada na construção
ARG VITE_GOOGLE_MAPS_KEY
ENV VITE_GOOGLE_MAPS_KEY=${VITE_GOOGLE_MAPS_KEY}
RUN npm run build


# --- 3. Imagem final ------------------------------------------------------------------------------
FROM php:8.4-apache

# extensões: pdo_pgsql (base de dados), intl (datas em português), zip, opcache
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libicu-dev libzip-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql intl zip opcache \
    && apt-get purge -y --auto-remove \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite \
    && echo 'ServerName localhost' > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# o Apache serve a pasta public/ do Laravel
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf

WORKDIR /var/www/html

COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=vendor /app/vendor ./vendor
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build

RUN php artisan package:discover --ansi \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

# Valores por omissão para correr sem base de dados: sessões e cache em ficheiro.
# O resto (APP_KEY, API_ENDPOINT, ...) vem do --env-file / compose.yaml.
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    SESSION_DRIVER=file \
    CACHE_STORE=file \
    QUEUE_CONNECTION=sync

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
# tira os \r: no Windows o Git pode fazer checkout do script com CRLF, e o Linux não encontra o "/bin/sh\r"
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint && chmod +x /usr/local/bin/entrypoint

EXPOSE 80
ENTRYPOINT ["entrypoint"]
CMD ["apache2-foreground"]
