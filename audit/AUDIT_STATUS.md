# Auditoría independiente de ArgentinaCraft

Fecha UTC: 2026-12-06. Rama de Claude: `ccr-131f7125-74va7n`. SHA auditado: `5f6c05f51514635c4e515b35b9bffa78b584e026`. Base de comparación: `2bb806cc5d07031fdc0f5c5aed15e4f9dfb1fcb5`. Cuatro commits, desde la migración a Axolotl-PM hasta los ajustes de arranque.

## Último ciclo

Último SHA auditado: `cd0f10e1f9b05ac4d43bfa93cb405435d96d0304`. Rama de Claude: `ccr-131f7125-74va7n`. Ver ciclo 6.

## Dictamen

**Producción privada y V1.0: no aprobadas.** Hay un arranque independiente en Linux AMD64 y una respuesta de descubrimiento RakNet. Falta validar el ingreso de un cliente Bedrock autenticado y **no se hizo la prueba desde el dispositivo físico de Noah**. La prioridad es cerrar el acceso privado, terminar el primer recorrido jugable y verificar recuperación completa. El resto de las provincias, la tienda y las mejoras fuera del primer recorrido siguen sujetas al alcance V1.0.

## Hallazgos abiertos

Todos corresponden al SHA indicado. Verificación posterior pendiente para cada hallazgo.

| ID | Prioridad | Evidencia y reproducción aislada | Impacto y corrección propuesta |
|---|---|---|---|
| AC-01 | P0 | `server/server.properties:7,12,22` y `scripts/install.sh:23-26`. Instalar en runtime nuevo y leer la configuración copiada. Whitelist desactivada y archivo generado vacío. Xbox auth activada y PvP desactivado. | Un runtime expuesto con esta configuración carece del control de membresía requerido. Activar whitelist antes de abrir acceso y verificar con dos cuentas de prueba autenticadas, una autorizada y otra excluida. Verificar firewall, chat y permisos en el host final. |
| AC-02 | P1 | `scripts/backup.sh:6-9`. Detener un runtime de prueba, poner un progreso ficticio bajo `plugins/ArgentinaCraft_Core/players/` y una entrada ficticia en `white-list.txt`. Ejecutar backup, extraer en otro directorio y comparar archivos. Restauró los mundos, progreso ficticio y ops en el runtime normal, omitió whitelist, php.ini y PHAR. Con el directorio del plugin ausente, la ruta alternativa también reportó OK omitiendo ops y datos del plugin. | La recuperación pierde las reglas de admisión y puede perder progreso o permisos según el layout. Respaldar el layout efectivo, asegurar consistencia con guardado detenido o snapshot coordinado, crear archivos únicos y publicarlos de forma atómica. Documentar y probar reconstrucción, incluyendo artefactos fijados y rollback. |
| AC-03 | P1 | `Main.php:292-367,418-425`. Revisar las recompensas en ambas rutas de teletransporte: el sello se deduplica, el pago se aplica incondicionalmente y se ignora el resultado del teletransporte. Confirmación estática, sin cliente. | El saldo no representa visitas válidas únicas. Acreditar tras éxito y registrar visita y recompensa como una única operación idempotente por identidad estable. Probar repeticiones, cancelación, reconexión y reinicio. |
| AC-04 | P1 | `Main.php:182,586-626`. Revisar carga por nombre y escritura directa del JSON al salir o detener el plugin. Revisión estática. | Un corte puede perder cambios en memoria o dejar un archivo truncado que se lee como datos iniciales. Persistir progreso y recompensas de manera transaccional, probar recuperación ante corte y migración de datos existentes. |
| AC-05 | P1 | `worlds/`, `server/pocketmine.yml`, `Main.php:559-566`, `content/`. Inspeccionar `git ls-tree -r HEAD worlds` y arrancar con runtime vacío. Se crean cinco mundos planos. Portales y carteles tienen funciones vacías. NPC y misiones son datos de diseño sin integración activa. | Falta el recorrido mínimo. Construir y proteger el hub y el primer destino, conectar NPC y misión básica y probar el recorrido completo, sellos y regreso con un jugador. |
| AC-06 | P1 | `scripts/install.sh:29-39`, `scripts/start.sh:7-11`. Con motor ya presente y verificado, omitir PHP y el plugin preparado. El instalador finaliza con OK y el arranque falla. Con ambos preparados manualmente, el arranque pasó. | Un host nuevo no queda operativo siguiendo solo el instalador. Provisionar o exigir los prerrequisitos antes de reportar éxito, documentar la ruta exacta y probar la instalación limpia dos veces. |
| AC-07 | P1 | `.github/workflows/release.yml:3-7,26-52,68-111`. La rama auditada carecía de ejecuciones en GitHub. El workflow valida sintaxis y empaqueta. Descarga PocketMine upstream para el paquete completo mientras los scripts se basan en Axolotl-PM. | Un release puede pasar sin verificar arranque o gameplay, y el material distribuido puede referir a otro motor. Probar instalación, arranque y activación del PHAR con los mismos artefactos candidatos, y hacer que un fallo bloquee la etiqueta de release. |
| AC-08 | P2 | `scripts/engine.env:4-11`, `scripts/healthcheck.sh:3`. Los SHA-256 del motor y PHP coincidieron el 6 de diciembre, pero ambas URLs usan referencias móviles. El healthcheck solo verifica systemd. El motor advirtió que faltaba la extensión WebRTC y que RakNet está en desuso. | Fijar artefactos por versión y procedencia verificable, y comprobar respuesta del transporte que se usará. Subir prioridad si el cliente objetivo necesita NetherNet. ARM64 queda sin validar. |
| AC-09 | P3 | `PROJECT_STATE.md` aún menciona 5.52.1 como motor y lista arranque entre pendientes, a pesar de que reporta un arranque 5.52.0. El README conserva instrucciones del motor anterior. | Alinear el procedimiento de operación con la matriz y el motor realmente probado. |

## Resultados de pruebas

- **Aprobadas**. Verificación SHA-256 de ambos binarios contra `scripts/engine.env`, sintaxis Bash (5), parseo JSON (12) y YAML (5), sintaxis PHP, construcción de PHAR, repetición del instalador conservando configuración, arranque, activación del plugin, ping UDP, apagado limpio y carga de cinco mundos restaurados sin regeneración. El ping anunció Bedrock 1.26.60, protocolo 2225. PHP 8.3.29 ZTS con extensiones del motor. El paso JSON de CI devolvió 0 con archivos válidos y 1 con un JSON inválido inyectado en un directorio temporal.
- **Fallidas**. Instalación sin prerrequisitos, restauración de whitelist, php.ini y PHAR desde el archivo, y restauración de ops y datos en la ruta alternativa del backup. Para arrancar la restauración se reaprovisionaron manualmente motor, PHP, php.ini y PHAR. El motor regeneró una whitelist vacía. El progreso restaurado fue una fixture, sin reconexión de jugador.
- **Pendientes**. Auth positiva y negativa, ingreso desde el dispositivo de Noah, compatibilidad efectiva con el cliente actual, ARM64, systemd, firewall, recursos y recuperación ante caída en host objetivo. También chat, permisos, enlaces visibles, verificación de ausencia de monetización y tratamiento de datos en la experiencia real. La configuración desactiva reportes y estadísticas anónimas. Pendientes además spawns, rutas, monumentos, portales, menús, construcción libre, misiones, recompensas, transacciones, cooldowns, tienda y persistencia de sesión real.

## Reproducción del arranque y siguiente revisión

Clonar en un directorio propio y hacer checkout por SHA. Obtener el PHAR y PHP declarados y comprobar sus SHA-256 antes de ejecutarlos. Extraer PHP en `runtime/`, poner `runtime/bin/php7/bin` en PATH para construir el plugin, correr `bash scripts/build-plugin.sh` y `bash scripts/install.sh`. Usar `server-ip=127.0.0.1` y un puerto UDP de prueba libre en `runtime/server.properties`. Iniciar con `bash scripts/start.sh`, comprobar en el log la activación, el mensaje de listo y la respuesta UDP local, y apagar con `stop`. Mantener separados los datos de cada ejecución.

Se contrastaron las conclusiones con `REQUIREMENTS_MATRIX.md`, `PROJECT_STATE.md` y ADR 0001. No se encontró una auditoría inicial separada en el árbol del SHA. El próximo ciclo debe comparar el último SHA en `ccr-131f7125-74va7n` contra el SHA auditado, revisar correcciones por identificador y volver a ejecutar las pruebas afectadas antes de cerrar hallazgos. No se modificó ni desplegó código del proyecto.


## Ciclo 2 — Generación de HUB y Buenos Aires

**Pruebas aprobadas.** Lint de los siete archivos PHP, empaquetado y activación del PHAR. En runtime de un clon aislado, con localhost y puerto UDP efímero, ejecuté los comandos reales del motor por su consola. Hub completó 6.706 operaciones de bloques y Buenos Aires 49.223. **27 de 27 comprobaciones de bloques** pasaron, nueve al construir, nueve tras reiniciar y nueve tras volver a ejecutar ambos constructores. Cada respuesta de bloque se vinculó con su comando. Usé un controlador de proceso propio y los nueve casos del smoke, sin ejecutar sus órdenes globales de terminación. La muestra verifica persistencia y repetición en esas coordenadas. El recorrido y los spawns con cliente, el mapa completo, la conservación de cambios de jugadores y la interrupción de una construcción siguen pendientes.

**AC-05 sigue abierto.** El generador y las construcciones se verificaron en integración. Los portales físicos siguen sin teletransporte y aún faltan NPC, misión y protección. La matriz actualizada concuerda con esa separación. Los demás hallazgos de la línea base siguen abiertos por revisión del diff.

| ID | Prioridad | Archivo y evidencia reproducible | Impacto y corrección propuesta | Estado |
|---|---|---|---|---|
| AC-10 | P1 | `tests/smoke_build.sh:6-16,24` en `6641461`. Inspección estática. Las terminaciones de procesos abarcan coincidencias globales y el reset usa el runtime habitual. La comprobación de bloque puede leer la respuesta anterior si el nuevo comando falla. | Puede detener otros servidores del mismo usuario, borrar mundos del runtime habitual y aceptar respuestas obsoletas. Usar runtime temporal exclusivo, detener solo el proceso iniciado por la prueba y esperar una respuesta nueva por comando. | Abierto. Prueba de verificación del script corregido pendiente. |
| AC-11 | P1 | `Main.php:85-111,355-372` y `content/worlds/layout.json:25-31` en `6641461`. Comparar el destino fijo del comando y los lugares generados. Ejemplo: el Obelisco se construye en x=0, z=96. El destino codificado del comando es x=100, y=65, z=0. | El viaje turístico conserva destinos anteriores y puede dejar al jugador lejos del monumento. Derivar puntos seguros de llegada del layout real y comprobar el arribo a pie con un jugador. | Abierto. Diferencia de coordenadas confirmada estáticamente, prueba de cliente pendiente. |
| AC-12 | P2 | `Main.php:654-696` y `Build/BuildTask.php:22-40` en `6641461`. Al inspeccionar el comando administrativo se observa que no hay guardia por mundo ni recuperación explícita de construcciones interrumpidas. | Ejecuciones concurrentes o interrupciones pueden dejar cambios parciales. Para el piloto, construir fuera de sesión jugable; proteger contra ejecución concurrente antes de habilitar reconstrucción operativa. | Abierto. Solo se probó reconstrucción secuencial. |

Continuar desde `6641461d15c2b4ad1b44a4f6d653c3c9d8d80070`. El dictamen de lanzamiento se mantiene.


## Ciclo 3 — SQLite, recompensas y portales

SHA `05661b3b7ff26dfcae7338f1e2a61aa1abe07db7`. Pasaron las 26 comprobaciones unitarias, el empaquetado y el arranque real en localhost. El plugin anunció cinco portales y creó SQLite. Tras apagar limpiamente, el backup normal incluyó SQLite y la copia extraída devolvió `PRAGMA integrity_check = ok`. La whitelist siguió ausente del archivo. Se comprobó la geometría de pads con la suite PHP. Quedan pendientes el viaje real, la autenticación y el cliente físico de Noah. El smoke conserva terminaciones globales y borrado del runtime habitual, por lo que no se ejecutó. Se contrastaron los resultados con la sección SQLite y portales de la matriz.

- **AC-03 P1, verificación parcial.** `Storage/Database.php::award` evita pagos repetidos por jugador y referencia, incluso tras reabrir SQLite. `Main.php::teleportToProvince` y `teleportToLandmark` siguen ignorando el resultado del teletransporte y pueden anunciar llegada y acreditar aunque el motor rechace el viaje. El sello y el pago de provincia también se escriben por separado. Condicionar efectos a una llegada exitosa y agrupar sello y pago de provincia en una transacción. Verificación de cancelación y fallo intermedio pendiente.
- **AC-04 P1, mitigado parcialmente.** El progreso nuevo ya sale del JSON y se conservó tras reabrir la base en pruebas unitarias. Falta verificar recuperación ante corte y datos anteriores. **AC-13 P1, nuevo y abierto.** Al arrancar con una fixture previa en `runtime/plugins/ArgentinaCraft_Core/players/auditfixture.json` (75 monedas y un sello), la tabla `players` quedó vacía y no existe migración del formato previo en `Main.php::onEnable` ni `Storage/Database.php::migrate`. Antes de actualizar un servidor con progreso, migrar los registros con identidad verificada o documentar y verificar que el piloto parte de cero. Revalidación pendiente.
- **AC-11 P1, mitigado parcialmente.** Los destinos se leen del layout, corrigiendo el desacople anterior por inspección. La llegada con cliente y la libertad de todos los puntos del mapa generado quedan pendientes en esta revisión.
- **AC-01 P0 y AC-02 P1 siguen abiertos.** Sin cambio de whitelist en la configuración. La restauración SQLite con servidor detenido pasó, pero sigue faltando recuperar la lista de admisión y verificar consistencia de copias en operación.
- **AC-05 P1 y AC-10 P1 siguen abiertos.** Los portales avanzaron a lógica con geometría probada. Faltan el circuito con jugador, NPC, misión, protección y aislamiento del smoke. Los demás hallazgos permanecen abiertos.

Producción privada y V1.0 siguen sin aprobarse. Próxima comparación desde `05661b3b7ff26dfcae7338f1e2a61aa1abe07db7`.


## Ciclo 4 — Misiones, mundos, protección y despliegue

SHA `d63534229f40aad0e07754149a2cbd9cb3626be6`. Contrastado con las actualizaciones de `REQUIREMENTS_MATRIX.md`. Pasaron **39 comprobaciones unitarias y 46 de misiones**, el build del PHAR y la creación del ZIP de panel con un puerto de prueba. En runtime aislado Linux AMD64, en localhost y puerto UDP efímero, arrancó el motor, se construyeron automáticamente los cinco mundos turísticos y apareció el mundo libre. Tras apagado limpio y segundo arranque, los seis mundos siguieron presentes y no se repitió la construcción. Se usó un controlador que solo detuvo su proceso. La simulación del provisionador terminó; la ejecución real como root, systemd, reglas de red y el panel no se probaron.

- **AC-01 P0, abierto y confirmado por inspección.** `server/server.properties:7` sigue desactivando la whitelist. `scripts/provision.sh` abre UDP y `scripts/make-bundle.sh` conserva esa configuración en el ZIP. Corregir los dos caminos y probar admisión de una cuenta autorizada y rechazo de otra.
- **AC-06 P1, persiste en el camino recomendado.** `scripts/provision.sh:15-21` extrae el tar en `runtime/bin`, pero el archivo comienza en `bin/php7`, por lo que deja `runtime/bin/bin/php7/bin/php`. `scripts/start.sh:7` busca `runtime/bin/php7/bin/php`. Además, el provisionador invoca `build-plugin.sh` por medio de `su` sin añadir el PHP recién instalado a PATH. En un VPS limpio, la construcción o el arranque puede fallar. Verifiqué el prefijo con `tar -tzf` y comparé ambas rutas. El arranque aislado pasó al extraer en `runtime/` y usar explícitamente el PHP provisto. Corregir extracción y selección de binario y validar instalación limpia. Estado abierto.
- **AC-14 P1, nuevo.** `Main.php:708-723` decide si reconstruir exclusivamente por marcas `built:` de SQLite. Si SQLite y mundos provienen de respaldos diferentes, conservar la marca de un mundo perdido puede dejar un mundo plano recién creado sin reconstrucción. Evidencia estática. Comprobar correspondencia entre la marca y el mundo real con un flujo explícito de recuperación y verificarlo en una copia. Abierto, sin prueba de restauración desalineada.
- **AC-05 P1, avance verificado.** Se probaron lógica de misiones y logros, generación de todos los mundos y presencia del mundo libre. La matriz confirma que faltan NPC como entidad y que protección, formularios y portales requieren prueba con cliente. El circuito inicial sigue abierto.
- **AC-03 P1, pago por teletransporte retirado.** Se elimina el pago directo de viajes. La ruta que añade sellos aún no condiciona el progreso al éxito de `teleport()`. Las suites sí verifican lógica de recompensas, compras y persistencia de misiones. Se mantiene abierto hasta probar la visita y el sello en el flujo real.
- **AC-07 P1, mejora parcial.** El nuevo CI ejecuta suites de comportamiento. La auditoría ejecutó localmente los mismos comandos. Sigue pendiente vincular la validación del candidato con el workflow que publica releases y exigir arranque y carga del plugin en ese flujo.
- **AC-02, AC-10 y AC-13 abiertos.** El backup no cambió. Se agregó un segundo smoke que conserva terminaciones globales y borra mundos y SQLite del runtime habitual. No vi una migración JSON en el diff. AC-04, AC-08, AC-09, AC-11 y AC-12 se mantienen en seguimiento. AC-08 mejora por la incorporación del healthcheck RakNet; las referencias de descarga siguen siendo móviles.

Producción privada y V1.0 siguen sin aprobarse. La conexión desde el dispositivo físico de Noah sigue pendiente. Próxima comparación desde `d63534229f40aad0e07754149a2cbd9cb3626be6`.


## Ciclo 5 — Construcción del PHAR y conexión del piloto

SHA `0e7db7ad49987b5ef10bb10e857c4b06c093c200`. Comparado con `d635342` y contrastado con la actualización de la matriz sobre el primer intento de despliegue.

- **AC-06 P1, corrección puntual verificada.** En un árbol aislado del SHA, pasó la sintaxis del provisionador y DRY_RUN mostró extracción en `runtime/`. El SHA-256 del tar coincidió. Tras extraer en esa ruta, se pudo construir el PHAR sin `PHP_BINARY` y con PATH limitado a `/usr/bin:/bin`. El PHP empaquetado emitió un aviso de OPcache y devolvió éxito. Verificación completa del provisionador bajo el usuario del servicio y del VPS después del cambio pendiente.
- **AC-15 P0, bloqueo de aprobación por conexión, causa abierta.** Las capturas aportadas muestran que el cliente tiene configurada la IP que coincide con el alta del VPS en São Paulo, UDP 19132, y queda en «Localizando servidor…». Según el diagnóstico aportado, el VPS respondió a consultas externas y durante cuatro intentos del móvil no se observó tráfico de ese cliente en el servidor. La captura de paquetes y el estado del VPS se informaron y no se replicaron en esta revisión. Verificar otro dispositivo en una red independiente con intento de ingreso y captura simultánea, y luego repetir desde el dispositivo físico del piloto. No se puede atribuir el fallo a un proveedor ni confirmar compatibilidad a partir de la evidencia actual.
- **AC-01 P0 abierto.** El diff no cambia la configuración base de whitelist. Pendiente verificar las reglas de admisión del host y el rechazo de una cuenta autenticada excluida.

El servidor informado está en operación. El piloto no está aprobado. Próxima comparación desde `0e7db7ad49987b5ef10bb10e857c4b06c093c200`.


### Seguimiento de AC-15 — Control desde el celular

La rama de Claude continúa en `0e7db7ad49987b5ef10bb10e857c4b06c093c200`. El usuario confirmó que la captura de Minecraft por datos móviles, con descarga de packs en curso (2 de 24), corresponde a otro servidor agregado manualmente. Ese control confirma que el celular puede avanzar hasta la descarga de recursos en un servidor externo. El usuario informa que ArgentinaCraft sigue sin admitir una sesión desde los dispositivos probados. El control acota el fallo a la conexión con el destino actual, con causa abierta. Falta correlacionar en una misma captura el intento del jugador y la consulta externa, y verificar un ingreso autenticado desde el dispositivo físico del piloto. AC-15 P0 permanece abierto.


## Ciclo 6 — Diagnóstico de transporte Bedrock

SHA `cd0f10e1f9b05ac4d43bfa93cb405435d96d0304`, comparado con `0e7db7a`. La matriz mantiene AC-15 abierto y declara que el diagnóstico todavía no se ejecutó en el VPS. Pasaron `bash -n scripts/diag.sh` y `python3 -m py_compile scripts/diag_rak.py`. La prueba del resumen con una trama sintética aislada falló según el criterio de distinguir una solicitud de una sesión conectada. No se capturó tráfico real ni se modificó el VPS.

- **AC-16 P2, abierto.** `scripts/diag_rak.py:37-39` imprime «llegó a conexión real» con solo un `OpenConnectionRequest1` entrante. Reproduje el resultado con una trama IPv4 UDP al puerto 19132, sin ninguna respuesta ni paquete posterior. Puede inducir a diagnosticar autenticación o versión antes de completar el intercambio RakNet. Distinguir solicitud observada, respuesta y etapas posteriores, y reservar ingreso confirmado para un evento del servicio o el cliente. Verificación de corrección pendiente.
- **AC-15 P0, abierto.** El estado de proyecto registra el error Terracotta / InitialConnection-149 en Android 1.26.66 y acceso HTTP al VPS reportado desde el celular. HTTP acredita alcance TCP para esa prueba. Sigue pendiente correlacionar el intento UDP con una consulta externa simultánea y validar una sesión autenticada desde el dispositivo físico de Noah. La observación local de que falta WebRTC no verifica por sí sola el transporte activo del VPS ni la causa del fallo.

Próxima comparación desde `cd0f10e1f9b05ac4d43bfa93cb405435d96d0304`.


### Seguimiento de AC-15 — Ingreso confirmado

Informe de cierre del 2026-12-08 aportado por el usuario. La prueba coordinada registró señalización TCP/25565 y tráfico bidireccional UDP/19132. El participante confirmó el ingreso desde el celular por datos móviles y el viaje a Mendoza. El informe verifica Xbox auth, whitelist y ausencia de privilegios de operador para la cuenta probada. **AC-15 cerrado para el entorno y cliente probados**. Las pruebas de ingreso de una cuenta excluida, restauración completa y recorrido integral continúan pendientes. La versión posterior de gameplay se publicó separadamente en `feature/complete-worlds` (`75b6b2f`); la rama de Claude conserva su SHA de auditoría.
