FROM php:8.4-cli

RUN apt-get update && apt-get install -y --no-install-recommends git unzip libzip-dev libpng-dev \
    && docker-php-ext-install pdo_mysql zip opcache gd \
    && rm -rf /var/lib/apt/lists/*

# artisan serve runs under the cli-server SAPI, so OPcache needs enable_cli
RUN printf '%s\n' \
    'opcache.enable_cli=1' \
    'opcache.validate_timestamps=1' \
    'opcache.revalidate_freq=2' \
    'opcache.memory_consumption=256' \
    'opcache.max_accelerated_files=20000' \
    'realpath_cache_size=4096K' \
    'realpath_cache_ttl=600' \
    'expose_php=Off' \
    > /usr/local/etc/php/conf.d/perf.ini

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# shortcut: artisan serve is a dev server, switch to php-fpm + nginx for production
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
