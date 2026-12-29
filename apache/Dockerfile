FROM php:8.2.12-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        curl \
        nagios-nrpe-server \
        monitoring-plugins-basic \
    && docker-php-ext-install mysqli pdo pdo_mysql \
    && a2enmod rewrite headers alias \
    && sed -i 's/\r$//' /etc/apache2/apache2.conf \
    && rm -rf /var/lib/apt/lists/*

COPY 000-default.conf /etc/apache2/sites-available/000-default.conf
COPY nrpe.cfg /etc/nagios/nrpe.cfg
COPY entrypoint-voltech.sh /usr/local/bin/entrypoint-voltech.sh

RUN sed -i 's/\r$//' /etc/apache2/sites-available/000-default.conf /etc/nagios/nrpe.cfg /usr/local/bin/entrypoint-voltech.sh \
    && chmod 755 /usr/local/bin/entrypoint-voltech.sh

WORKDIR /var/www/html

ENTRYPOINT ["/usr/local/bin/entrypoint-voltech.sh"]
CMD ["apache2-foreground"]
