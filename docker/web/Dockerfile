FROM php:8.4-apache

RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite \
 && echo 'ServerName localhost' > /etc/apache2/conf-available/servername.conf \
 && a2enconf servername

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY hosting.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
