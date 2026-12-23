FROM php:8.5.12-apache

# install basic apt packages
RUN apt-get update && apt-get install -y \
    git \
    gosu \
    libfreetype6-dev \
    libjpeg-dev \
    libssl-dev \
    libxml2-dev \
    libzip-dev \
    unzip \
    zlib1g-dev

# remove apt lists
RUN rm -rf /var/lib/apt/lists/*

# install and configure basic php extensions
RUN docker-php-ext-install \
    bcmath \
    exif \
    gd \
    pcntl \
    pdo \
    pdo_mysql \
    zip
RUN docker-php-ext-configure gd --with-freetype --with-jpeg
RUN docker-php-ext-configure pcntl --enable-pcntl

# install the redis extension with PIE
COPY --from=ghcr.io/php/pie:bin /pie /usr/bin/pie
RUN pie install phpredis/phpredis:6.3.0 && docker-php-ext-enable redis

# install composer
COPY --from=composer/composer:latest-bin /composer /usr/bin/composer

# configure PHP
COPY docker/config/php/php.ini /usr/local/etc/php/php.ini

# configure apache
COPY docker/config/apache2/sites-enabled/000-default.conf /etc/apache2/sites-enabled
RUN a2enmod rewrite

# get MicroPowerManager source code and addition files
COPY src/backend /var/www/html

# indicate storage directory to persist data
VOLUME ["/var/www/html/storage"]

COPY docker/entrypoint-backend.sh /usr/local/bin/entrypoint-backend-prod.sh
RUN chmod +x /usr/local/bin/entrypoint-backend-prod.sh

# install MicroPowerManager
WORKDIR /var/www/html
RUN composer install --no-dev --optimize-autoloader

# define entrypoint
ENTRYPOINT ["/usr/local/bin/entrypoint-backend-prod.sh"]

EXPOSE 80
