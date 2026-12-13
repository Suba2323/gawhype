FROM php:8.4-apache

RUN docker-php-ext-install mysqli \
    && a2enmod rewrite \
    && install -d -o www-data -g www-data -m 0750 /var/log/gawhype \
    && install -o www-data -g www-data -m 0640 /dev/null /var/log/gawhype/error.log \
    && printf 'display_errors=Off\nlog_errors=On\n' > /usr/local/etc/php/conf.d/gawhype.ini

COPY docker/apache.conf /etc/apache2/conf-available/gawhype.conf
RUN a2enconf gawhype

COPY database_schema.sql /usr/local/share/gawhype/database_schema.sql
COPY database/migrations/ /usr/local/share/gawhype/migrations/
ENV APP_DATABASE_SCHEMA_FILE=/usr/local/share/gawhype/database_schema.sql
ENV APP_DATABASE_MIGRATIONS_DIR=/usr/local/share/gawhype/migrations

WORKDIR /var/www/html
COPY .htaccess *.php ./
COPY admin/ admin/
COPY config/ config/
COPY css/ css/
COPY js/ js/
COPY scripts/ scripts/
COPY vendor/ vendor/

HEALTHCHECK --interval=15s --timeout=4s --start-period=30s --retries=4 \
    CMD ["php", "-r", "exit(@fsockopen('127.0.0.1', 80, $errno, $error, 2) ? 0 : 1);"]

CMD ["sh", "-c", "php /var/www/html/scripts/migrate.php && exec apache2-foreground"]
