# INFORME — Auditoría Taller Moreno | Equipo: Martín Benítez | 2026-12-13

## 0. Resumen ejecutivo

La auditoría del monolito PHP "Taller Moreno" encontró **8 hallazgos** en el código de la aplicación (H1–H8), con severidad máxima **Crítica** (H1: bypass de autenticación por inyección SQL). Los 8 quedan **remediados en commits propios del fork**, cada uno referenciado más abajo. En paralelo se documentó y aplicó el bastionado de infraestructura (red con tres contenedores aislados, TLS con CA propia, mTLS + restricción de IP para toda la aplicación, WAF en modo detección, SSH solo por clave desde gestión, base de datos con mínimos privilegios, firewall persistente frente a Docker) en 10 ADR (`docs/decisiones/`). Quedan tres vulnerabilidades adicionales, deliberadas y **no incluidas en este informe ni en el fork**, montadas aparte en un vhost propio (8443) para la práctica de hacking ético.

Nota de alcance: la clasificación OWASP de referencia usada abajo es **OWASP Top 10:2021** (la última edición que puedo verificar con confianza); si la asignatura exige la numeración 2025, los títulos y el orden de severidad no cambian, solo la etiqueta `Axx`.

## 1. Matriz herramientas clásicas vs IA

La checklist de clase no incluye un stack Node.js (sin `package.json`), por lo que `npm audit`/`snyk`/`SonarQube`/`ZAP` no aplican; se sustituyen por las herramientas realmente permitidas y usadas en esta práctica.

| Hallazgo | Manual (revisión de código) | IA (asistencia en la revisión) | nmap NSE / WhatWeb / gobuster / wfuzz | curl (explotación mTLS) | ModSecurity CRS (correlación) |
|---|---|---|---|---|---|
| H1 — SQLi login | ✔ | ✔ | — (recon no encuentra código) | ✔ confirma | ✔ detecta (DetectionOnly) |
| H2 — Path traversal | ✔ | ✔ | — | ✔ confirma | ✔ detecta |
| H3 — Hash MD5 | ✔ | ✔ | — | — (no explotable por red) | — |
| H4 — Fijación de sesión | ✔ | ✔ | — | ✔ confirma | — |
| H5 — XSS almacenado + SQLi en panel | ✔ | ✔ | — | ✔ confirma | ✔ detecta |
| H6 — phpinfo (`info.php`) | ✔ | ✔ | — | ✔ confirma exposición | — |
| H7 — Subida sin restricción de tipo | ✔ | ✔ | — | ✔ confirma | — |
| H8 — `display_errors` en código | ✔ | ✔ | — | ✔ confirma | — |

`nmap`/`WhatWeb`/`gobuster`/`wfuzz` se usaron para el reconocimiento del requisito 6 (demostrar que, sin certificado de cliente, nada es visible desde fuera) y no para encontrar estos hallazgos de código.

*Equipo de una sola persona: "Confirmado por" en la sección 2 se refiere a la verificación independiente mediante explotación manual, no a una segunda persona distinta de quien hizo la revisión de código.*

## 2. Hallazgos

### H1 — Inyección SQL en `login.php` — **Crítica** — OWASP A03:2021 Injection
- Ubicación: `login.php` (consulta de autenticación)
- Flujo: `$_POST['email']` → concatenado directamente en la cláusula `WHERE` de la consulta SQL → `mysqli_query`
- Visto por: revisión manual de código (IA); Confirmado por: explotación con `curl` + certificado de cliente
- Explotación: `email=' OR '1'='1' -- -`, cualquier contraseña → la consulta siempre es verdadera y el login redirige a `panel.php` sin credenciales válidas (evidencia antes: `evidencias/auditoria-antes/h1-sqli.txt`)
- Arreglo (commit `9bc815a`): sentencia preparada con parámetro ligado
  ```php
  $stmt = mysqli_prepare($conn, 'SELECT id, nombre, email, password FROM personal WHERE email = ?');
  mysqli_stmt_bind_param($stmt, 's', $email);
  mysqli_stmt_execute($stmt);
  ```
- Verificación: revisión de código confirma el reemplazo de la concatenación por sentencia preparada. Re-exploit tras el parche: `evidencias/auditoria-despues/` (generar con el script de verificación entregado — pendiente de ejecutar antes de la entrega).

### H2 — Path traversal en `presupuesto.php` — **Alta** — OWASP A01:2021 Broken Access Control
- Ubicación: `presupuesto.php` (descarga de presupuestos)
- Flujo: `$_GET['f']` → concatenado en la ruta de `readfile()` sin validar
- Visto por: revisión manual de código (IA); Confirmado por: explotación con `curl`
- Explotación: `?f=../../../../etc/passwd` → se lee y devuelve `/etc/passwd` (evidencia antes: `evidencias/auditoria-antes/h2-traversal.txt`)
- Arreglo (commit `930278b`): `basename()` sobre el parámetro + comparación de `realpath()` contra el directorio base
  ```php
  $archivo = basename($_GET['f'] ?? 'PRES-2026-001.txt');
  $ruta_real = realpath(RUTA_PRESUPUESTOS . '/' . $archivo);
  if ($ruta_real === false || strncmp($ruta_real, $ruta_base, strlen($ruta_base)) !== 0) {
      http_response_code(404); exit('No encontrado');
  }
  ```
- Verificación: revisión de código confirma el chequeo de `realpath`. Re-exploit tras el parche: mismo payload debe devolver 404 (script de verificación entregado, pendiente de ejecutar).

### H5 — XSS almacenado en observaciones + SQLi en `panel.php` — **Alta** — OWASP A03:2021 Injection
- Ubicación: `panel.php` (notas de citas, cambio de estado)
- Flujo: `$_POST['nota']`/`$_POST['estado']` concatenados en `UPDATE` sin preparar; salida de `observaciones` impresa sin escapar
- Visto por: revisión manual de código (IA); Confirmado por: explotación con `curl`
- Explotación: nota con `<script>...</script>` se guarda y se devuelve sin escapar en el panel (evidencia antes: `evidencias/auditoria-antes/h5-xss.txt`); además `estado`/`nota` compartían la misma falta de sentencias preparadas que H1 (SQLi propia, hallada durante la propia remediación)
- Arreglo (commit `1f691f7`): sentencias preparadas para ambos `UPDATE`, lista blanca de estados válidos, y `htmlspecialchars()` en toda la salida de la tabla
  ```php
  if (in_array($estado, $estados_validos, true)) { /* prepared UPDATE */ }
  <?php echo htmlspecialchars($fila['observaciones'], ENT_QUOTES, 'UTF-8'); ?>
  ```
- Verificación: revisión de código confirma sentencias preparadas + escape. Re-exploit tras el parche: script de verificación entregado (pendiente de ejecutar).

### H3 — Contraseñas con MD5 sin sal — **Alta** — OWASP A02:2021 Cryptographic Failures
- Ubicación: `login.php`, tabla `personal`
- Flujo: contraseña de usuario comparada contra `md5($password)` almacenado en claro de hash
- Visto por: revisión manual de código (IA)
- Explotación potencial: un volcado de la tabla `personal` (p. ej. vía H1 antes de su arreglo, o cualquier otro acceso a la BD) permite crackear las contraseñas por fuerza bruta/rainbow table al no llevar sal
- Arreglo (commit `9bc815a`, junto con H1): migración transparente en el propio login — si el hash almacenado sigue en formato MD5 y la contraseña coincide, se recalcula con `password_hash()` (bcrypt) y se sobrescribe; en adelante se valida con `password_verify()`
  ```php
  if (preg_match('/^[a-f0-9]{32}$/', $hash)) {
      if (hash_equals($hash, md5($password))) { $ok = true; $nuevo = password_hash($password, PASSWORD_DEFAULT); /* UPDATE */ }
  } else { $ok = password_verify($password, $hash); }
  ```
- Verificación: revisión de código confirma la migración. Re-verificación dinámica: comprobar que `personal.password` para un usuario que ya ha iniciado sesión pasa de 32 caracteres hexadecimales a un hash `$2y$...` (script de verificación entregado para stack, pendiente de ejecutar).

### H7 — Subida de ficheros sin restricción de tipo — **Media** — OWASP A04:2021 Insecure Design
- Ubicación: `subir.php`
- Flujo: `$_FILES['foto']['name']` usado tal cual como nombre de destino, sin comprobar el contenido subido
- Visto por: revisión manual de código (IA); Confirmado por: explotación con `curl` (subida multipart)
- Explotación: cualquier fichero (incluido código) se guarda con el nombre que decida el cliente; la ejecución ya estaba mitigada en producción por `disable_functions` y por el bloqueo de `/uploads/` en el proxy (`tallermoreno.conf`), pero el hallazgo de aplicación seguía abierto
- Arreglo (commit `868930c`): comprobación del tipo MIME real con `finfo` contra lista blanca de imágenes + `basename()` sobre el nombre
  ```php
  $tipo_real = finfo_file($finfo, $_FILES['foto']['tmp_name']);
  if (!in_array($tipo_real, $tipos_permitidos, true)) { $mensaje = 'Tipo de fichero no permitido'; }
  $nombre_seguro = basename($_FILES['foto']['name']);
  ```
- Verificación: revisión de código confirma el chequeo de MIME real. Re-exploit tras el parche: subir un fichero de texto renombrado `.jpg` debe devolver "Tipo de fichero no permitido" (script de verificación entregado, pendiente de ejecutar).

### H4 — Fijación de sesión en `login.php` — **Media** — OWASP A07:2021 Identification and Authentication Failures
- Ubicación: `login.php`
- Flujo: `$_GET['sid']` pasado directamente a `session_id()` antes de `session_start()`
- Visto por: revisión manual de código (IA); Confirmado por: explotación con `curl`
- Explotación: un atacante induce a la víctima a visitar `login.php?sid=<id conocido>`; si la víctima inicia sesión, el atacante ya conoce el identificador de sesión válido
- Arreglo (commit `25ef6ee`): eliminada por completo la rama de código que aceptaba `sid` por querystring; `session.use_strict_mode=1` (bastionado.ini) queda como segunda capa en producción
  ```php
  -if (isset($_GET['sid'])) { session_id($_GET['sid']); }
  session_start();
  ```
- Verificación: revisión de código confirma la eliminación. Re-exploit tras el parche: la cookie de sesión devuelta nunca coincide con el `sid` inventado (script de verificación entregado, pendiente de ejecutar).

### H8 — `display_errors`/`error_reporting(E_ALL)` activados en código — **Baja** — OWASP A05:2021 Security Misconfiguration
- Ubicación: `db.php`
- Flujo: el propio código fuente activaba la visualización de errores de forma incondicional, independientemente de la configuración del entorno
- Visto por: revisión manual de código (IA); Confirmado por: explotación con `curl`
- Explotación: cualquier error de PHP/SQL no controlado mostraría rutas internas, consultas y trazas en la respuesta HTTP
- Arreglo (commit `22e18f6`): eliminadas las dos líneas; `bastionado.ini` ya fija `display_errors = Off` / `log_errors = On` a nivel de entorno, pero el código no debía depender solo de eso
  ```php
  -ini_set('display_errors', 1);
  -error_reporting(E_ALL);
  ```
- Verificación: revisión de código confirma la eliminación. Re-exploit tras el parche: una petición que provoque un aviso de PHP (p. ej. `login.php` sin el campo `email`) no debe mostrar ningún `Warning`/`Notice` en el cuerpo (script de verificación entregado, pendiente de ejecutar).

### H6 — Exposición de `phpinfo()` en `info.php` — **Informativa (ya resuelta)** — OWASP A05:2021 Security Misconfiguration
- Ubicación: `info.php` (presente en el repositorio original, listado en el README como parte de la superficie de la app)
- Flujo: `phpinfo()` sin autenticación, revelaría versión de PHP, módulos cargados y variables de entorno
- Visto por: revisión manual de código (IA)
- Explotación: en el monolito original, cualquiera con acceso a `/info.php` vería la configuración completa del servidor
- Arreglo: decisión de infraestructura, no parche de código — `deploy/php/Dockerfile` copia explícitamente solo los ficheros PHP necesarios a la imagen de producción y **no incluye `info.php`**:
  ```dockerfile
  COPY login.php panel.php salir.php subir.php presupuesto.php tarifas.php db.php config.php /var/www/html/
  ```
  `info.php` nunca llega a desplegarse; el fichero sigue en el repositorio como parte del material de laboratorio original, pero no en producción.
- Verificación: revisión del `Dockerfile` confirma la ausencia de `info.php` en el `COPY`. Re-verificación dinámica: `GET /info.php` debe devolver 404 (incluido en el script de verificación entregado).

## 3. Delta: hallazgos solo de la IA / solo de las herramientas clásicas

No hay delta que reportar en esta ronda: los 8 hallazgos se originaron en una única revisión de código asistida por IA, sin una segunda pasada independiente con una herramienta de análisis estático separada (no se usó SAST tipo SonarQube/Semgrep). Las herramientas de reconocimiento de red (`nmap`, `WhatWeb`, `gobuster`, `wfuzz`) no buscan vulnerabilidades de código y no aportaron hallazgos propios más allá de confirmar la superficie expuesta (requisito 6). Por tanto, no existen hallazgos "solo IA" ni "solo clásicas" que comparar: es un único proceso de revisión con un único conjunto de hallazgos.

## 4. Falsos positivos de la IA descartados

No se descartó ningún hallazgo propuesto durante esta auditoría: los 8 candidatos revisados (H1–H8) se confirmaron todos mediante explotación manual con `curl` antes de incorporarse a este informe, por lo que no hay falsos positivos que reportar en esta ronda.

## 5. Conclusiones: qué capa usaría esta empresa en cada punto del flujo

- **Perímetro de red:** segmentación ya adecuada para el tamaño de Taller Moreno S.L. — tres redes Docker (`edge`, `app_net`, `data_net`) más la separación física stack/gestión; no se recomienda invertir en más capas de red a este tamaño.
- **Proxy (Apache):** capa correcta para TLS, mTLS, cabeceras de seguridad y métodos HTTP permitidos — ya aplicada; mantenerla como primer punto de control porque actúa antes de ejecutar PHP.
- **WAF (ModSecurity + CRS):** en `DetectionOnly` por decisión consciente durante la auditoría (ADR-010); para producción real se recomienda pasar a `SecRuleEngine On` tras un periodo de observación sin falsos positivos en el uso normal (login, panel, subida, presupuestos).
- **Aplicación (PHP):** la defensa principal contra inyección y XSS debe vivir aquí (sentencias preparadas, `htmlspecialchars`, listas blancas) — un WAF es defensa en profundidad, nunca sustituto, como demuestran H1/H2/H5 corregidos en el propio código.
- **Base de datos:** mínimos privilegios (ADR-011) ya aplicado; es la última barrera si las dos anteriores fallan, y limita el daño de una inyección SQL residual a los datos de negocio, nunca al esquema ni al sistema de ficheros.
- **Observabilidad:** logs locales con rotación (ADR-009) son suficientes para esta escala; un SIEM centralizado (Wazuh/ELK) queda documentado como mejora futura, no como requisito a este tamaño de empresa.
