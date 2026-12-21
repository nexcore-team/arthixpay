# ARTHIXPAY Laravel 13 preview container for Vercel Container Runtime
FROM dunglas/frankenphp:1-php8.4-alpine

RUN install-php-extensions pdo_sqlite pdo_mysql pdo_pgsql intl zip bcmath gd exif opcache xml curl mbstring fileinfo pcntl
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

EXPOSE 80
ENTRYPOINT ["/usr/local/bin/arthixpay-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
