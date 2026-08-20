FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql && \
    a2enmod rewrite

RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

COPY . /var/www/html/

WORKDIR /var/www/html

RUN composer install --no-dev --optimize-autoloader

RUN chown -R www-data:www-data /var/www/html/logs /var/www/html/notificaciones/correos_guardados

EXPOSE 80
