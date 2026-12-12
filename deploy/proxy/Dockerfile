FROM ubuntu:24.04
RUN apt-get update \
 && apt-get install -y --no-install-recommends apache2 \
 && rm -rf /var/lib/apt/lists/* \
 && a2enmod proxy proxy_fcgi headers ssl \
 && a2dissite 000-default \
 && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
 && a2enconf servername \
 && mkdir -p /var/run/apache2 /var/lock/apache2
COPY tallermoreno.conf /etc/apache2/sites-available/tallermoreno.conf
RUN a2ensite tallermoreno
EXPOSE 80 443
CMD ["apache2ctl", "-D", "FOREGROUND"]
