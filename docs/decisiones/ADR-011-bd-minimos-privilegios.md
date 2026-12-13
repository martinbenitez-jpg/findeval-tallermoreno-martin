# ADR-011: Base de datos con minimos privilegios

## Contexto
El usuario de la aplicacion creado por la imagen de MariaDB tiene ALL PRIVILEGES sobre su base de datos, y root es accesible desde cualquier host (root@%). Si la capa PHP se compromete, el atacante hereda todo eso.

## Decisiones y justificacion
1. **Usuario de la aplicacion limitado a SELECT, INSERT, UPDATE, DELETE** sobre su base de datos. Sin DDL (CREATE, ALTER, DROP), sin FILE, sin GRANT OPTION, sin acceso a otras bases. Un atacante con inyeccion SQL ya no puede modificar el esquema ni leer ni escribir ficheros del servidor mediante SQL.
2. **Eliminado root@%.** root solo es utilizable desde dentro del contenedor (socket). Verificado: la conexion por red como root es rechazada.
3. La BD sigue en una red Docker interna y sin puertos publicados (ADR-002): el control de privilegios es defensa en profundidad, no la unica barrera.

## Limitaciones conocidas
- La aplicacion sigue necesitando escribir en sus tablas: una inyeccion SQL aun puede leer y modificar datos de negocio.
- Las credenciales siguen en config.php (codigo). Sacarlas a variables de entorno es un cambio funcional que ira al fork con su propio commit.

## Evidencias
evidencias/despues/bloque-3-stack.txt, bloque-3-gestion.txt
