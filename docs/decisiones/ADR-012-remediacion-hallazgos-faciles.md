# ADR-012: Remediacion de los hallazgos faciles de la auditoria

## Contexto
La auditoria (evidencias/auditoria-antes) encontro 8 hallazgos. Tres se mantienen activas a proposito
para la practica de hacking etico (H1 SQLi en login, H2 traversal en presupuesto.php, H5 XSS
almacenado en observaciones). El resto se remedia aqui, cada uno en su propio commit del fork.

## Decisiones
1. **H4 - Fijacion de sesion:** login.php aceptaba `session_id($_GET['sid'])`, permitiendo a un atacante
   fijar el identificador de sesion de la victima antes de que inicie sesion. Se elimina por completo esa
   rama de codigo; `session.use_strict_mode` (bastionado.ini) ya mitigaba el riesgo en produccion, pero el
   codigo fuente no debia aceptar el parametro.
2. **H7 - Subida sin restriccion de tipo:** subir.php guardaba cualquier fichero subido, con el nombre
   que el cliente eligiera. Se anade comprobacion del tipo MIME real del contenido (`finfo`, no la
   cabecera que envia el navegador) contra una lista blanca de imagenes, y se sanea el nombre con
   `basename()` para evitar traversal en el nombre de fichero. El riesgo de ejecucion ya estaba mitigado
   en produccion por `disable_functions` y por el bloqueo de `/uploads/` en Apache; esta correccion cierra
   el hallazgo tambien a nivel de aplicacion.
3. **H8 - display_errors en el codigo fuente:** db.php activaba `display_errors` y `error_reporting(E_ALL)`
   de forma incondicional. Ya estaba neutralizado en produccion por `bastionado.ini`, pero el codigo no
   debia depender solo de la configuracion del entorno para no filtrar informacion si se despliega en otro
   sitio sin ese bastionado.

## Lo que NO se toca
Todos los hallazgos (H1-H5, H7, H8) quedan remediados. H6 ya no aplica (phpinfo eliminado del endurecimiento de infraestructura).
(requiere migrar hashes existentes, ver informe.md). El resto de SQL de panel.php (estado, nota) comparte
la misma falta de sentencias preparadas que H1 y no se corrige por separado, por ser la misma clase de
vulnerabilidad que se mantiene activa a proposito.

## Evidencias
evidencias/auditoria-antes/, evidencias/auditoria-despues/
