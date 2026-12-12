# ADR-003: restart unless-stopped en todos los contenedores
- Contexto: tras reiniciar la VM los contenedores quedaban parados y el servicio caia hasta intervencion manual.
- Decision: restart: unless-stopped en proxy, php y db.
- Motivos: el servicio se recupera solo tras un reinicio del host o un fallo del proceso (reduce el tiempo de parada, punto 10); unless-stopped respeta una parada deliberada de un administrador, a diferencia de always, que lo reiniciaria tras reiniciar Docker.
- Contras asumidos: un contenedor que falla en bucle se reinicia sin parar y puede ocultar el problema; se vigila con los logs. Si db tarda en estar lista, php puede dar errores de conexion unos segundos tras el arranque.
- Evidencia: evidencias/despues/03-reinicio.txt
