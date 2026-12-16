FROM php:8.4-apache-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
        libicu-dev \
        libzip-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libonig-dev \
        unzip \
        git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql intl zip gd opcache \
    && pecl install apcu \
    && docker-php-ext-enable apcu \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/opcache.ini
COPY docker/php/apache-vhost.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /srv/app

# Build-time-only placeholder so container compilation (cache:clear, asset-map:compile)
# doesn't need a real database. docker-compose overrides this with the real DSN at
# runtime — Symfony's Dotenv always lets real environment variables win over .env files.
ENV APP_ENV=prod \
    APP_DEBUG=0 \
    DATABASE_URL="mysql://build:build@127.0.0.1:3306/build?serverVersion=mariadb-11.8.9" \
    MESSENGER_TRANSPORT_DSN="sync://" \
    MAILER_DSN="null://null"

COPY . .

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && php bin/console cache:clear --env=prod --no-debug \
    && php bin/console asset-map:compile --env=prod \
    && mkdir -p var public/uploads/tickets public/uploads/articles \
    && chown -R www-data:www-data var public/uploads

COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80

ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
