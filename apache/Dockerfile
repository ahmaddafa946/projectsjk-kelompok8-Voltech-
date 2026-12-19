FROM php:8.2.12-apache

# Install ekstensi PHP untuk MySQL/MariaDB
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Mengaktifkan mod_rewrite
RUN a2enmod rewrite

# Prioritaskan index.php sebelum index.html agar /chargekita/ menyajikan index.php
RUN printf "DirectoryIndex index.php index.html\n" > /etc/apache2/conf-enabled/directory-index.conf

# Direktori utama Apache
WORKDIR /var/www/html