# Stage 1: Install Composer dependencies on PHP 8.5 (newest PHP supported by Symfony 7.4 LTS)
FROM composer:2 AS composer_bin

FROM php:8.5-cli AS builder

RUN apt-get update -qq \
    && apt-get install -y -qq --no-install-recommends unzip git \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer_bin /usr/bin/composer /usr/bin/composer

WORKDIR /build

COPY composer.json composer.lock ./
COPY app ./app
COPY bin ./bin
COPY src ./src
COPY web ./web

RUN php -d memory_limit=-1 /usr/bin/composer install --no-interaction --no-dev --no-scripts --optimize-autoloader

# Stage 2: Slim PHP 8.5 + Apache runtime (no Composer/git/unzip)
FROM php:8.5-apache

RUN apt-get update -qq \
    && apt-get install -y -qq --no-install-recommends libfreetype6-dev libjpeg62-turbo-dev libpng-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

RUN { \
      echo "display_errors = Off"; \
      echo "log_errors = On"; \
      echo "error_reporting = E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED"; \
      echo "upload_max_filesize = 20M"; \
      echo "post_max_size = 25M"; \
      echo "memory_limit = 256M"; \
    } > /usr/local/etc/php/conf.d/symfony-prod.ini

COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

WORKDIR /var/www/html

COPY --from=builder /build/composer.json ./composer.json
COPY --from=builder /build/app ./app
COPY --from=builder /build/bin ./bin
COPY --from=builder /build/src ./src
COPY --from=builder /build/web ./web
COPY --from=builder /build/vendor ./vendor

# Preserve default uploaded images as seed data for external volume mount
RUN mkdir -p /usr/local/share/app-seed \
    && cp -a /var/www/html/web/content /usr/local/share/app-seed/content

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
