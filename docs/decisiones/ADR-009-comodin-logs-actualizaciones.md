# ADR-009: Virtualhost comodin, logs persistentes con rotacion y actualizaciones automaticas

## Contexto
Apache sirve como virtualhost por defecto el primero que carga. Sin un comodin, una peticion por IP o con un Host desconocido recibia la aplicacion. Los logs vivian dentro del contenedor y se perdian al recrearlo. El host no tenia actualizaciones automaticas de seguridad.

## Decisiones y justificacion
1. **Virtualhost 000-catchall (puertos 80 y 443) que deniega todo.** Se carga primero (orden alfabetico) y recoge cualquier Host que no sea taller.lab. Evita acceder a la aplicacion por IP y reduce la superficie de ataques por manipulacion de Host. En el 80 no se redirige: devolver 403 evita reflejar un Host controlado por el atacante. Checklist 7.
2. **Logs en /var/log/taller/apache del host** (bind mount), con rotacion diaria de 14 copias comprimidas (logrotate, copytruncate para no reiniciar Apache). Los logs sobreviven a la recreacion del contenedor y la retencion esta acotada. Directorio 750 de root. LogLevel warn. Checklist 9.
3. **unattended-upgrades en el host** con actualizacion diaria de listas y aplicacion de parches de seguridad. Checklist 11.

## Limitaciones conocidas
- Los logs siguen en la misma maquina: si se compromete el host, el atacante puede alterarlos. El envio a otra maquina queda como mejora.
- unattended-upgrades actualiza el sistema del host, no el software de las imagenes Docker: para eso hay que reconstruir con docker compose build --pull. Se documenta como procedimiento de mantenimiento.

## Evidencias
evidencias/despues/bloque-2a-stack.txt, evidencias/despues/bloque-2a-gestion.txt
