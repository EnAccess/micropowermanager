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
RUN EXPECTED_CHECKSUM="$(php -r 'copy("https://composer.github.io/installer.sig", "php://stdout");')" \
    && php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" \
    && ACTUAL_CHECKSUM="$(php -r "echo hash_file('sha384', 'composer-setup.php');")" \
    && if [ "$EXPECTED_CHECKSUM" != "$ACTUAL_CHECKSUM" ]; then \
        >&2 echo 'ERROR: Invalid installer checksum'; \
        rm composer-setup.php; \
        exit 1; \
    fi;
RUN php composer-setup.php --version=2.8.8
RUN php -r "unlink('composer-setup.php');"
RUN mv composer.phar /usr/local/bin/composer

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
COPY src/backend /var/www/html

# indicate storage directory to persist data
VOLUME ["/var/www/html/storage"]

COPY docker/entrypoint-queue-worker.sh /usr/local/bin/entrypoint-queue-worker-prod.sh
RUN chmod +x /usr/local/bin/entrypoint-queue-worker-prod.sh

# install MicroPowerManager
WORKDIR /var/www/html
RUN composer install --no-dev --optimize-autoloader

# define entrypoint
ENTRYPOINT ["/usr/local/bin/entrypoint-queue-worker-prod.sh"]
