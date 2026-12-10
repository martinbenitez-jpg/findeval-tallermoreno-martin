# ADR-002: Apache (Ubuntu) como proxy + PHP-FPM + MariaDB, en tres contenedores
- Decision: proxy Apache sobre ubuntu:24.04, PHP-FPM en contenedor propio, MariaDB en otro; tres redes Docker con IPs fijas.
- Motivos: la checklist de bastionado de clase esta escrita para Apache 2.4 en Ubuntu/Debian (apache2.conf, security.conf, a2enmod), y asi se aplica sin traducir; separar proxy y ejecucion mantiene fuera del alcance de PHP la proteccion del panel (mTLS) y las reglas de acceso (punto 7); php y db solo estan en redes internas, sin salida a Internet.
- Alternativas descartadas: nginx (obliga a traducir la checklist); php:apache con mod_php (el interprete vive en el servidor expuesto); imagen oficial httpd (distinta estructura de ficheros que la checklist).
- Contras asumidos: un Dockerfile mas que mantener; un unico host sigue siendo punto unico de fallo (ver analisis del punto 10).
