FROM php:8.3-apache
COPY index.php /var/www/html/index.php
RUN mkdir /data && chown www-data:www-data /data
