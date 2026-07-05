FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip git \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install mysqli zip \
    && curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer \
    && a2enmod rewrite \
    && sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
    && sed -i 's!/var/www/html!/var/www/html!g' /etc/apache2/sites-available/000-default.conf

COPY app/composer.json app/composer.lock /var/www/html/
RUN composer install --no-dev --no-interaction --working-dir=/var/www/html

# config.php liegt eine Ebene über dem Webroot (/var/www/config.php)
ENV APACHE_DOCUMENT_ROOT=/var/www/html
