# Pruebas del backend (PHPUnit)

Requisito 11: bateria de pruebas unitarias y de integracion del backend, con explicacion de lo que cubre y de lo que no.

## Como se ejecutan
Desde stack, con contenedores efimeros (no hay PHP ni Composer instalados en el host):
- `tests/` + `phpunit.xml` + `composer.json` definen dos suites: `unit` e `integration`.
- La suite de integracion se ejecuta dentro de la red interna de la BD (`data_net`) y con el usuario de minimos privilegios de la aplicacion, nunca como root.
- Resultados guardados en `evidencias/despues/tests-unit.txt` y `tests-integration.txt`.

## Que cubre

### Unitarias (`tests/Unit/TarifasTest.php`, 9 + 15 casos)
Funciones puras de `tarifas.php` (`tarifa_por_tipo`, `calcular_precio`), con valores calculados a mano:
- Tarifa base de cada servicio y valor 0 para tipos desconocidos, vacios, nulos o con distinta capitalizacion.
- Mano de obra a 28 EUR/hora, minutos negativos tratados como 0, minutos como texto o decimales (se truncan).
- Descuento del 10 % desde el tercer anio de fidelidad (frontera 2/3) y su combinacion con el redondeo a dos decimales.
- Caracterizacion de un comportamiento peculiar: `switch` usa comparacion laxa, por lo que `true` equivale a `'revision'`.

### Integracion (`tests/Integration/BaseDatosTest.php`, 9 casos)
Contra la MariaDB real del despliegue, con el usuario de la aplicacion:
- Conexion, existencia de las tablas `citas`, `clientes`, `personal` y de las columnas que usa `panel.php`.
- Camino de escritura del panel (UPDATE de `observaciones`) dentro de una transaccion que se revierte.
- Frontera de privilegios (ADR-011): no puede crear tablas, no puede leer `mysql.user`, no puede cambiar a otra base de datos, no puede leer ficheros del servidor (`LOAD_FILE`), y sus permisos son exactamente SELECT, INSERT, UPDATE y DELETE, sin GRANT OPTION.

## Que NO cubre (y por que)
- **Las vulnerabilidades de la aplicacion** (inyeccion SQL, XSS, path traversal, subida sin restriccion, fijacion de sesion). Esas no se prueban aqui: se demuestran con exploits en la auditoria (`informe.md`). Estas pruebas tampoco las detectan ni las corrigen.
- **La capa web**: Apache, TLS, mTLS, cabeceras, metodos, WAF, limites de peticiones y firewall. Se verifican con los scripts de evidencias de cada bloque, no con PHPUnit.
- **El flujo de `login.php`, `panel.php`, `subir.php`, `presupuesto.php`**: son scripts procedurales con efectos secundarios (`header()`, sesiones, `exit`, lectura de `$_POST`) mezclados con el HTML; no se pueden probar de forma unitaria sin refactorizarlos. Su funcionamiento de punta a punta se comprueba con la prueba funcional del bloque 4 (peticiones HTTP reales), que no es PHPUnit.
- **Cobertura medida**: no se mide porcentaje de cobertura de codigo; solo se declara lo anterior.
- **Carga, concurrencia y rendimiento.**
- **Datos**: las pruebas de integracion asumen que existe la cita 1 de los datos de ejemplo (si no existe, esa prueba se omite) y que el motor es transaccional (InnoDB) para poder revertir.

## Limitaciones conocidas
- Los tests unitarios validan la regla tal y como esta escrita; no validan que la regla sea la correcta para el negocio.
- La suite de integracion depende de que la BD este levantada y de las credenciales del `.env`; sin ellas se omite (queda registrado como "omitida", no como correcta).
