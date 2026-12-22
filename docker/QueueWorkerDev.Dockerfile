FROM php:8.5.12-cli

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

# install container specific apt packages
RUN apt-get update && apt-get install -y \
    supervisor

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

# configure supervisor
COPY docker/config/supervisor/ /etc/supervisor/conf.d/
RUN chmod 0644 /etc/supervisor
# create the log files to be able to run tail
RUN mkdir -p /etc/supervisor/logs/horizon
RUN touch /etc/supervisor/logs/supervisord.log
RUN touch /etc/supervisor/logs/horizon/out.log
RUN touch /etc/supervisor/logs/horizon/err.log

# get MicroPowerManager source code and addition files
VOLUME ["/var/www/html"]

# indicate storage directory to persist data
VOLUME ["/var/www/html/storage"]

COPY docker/entrypoint-queue-worker.sh /usr/local/bin/entrypoint-queue-worker-dev.sh
RUN chmod +x /usr/local/bin/entrypoint-queue-worker-dev.sh

# install MicroPowerManager
#
# For development, we don't want to install MicroPowerManager into the Docker image,
# but instead run `composer install` at runtime by adding it to the entrypoint script.
# This way, we will ensure that local changes are exposed in the container and
# benefit from hot-reloading.
RUN sed -i '/^# DEVCONTAINER PLACEHOLDER (DO NOT REMOVE THIS LINE)$/a\
echo "Installing MicroPowerManager in development mode..."\n\
cd /var/www/html\n\
gosu www-data composer install\n' /usr/local/bin/entrypoint-queue-worker-dev.sh

# define entrypoint
ENTRYPOINT ["/usr/local/bin/entrypoint-queue-worker-dev.sh"]
