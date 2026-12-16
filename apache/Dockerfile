FROM php:8.2.12-apache

# Install ekstensi PHP untuk MySQL/MariaDB
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Mengaktifkan mod_rewrite
RUN a2enmod rewrite

# Direktori utama Apache
WORKDIR /var/www/html