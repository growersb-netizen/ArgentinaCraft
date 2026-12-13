# PROJECT_STATE — ArgentinaCraft (2026-12-06)

**Estado real: pre-alfa. NO está en producción. El motor arranca y responde por red (verificado); falta contenido, lógica del plugin y prueba con cliente real.**

## Hecho en esta etapa
- 2026-12-12: texturas Faithful 64x en el servidor (`scripts/textures.sh`, instaladas por `update-engine.sh`; créditos en `CREDITS.md`). Probado: el motor carga el paquete sin errores.
- Motor elegido (provisional): Axolotl-PM 5.52.1 → docs/decisions/0001-motor.md
- Repo reestructurado: `content/` (JSON de diseño), `scripts/` (install/start/backup/health/build-plugin), `deployment/systemd/`, `server/` (config real del motor), `legacy/bds-reference/` (BP y config BDS, aislados).
- Plugin empaquetable como PHAR (`scripts/build-plugin.sh`, probado: genera el PHAR con plugin.yml, config.yml y Main.php). Config movida a `resources/`.
- `server.properties`/`pocketmine.yml` con claves reales, `xbox-auth=true`.

## Verificado el 2026-12-06 (Linux x86_64)
- Axolotl-PM 5.52.0 + PHP 8.3 oficial de pmmp (todas las extensiones presentes) arrancan con `scripts/start.sh`.
- Carga el plugin PHAR y crea/carga los 5 mundos. Autenticación Xbox activa.
- Ping RakNet local: MOTD correcto, MC 1.26.60, protocolo 2225.
- Bugs hallados y corregidos: `enable-ipv6` rompía el arranque sin IPv6; php.ini con opcache inexistente.

## Construcción procedural (2026-12-06)
- `/acbuild <hub|buenos_aires>` construye por lotes (HUB 6.706 bloques, BA 49.223; <1 s) leyendo `content/worlds/layout.json`; `/acprobe` verifica bloques.
- `tests/smoke_build.sh`: arranque real + construcción + reinicio, 18 verificaciones OK.
- Hosting: ver docs/HOSTING.md (Oracle sigue gratis pero A1 bajó a 2 OCPU/12 GB y hay reclamo por inactividad).

## SQLite y portales (2026-12-06)
- `Storage/Database.php` (esquema versionado, WAL), `Portal/PortalManager.php`; Main.php reescrito (sin JSON por jugador, sin cajas ASCII).
- Tests: `tests/unit_test.php` (sin servidor, 27 checks) y `tests/smoke_build.sh` (arranque real, construcción, reinicio, puntos de llegada).
- Sin verificar: teletransporte real con un cliente Bedrock.

## Motor de misiones y logros (2026-12-06)
- `Quest/Catalog.php` (valida), `Quest/Engine.php` (eventos y recompensas), tablas SQLite v2. 15 misiones cargadas, 6 disponibles hoy (Buenos Aires); 18 logros.
- Tests: `tests/quest_test.php` (≈40 checks sin servidor), smoke ampliado (estatua secreta, carga de contenido).
- Aviso del motor al arrancar: RakNet "obsoleto"; NetherNet no disponible (falta ext-webrtc). Hay que confirmar con un cliente real que conecta bien.

## Provincias, protección, menús, tienda (2026-12-06)
- Los 5 mundos (HUB + 4 provincias) se construyen con `/acbuild <mundo>`; mundo libre `libre` (creativo, se crea solo).
- Protección, menús por formulario, quioscos del HUB y tienda cosmética: implementados, **sin prueba con cliente real**.

## NO hecho (ver REQUIREMENTS_MATRIX.md)
Arranque del motor, mundos, SQLite, anti-farmeo, quests, NPCs, portales, tienda, logros reales, protección, CI de tests, despliegue en servidor.

## Bloqueos
1. Prueba con cliente Bedrock real: requiere el dispositivo de Noah.
2. Sin servidor Linux accesible ni credenciales: despliegue real pendiente. No se asume Oracle Free Tier.

## AC-15 — el cliente Bedrock de Noah no conecta (ABIERTO, 2026-12-07)
Hechos verificados:
- VPS Vultr São Paulo `216.238.107.148`, servicio activo, 5 mundos construidos; responde RakNet local y a chequeadores externos (versión 1.26.60, protocolo 2225).
- Cliente Android 1.26.66 muestra `Terracotta / InitialConnection-149` y la lista queda en "Localizando servidor". Con WiFi y datos móviles; puertos 19132 y 25565; IP y hostname de Vultr.
- El mismo celular conecta a un servidor público; llega por TCP al VPS (prueba HTTP temporal). En las capturas hechas, ningún paquete UDP del celular llegó al VPS.
- Referencia local (mismo PHP pmmp 8.3, mismo phar): sin extensión `webrtc`; el motor avisa que NetherNet no está disponible y que RakNet está obsoleto; transporte por defecto `nethernet,raknet`, por lo que solo RakNet queda activo.
Sin verificar: el VPS real (proceso, PHP, logs de 00:12:58Z y 01:58:05Z) — se revisa con `scripts/diag.sh a|b`; etapa del handshake — `scripts/diag.sh c`.
Reglas del bloqueo: no desactivar auth, no abrir puertos a ciegas, no tocar mundos; no dar AC-15 por resuelto hasta que Noah entre desde su dispositivo.

## Actualización del motor a 26.70 (2026-12-12)
- Causa: Bedrock 26.70 salió el 2026-12-08; el VPS corría Axolotl-PM 5.52.0 (solo 26.60), así que el celular y la PC de Noah ya no entraban.
- Arreglo: Axolotl-PM 5.53.0 (tag 5.53.0, SHA-256 `b10e85ef…4b36`), fijado en `scripts/engine.env` a la URL del tag (ya no `latest`).
- Verificado localmente (mismo PHP pmmp 8.3): arranca como `versión de servidor v26.70`, `tests/smoke_autobuild.sh` AUTOBUILD OK, unit/quest/kart OK.
- `scripts/update-engine.sh` probado en simulación (5.52.0 → 5.53.0 con mundos existentes, y vuelta atrás). Falta: correrlo en el VPS y confirmar entrada real de Noah.

## Piloto: El Castillo y las Minas (2026-12-12)
- `Build/Castle.php` + mundo `castillo`; paseo `mina` en `AdventureRides`/`AdventureSites`; menú, `/castillo` y carteles en `Main.php`.
- Verificado local: se construye solo (75.215 bloques en ~2 s), 15 carteles puestos, no reconstruye al reiniciar
  (`tests/smoke_castle.sh` CASTILLO OK), unit/quest/kart OK. Update simulado: instala motor + plugin, no-op si está al día,
  vuelta atrás completa (motor, plugin y código) si no arranca bien.
- Aplicado en el VPS el 2026-12-12 y Noah lo recorrió (pidió arreglar el pozo y que no se muera de hambre: hecho).

## Centro de Buenos Aires, primera tanda (2026-12-12)
- `Build/BaKit|BaPlaza|BaAvenida|BaColon|BuenosAiresCity.php`; `refreshBuenosAiresCity()` en `Main.php` (meta `ba-ciudad:v1`),
  se arma después de iluminación, interiores y circuito; no pisa carteles existentes ni la zona de llegada (x -8..8, z 6..19).
- Verificado local sobre el mundo ya construido: 444.219 bloques, 18/18 carteles, no reconstruye al reiniciar
  (`tests/smoke_ba_city.sh` CENTRO OK); revisión de trampas 0 trabados (castillo, puerta del HUB y Buenos Aires).
- Hambre apagada fuera de la reserva de supervivencia (`applyMode`).
- Aplicado en el VPS el 2026-12-12 (junto con las texturas Faithful 64x).

## Buenos Aires segunda tanda: Corrientes y Planetario (2026-12-12)
- `Build/BaFont|BaLot|BaCorrientes|BaPlanetario|BaSegundaTanda|BaStaffTalk.php`; `refreshBaSegundaTanda()` y
  `refreshBaStaff()` en `Main.php` (meta `ba-corrientes:v2`). Rehace la Corrientes vieja (x 42..201) y suma el Planetario
  con el parque de Palermo (x 203..300). Saca los carteles viejos de esa zona y deja los de afuera.
- 13 lotes en Corrientes (Güerrín, La Ideal con milonga, Café La Paz, Gran Rex, San Martín con torre de 5 pisos, Ópera,
  Astral, Lola Membrives, librerías, disquería, kiosco, paseo), 15 personajes que hablan y dan cosas, 8 peatones.
- Verificado local: 895.143 bloques, 21/21 carteles, 15 personajes, no reconstruye al reiniciar
  (`tests/smoke_ba_corrientes.sh` CORRIENTES OK); trampas 0 trabados y 16 lugares clave alcanzables.
- Aplicado en el VPS (2026-12-12).

## Las Catacumbas (2026-12-12)
- Noah se aburría a los 2-3 minutos; Rodri eligió «Pelear». Mazmorra de 7 salas debajo del castillo con monstruos,
  trampas, jefe final y premio (ver CHANGELOG). Revisión de trampas OK y `tests/smoke_catacumbas.sh` OK en runtime/.
- No probado con un jugador real: cuánto pegan y cuánto aguantan los monstruos. Si es muy difícil o muy fácil para Noah,
  se ajustan HP/DAMAGE en `Entity/Monster.php`.
- Aplicado en el VPS (2026-12-12), aprobado por Rodri.

## Tienda con armas, armaduras y mascotas (2026-12-12)
- Rodri pidió las 3 ideas (gastar monedas, desafíos diarios, más mazmorras) y terminar Córdoba, Mendoza y Misiones.
  Orden: tienda → desafíos diarios → provincias completas, cada una con su mazmorra.
- Tienda lista: `tests/smoke_tienda.sh` TIENDA OK. No probado con un jugador real (cómo se ven las mascotas en el celular).
- Aplicado en el VPS (2026-12-12).

## Desafíos del día (2026-12-12)
- 3 desafíos por jugador por día con monedas, premio extra por hacer los 3 y por días seguidos (ver CHANGELOG).
- `tests/unit_test.php` UNIT OK y `tests/smoke_desafios.sh` DESAFIOS OK; tienda y Catacumbas se volvieron a probar OK.
- Falta: aplicarlo en el VPS. Después: Córdoba, Mendoza y Misiones completas, cada una con su mazmorra y jefe.

## Córdoba completa (2026-12-12)
- Sierras, centro histórico, Carlos Paz con Reloj Cucú y dique, y la mazmorra de las Grutas de Ongamira con su jefe.
- Se construye sola una vez (`cordoba-completa:v1`). 21 carteles, 9 personajes + El Baqueano.
- Verificado: `smoke_cordoba.sh`, `trap_check.py` (0 trabados), unit, quest, catacumbas, desafíos y tienda.
- Pendiente: Misiones con el mismo esquema (`PROVINCE_CITIES` en Main.php).

## Mendoza completa (2026-12-12)
- Aconcagua con sendero y Plaza de Mulas, bodega con cava y viñedos, centro (Plaza Independencia, Teatro, peatonal,
  Plaza España), Parque San Martín con Teatro Griego y Cerro de la Gloria, y la mazmorra Minas de Paramillos.
- Se construye sola una vez (`mendoza-completa:v1`). 17 carteles, 10 personajes + El Minero Viejo.
- Verificado: `smoke_mendoza.sh`, `trap_check.py` (0 trabados), unit, quest y `smoke_cordoba.sh`.
- Pendiente: Misiones.

## Misiones completa (2026-12-12)
- Cataratas con pasarelas y Garganta del Diablo, San Ignacio Miní, yerbal y secadero, kiosco de chipá, Hito Tres
  Fronteras y la mazmorra Cuevas del Pombero (jefe El Pombero, sin animales en peligro como enemigos).
- Se construye sola una vez (`misiones-completa:v1`). 16 carteles, 9 personajes + armero.
- Verificado: `smoke_misiones.sh`, `trap_check.py` (0 trabados), unit, quest, Mendoza y Córdoba.
- Texturas: siguen las Faithful 64x; las rosas/negras en el celular se arreglaron borrando los datos en caché.
- Pendiente: aplicarlo en el VPS.

## La Isla de los Desafíos (2026-12-13)
- Mundo `isla` con 6 pruebas (Torre Arcoíris, Fiesta de Colores, Laberinto, Botón Misterioso, Gran Fuga, Coliseo con el
  Zombi Gigante), medallas y la Bóveda del Millón. Portal dorado al sudeste del HUB.
- Se construye sola una vez (`isla:v1`, `isla:hub-gate:v1`). 26 carteles, Rulo + el Entrenador.
- Verificado: `smoke_isla.sh`, `trap_check.py` (0 trabados), unit, quest.
- Pendiente: aplicarlo en el VPS.
