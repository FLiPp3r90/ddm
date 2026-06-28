FROM php:8.2-apache

RUN docker-php-ext-install mysqli \
    && a2enmod rewrite \
    && sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
    && sed -i 's!/var/www/html!/var/www/html!g' /etc/apache2/sites-available/000-default.conf

# config.php liegt eine Ebene über dem Webroot (/var/www/config.php)
ENV APACHE_DOCUMENT_ROOT=/var/www/html
