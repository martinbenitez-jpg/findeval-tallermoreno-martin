FROM ubuntu:24.04
RUN apt-get update \
 && apt-get install -y --no-install-recommends apache2 libapache2-mod-security2 modsecurity-crs libapache2-mod-evasive \
 && rm -rf /var/lib/apt/lists/* \
 && a2enmod proxy proxy_fcgi headers ssl rewrite security2 evasive \
 && a2dismod -f autoindex status \
 && a2dissite 000-default \
 && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
 && a2enconf servername \
 && mkdir -p /var/run/apache2 /var/lock/apache2 /var/log/mod_evasive \
 && chown www-data:www-data /var/log/mod_evasive \
 && rm -f /var/www/html/index.html \
 && cp /etc/modsecurity/modsecurity.conf-recommended /etc/modsecurity/modsecurity.conf \
 && sed -i 's/^SecRuleEngine .*/SecRuleEngine DetectionOnly/' /etc/modsecurity/modsecurity.conf
COPY zz-bastionado.conf /etc/apache2/conf-available/zz-bastionado.conf
COPY evasive-tuning.conf /etc/apache2/conf-available/evasive-tuning.conf
RUN a2enconf zz-bastionado evasive-tuning
COPY tallermoreno.conf /etc/apache2/sites-available/tallermoreno.conf
COPY 000-catchall.conf /etc/apache2/sites-available/000-catchall.conf
RUN a2ensite tallermoreno 000-catchall
EXPOSE 80 443
CMD ["apache2ctl", "-D", "FOREGROUND"]
