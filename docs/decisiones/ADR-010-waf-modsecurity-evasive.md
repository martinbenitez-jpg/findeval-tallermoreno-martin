# ADR-010: ModSecurity con OWASP CRS en modo deteccion y mod_evasive

## Contexto
La checklist (secciones 4 y 10) pide un WAF y proteccion frente a conexiones y peticiones abusivas. La aplicacion tiene vulnerabilidades conocidas que se van a auditar, y el WAF no debe alterar esa auditoria.

## Decisiones y justificacion
1. **ModSecurity 2 con OWASP CRS, en `SecRuleEngine DetectionOnly`.** Las reglas se evaluan y todo ataque detectado queda registrado (audit log y error log del host), pero no se bloquea. Justificacion: aporta visibilidad y evidencias sin cambiar el comportamiento de la aplicacion durante la auditoria; pasar a `On` es un cambio de una linea cuando se haya revisado que no genera falsos positivos en el uso normal (login, panel, subida, presupuestos).
2. **mod_evasive** con umbrales altos (20 peticiones/s a la misma URL, 150/s al sitio, bloqueo de 10 s). Frena rafagas abusivas sin molestar a un usuario humano. Checklist 4.
3. Logs de ModSecurity en el mismo directorio del host que el resto (rotacion ya cubierta por ADR-009).

## Limitaciones conocidas
- En DetectionOnly el WAF **no protege**: solo detecta. Es una decision consciente y reversible.
- mod_evasive lleva la cuenta por proceso de Apache; con el MPM event una rafaga repartida entre procesos puede no alcanzar el umbral. Es una defensa basica; no sustituye a un limitador a nivel de red.
- Las reglas CRS son las del paquete de Ubuntu 24.04 (version fijada por la distribucion).

## Evidencias
evidencias/despues/bloque-2b-stack.txt, bloque-2b-gestion.txt, bloque-2b-verif-stack.txt
