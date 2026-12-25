FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
    && printf "upload_max_filesize = 5M\npost_max_size = 8M\n" > /usr/local/etc/php/conf.d/uploads.ini

WORKDIR /var/www/html
COPY . /var/www/html/
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

RUN chmod +x /usr/local/bin/docker-entrypoint.sh \
    && rm -f /var/www/html/Dockerfile /var/www/html/docker-entrypoint.sh /var/www/html/.dockerignore \
    && mkdir -p /var/www/html/storage/sessions /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/uploads

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
