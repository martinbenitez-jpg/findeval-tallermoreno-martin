FROM php:8.3-fpm
RUN docker-php-ext-install mysqli
COPY deploy/php/bastionado.ini /usr/local/etc/php/conf.d/zz-bastionado.ini
COPY deploy/php/bastionado.conf /usr/local/etc/php-fpm.d/zz-bastionado.conf
COPY login.php panel.php salir.php subir.php presupuesto.php tarifas.php db.php config.php /var/www/html/
COPY presupuestos/ /var/www/html/presupuestos/
RUN mkdir -p /var/www/html/uploads && chown www-data:www-data /var/www/html/uploads
