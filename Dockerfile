
# ARTHIXPAY Laravel 13 - Render deployment
FROM dunglas/frankenphp:1-php8.4-alpine

# Remove FrankenPHP's default privileged-port capability
RUN apk add --no-cache libcap \
    && setcap -r /usr/local/bin/frankenphp

RUN install-php-extensions \
    pdo_sqlite pdo_mysql pdo_pgsql intl zip bcmath gd exif \
    opcache xml curl mbstring fileinfo pcntl \
    && printf '%s\\n' \
       'opcache.enable=1' \
       'opcache.memory_consumption=128' \
       'opcache.interned_strings_buffer=16' \
       'opcache.max_accelerated_files=20000' \
       'opcache.validate_timestamps=0' \
       'opcache.save_comments=1' \
       > /usr/local/etc/php/conf.d/99-arthixpay-opcache.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . /app

RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

COPY deploy/Caddyfile /etc/caddy/Caddyfile
COPY deploy/entrypoint.sh /usr/local/bin/arthixpay-entrypoint

RUN chmod +x /usr/local/bin/arthixpay-entrypoint

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/arthixpay-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
