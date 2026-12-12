# ADR-004: acceso SSH solo desde la red de gestion, con clave protegida
- Contexto: el SSH es el acceso de administracion al servidor de produccion.
- Decision: SSH solo por clave ed25519 con contrasena, sin root, y solo desde la maquina de gestion (10.10.10.2). Dos capas independientes: ufw permite el 22 unicamente desde esa IP, y sshd lo repite con AllowUsers stack@10.10.10.2.
- Verificacion adicional: factor de posesion (la clave privada, que solo existe en la VM de gestion) mas factor de conocimiento (su contrasena), mas restriccion de origen. Una contrasena filtrada o un servicio expuesto no bastan para entrar.
- Motivos: ed25519 es corta y rapida y evita los problemas de parametros de RSA; sin contrasena SSH desaparece la fuerza bruta por contrasenas; MaxAuthTries y LoginGraceTime limitan los intentos; dos capas independientes evitan que el fallo de una deje el servicio abierto.
- Detalle de configuracion: el fichero se llama 00-bastionado.conf porque sshd aplica la PRIMERA ocurrencia de cada opcion y lee /etc/ssh/sshd_config.d/ por orden alfabetico. Con el nombre 99-bastionado.conf, el PasswordAuthentication yes de otro fichero de la imagen (cloud-init) se leia antes y ganaba: la prueba de acceso con contrasena seguia funcionando. Se detecto con la prueba 2 y se corrigio renombrando.
- Alternativas descartadas: VPN (WireGuard), que anade otro servicio expuesto para una red que ya esta aislada; contrasena SSH, por ser el vector mas atacado.
- Contras asumidos: si se pierde la VM de gestion o su clave, hay que entrar por la consola del hipervisor (acceso fuera del modelo de red); la clave sin contrasena en gestion rebajaria la proteccion, por eso lleva contrasena.
- Evidencia: evidencias/despues/04-ufw-tras-ssh.txt, 05-sshd-efectivo.txt, ssh-pruebas-final.txt
