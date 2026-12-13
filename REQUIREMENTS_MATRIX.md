# Matriz de requerimientos (estado real al 2026-12-06)

| Funcionalidad | Implementación | Pruebas | Estado |
|---|---|---|---|
| Motor arranca | scripts/install+start | arranque real en Linux x86_64 (2026-12-06): `¡Listo (1.0s)!`, apagado limpio | ✅ verificado |
| Servidor responde por red | RakNet UDP 19132 | ping RakNet local devuelve MOTD, MC 1.26.60, protocolo 2225 | ✅ verificado (sin cliente real) |
| Compatible con Bedrock 26.70 (2026-12-12) | Axolotl-PM 5.53.0 + scripts/update-engine.sh | arranque local `v26.70`, smoke_autobuild OK, update simulado con vuelta atrás | 🟡 falta aplicar en VPS y probar con Noah |
| Castillo con mundo subterráneo completo (piloto) | Build/Castle.php, mundo `castillo`, paseo `mina`, `/castillo` | tests/smoke_castle.sh CASTILLO OK, update simulado | ✅ aplicado en VPS, Noah lo recorrió |
| Centro de Buenos Aires completo (1ª tanda) | Build/BaPlaza, BaAvenida, BaColon, BuenosAiresCity | tests/smoke_ba_city.sh CENTRO OK, check_traps 0 trabados | 🟡 falta aplicar en VPS |
| Conexión de cliente real (Android/iOS/Windows) | — | requiere dispositivo de Noah | ⏳ pendiente |
| Autenticación Xbox | server.properties | ninguna | 🟡 configurado |
| Plugin como PHAR | scripts/build-plugin.sh | PHAR generado y `Cargando ArgentinaCraft_Core v1.0.0` en el motor | ✅ carga (funcionalidad aún sin probar con jugador) |
| Persistencia SQLite | no | no | ❌ |
| Anti-farmeo monedas | no (bug vigente en Main.php) | no | ❌ |
| Cooldowns / autosave | no | no | ❌ |
| HUB construido (plaza, bandera, cartel, 4 portales, 4 quioscos) | Build/HubBlueprint + layout.json | tests/smoke_build.sh (18 checks, incluye reinicio) | ✅ construido; ❌ sin NPCs ni teletransporte por pad |
| Buenos Aires (Plaza de Mayo, Casa Rosada, Av. 9 de Julio, Obelisco, Caminito, La Bombonera) | Build/BuenosAiresBlueprint | tests/smoke_build.sh | ✅ construido; ❌ sin NPCs/misiones |
| Córdoba (sierra, Lago San Roque, Manzana Jesuítica), Mendoza (Andes, viñedos, bodega), Misiones (selva, Cataratas del Iguazú) | Build/ProvinceBlueprints | tests/smoke_build.sh (bloques clave, puntos de llegada, reinicio) | ✅ construidos (estilo simple, bloques); 🟡 sin recorrido con cliente real |
| Recorribilidad sin quedar atrapado | spawns sobre suelo | solo verificación de suelo en spawns | 🟡 falta recorrido real con cliente |
| Portales físicos | arcos + pads construidos | verificados bloques | 🟡 el teletransporte por pad está implementado y testeado por geometría; falta probarlo con un cliente real |
| Carteles con nombre de provincia | no (fuente sin letras) | no | ❌ |
| Pasaporte | texto en chat | no | 🟡 parcial |
| NPCs | solo JSON | no | ❌ |
| Quests | solo JSON | no | ❌ |
| Logros (JSON) | 5 hardcodeados | no | ❌ |
| Tienda | solo JSON | no | ❌ |
| Protección / zona libre | no | no | ❌ |
| Backups | scripts/backup.sh | no probado | 🟡 |
| systemd / reinicio auto | deployment/systemd | no probado | 🟡 |
| CI de tests | solo validación JSON/YAML | — | 🟡 |
| Despliegue en servidor real | — | — | ❌ bloqueado (sin acceso) |

## Actualización 2026-12-06 — SQLite y portales
| Requisito | Estado | Evidencia |
|---|---|---|
| Persistencia SQLite con ID estable (XUID) | ✅ implementado | tests/unit_test.php (reinicio, identidad por ID); smoke: la base se crea al arrancar |
| Economía: recompensa única por (jugador, motivo), saldo atómico con libro mayor | ✅ | unit_test: duplicados no pagan, tampoco tras reiniciar |
| Pasaporte (sellos) persistente | ✅ | unit_test |
| Portales del HUB y de vuelta desde Buenos Aires leen layout.json | 🟡 código + geometría testeada; **sin prueba con cliente real** | unit_test (pads, bordes, altura, spawns fuera de pads) |
| Provincia no construida: aviso en vez de teletransportar | ✅ código | unit_test (isBuilt) |
| Landmarks con punto de llegada libre | ✅ | smoke: suelo sólido + 2 bloques de aire en cada punto (detectó la pirámide de Plaza de Mayo) |
| Mensajes sin cajas ASCII (comandos, bienvenida, pasaporte) | ✅ | revisión de código |
| Logros desde JSON, misiones, NPCs, tienda, protección | ❌ pendiente | /logros muestra solo provincias visitadas |
| Tope diario / anti-farmeo por tiempo | ❌ pendiente (hoy cada recompensa es de una sola vez) | |

## Actualización 2026-12-06 — Motor de misiones y logros
| Requisito | Estado | Evidencia |
|---|---|---|
| Catálogo que lee content/quests y achievements y los valida contra layout.json | ✅ | tests/quest_test.php; el servidor loguea "errores de contenido: 0" |
| Tipos de paso: arrive_in_world, reach_location, find_secret, walk_distance, claim, talk_to_npc | ✅ motor; talk_to_npc **sin NPCs reales todavía** | quest_test (incluye caminata, teletransporte no cuenta, NPC de prueba) |
| Misiones de provincias sin construir o con NPC inexistente: no disponibles (no rompen nada) | ✅ | quest_test |
| Progreso persistente por XUID, sin pagos duplicados tras reiniciar | ✅ | quest_test |
| Logros: por misión y por condición (entrar, sello, cantidad de sellos, monedas) | ✅ | quest_test |
| Misión del día (hora de Buenos Aires), una vez por día | ✅ | quest_test |
| Secreto: Estatua del Mate construida y detectable | ✅ | smoke (bloque) + quest_test (lógica) |
| /misiones y /logros dentro del juego | 🟡 código; sin prueba con cliente real | |
| Pasos talk_to_npc de Buenos Aires | ❌ quitados del contenido hasta tener NPCs | commit y content/quests/buenos_aires |
| Recompensas "experience", "title", "stamp" de las misiones | ❌ se ignoran (el validador avisa) | |
Cambios de contenido: ubicaciones de Buenos Aires por `landmark` (fuente única: layout.json); 2 logros que faltaban (lago_san_roque, vineyard_explorer, con 0 monedas: **valor a decidir**); condiciones agregadas a 7 logros.
Economía: ya no se pagan monedas por teletransportarse; las pagan misiones y logros.

## Actualización 2026-12-06 — Protección, menús, tienda, mundo libre
| Requisito | Estado | Evidencia |
|---|---|---|
| Protección: nadie rompe/pone bloques ni tira ítems salvo admins (excepto mundo libre) | ✅ código; **sin prueba con cliente real** | revisión de código; el modo aventura del servidor refuerza |
| Jugadores invulnerables; caer al vacío los devuelve al HUB | ✅ código; sin prueba con cliente | |
| Mundo libre para construir (creativo, se crea solo si falta) + /libre | ✅ existe y carga; 🟡 sin prueba con cliente | smoke: el mundo existe |
| Menú principal (/menu) y quioscos del HUB como formularios | 🟡 código; sin prueba con cliente | |
| Tienda solo cosmética (4 artículos de economy.json), una compra por artículo, saldo atómico | ✅ lógica | tests/unit_test.php (compra, saldo, duplicado, reinicio) |
| Quioscos con rótulos/hologramas | ❌ no hay (solo bloques de color) | |
| NPCs como entidades | ❌ no implementado: se usan quioscos tocables. Evaluar entidades tras probar con cliente | |

## Actualización 2026-12-06 — Las 4 provincias
- Las 15 misiones están disponibles. Misiones de cima exigen **altura** (`min_height`): subir de verdad, no solo teletransportarse al pie. Cubierto por tests/quest_test.php.
- Cada provincia: plaza de llegada, arco de regreso al HUB, landmarks con punto de llegada libre (verificado en el smoke).
- Limitaciones honestas: el agua de lago y cascadas es estática (sin animación de flujo); sin rótulos con el nombre de cada lugar; estética de bloques simple.


## Documentación (2026-12-06)
- DEPLOYMENT.md, RUNBOOK.md, CHANGELOG.md, ROADMAP.md y CI (`.github/workflows/ci.yml`) agregados; sin probar el CI en GitHub todavía. Docs viejos marcados como históricos. README corregido (sin afirmar producción).
- `scripts/provision.sh` (VPS x86_64, idempotente, DRY_RUN) agregado; solo probado en modo simulación. CI en GitHub: verde en f35f6f7.
- Primer despliegue real (Vultr São Paulo, 2026-12-06): `provision.sh` falló al construir el plugin (php no estaba en PATH y el tar de PHP se extraía en runtime/bin/bin). Corregido en build-plugin.sh y provision.sh; falta repetir el despliegue.
- AC-15 (conexión del cliente de Noah): abierto. Agregados scripts/diag.sh y scripts/diag_rak.py (solo lectura; sniffer probado con paquetes sintéticos en local, aún no usado en el VPS).

## Actualización 2026-12-08 — Piloto y recorrido turístico

- El informe del piloto confirma ingreso desde el celular por datos móviles y viaje a Mendoza, con autenticación Xbox y whitelist habilitadas. La configuración de transporte del VPS se administró aparte.
- Los mapas reciben señalización y tramos marcados hacia las paradas. La actualización agrega carteles sobre suelo firme y marca terreno libre. Conserva construcciones y progreso. El quiosco de información abre una guía breve.
- Las 15 misiones del catálogo se completaron en la suite de lógica. Las recompensas de experiencia turística, títulos y sellos especiales aparecen en el pasaporte y se calculan también para misiones ya completadas.
- El movimiento horizontal suma distancia fraccionaria. Los cambios de altura disparan la evaluación de objetivos de cima. El sello y el progreso de llegada requieren un teletransporte exitoso.
- Pendientes de validación en el VPS con esta versión: recorrido de las cuatro provincias con cliente Bedrock, interfaces, misiones y restauración completa. Los diálogos de NPC como entidades siguen en el roadmap.

## Guías del recorrido

- Cinco entidades humanoides con traje propio. Luz recibe en el HUB y Tango, Sol, Cumbre y Yacaré esperan cerca de la llegada de sus provincias. Al tocarlas se abre un diálogo con una pista local y acceso al listado de misiones.
- El juego suma cinco conversaciones y «La vuelta por Argentina». Al visitar a los cinco guías y volver a hablar con Luz, se ganan 75 monedas y el título «Embajador de ArgentinaCraft». Los avances de diálogo tienen una celebración de partículas para el jugador. El catálogo contiene 21 misiones.
- Los guías se crean a partir del layout y no se guardan dentro de los mundos. Sus misiones se guardan en la base de progreso existente. La apariencia y el diálogo táctil quedan pendientes de comprobación con el cliente físico.

## Fauna y bitácora

- Las cuatro provincias tienen cinco hábitats con carteles, vegetación y senderos. Hay quince entidades pasivas repartidas entre gallinas, ovejas, conejos, llamas y loros. Se instancian en el servidor y caminan en su entorno cuando tienen jugadores cerca.
- Al tocar un animal se abre una ficha. La primera observación en cada hábitat completa una misión, gana 15 monedas y queda registrada en **Bitácora de fauna** desde `/menu`. Hay 26 misiones en el catálogo.
- Dos arranques aislados sobre una copia de mundos existentes verificaron quince entidades sin duplicados, cinco carteles físicos y ausencia de regeneración del mapa. Pasaron 118 comprobaciones de lógica. Quedan por verificar la apariencia, el movimiento con jugadores y la interacción táctil desde un cliente Bedrock real. La fauna usa comportamiento de exploración acotado, sin reproducción ni domesticación.

## Revisión del recorrido desde el celular

- Se agregó la acción «Hablar» al personaje y dos accesos auxiliares al mismo diálogo: el cartel del puesto y `/guia` a corta distancia. El diálogo incluye las misiones activas, una pista y doce fichas turísticas con historia, coordenadas y viaje opcional.
- Los letreros del mapa dividen los nombres largos en líneas cortas y resaltan el texto. La actualización reescribe solo carteles reconocidos del proyecto.
- Cinco puestos turísticos con iluminación, techo y paleta propia, instalados sobre espacio libre. Dos arranques aislados sobre mundos existentes confirmaron cinco guías y cinco carteles de puesto sin regeneración. Las 118 comprobaciones de lógica pasan. Queda pendiente verificar la interacción táctil y la legibilidad de cada cartel en el celular después de instalar esta versión.

## Taller de construcción

- El menú y los guías abren un taller creativo separado de los circuitos turísticos. Cada jugador recibe una parcela propia por modelo. El cartel de la parcela vuelve a abrir las opciones del desafío.
- Cuatro modelos con referencia física y materiales: Obelisco, fachada jesuítica, bodega mendocina y mirador del Iguazú. El revisor toma en cuenta material, posición y huecos, ofrece pistas de corrección y registra una recompensa por modelo.
- El taller usa parcelas protegidas y los materiales del desafío. El mundo libre sigue disponible para construir sin plano.
- Pasaron 128 comprobaciones automatizadas. Un arranque aislado generó los cuatro modelos y verificó sus bloques y carteles en chunks reales. Quedan por probar el manejo táctil, los materiales y la entrega desde el cliente Bedrock.

## Exploración libre y supervivencia en las provincias

- El menú y los guías permiten viajar a cuatro zonas de supervivencia en los mismos mundos de las provincias. Cada zona incorpora árboles talables, depósitos de piedra y carbón, fauna que suelta recursos y terreno editable para fabricar y construir sin misión.
- Se activa supervivencia al entrar y aventura al salir. Las plazas, monumentos, bordes y animales de observación conservan su protección. Las zonas tienen cartel para volver a la plaza o al HUB.
- Las zonas se construyen una sola vez y el terreno no se repone automáticamente. Los animales de supervivencia pueden reaparecer tras un intervalo. Las pruebas aisladas comprobaron bloques de madera, piedra y carbón en las cuatro provincias antes y después de reiniciar, y los cuatro carteles de regreso. Pasaron 132 comprobaciones de lógica. Quedan por probar la recolección, el combate y los cambios de modo con un jugador Bedrock real.

## Recorrido con interiores y exposiciones

- La Casa Rosada tiene hall y sala de exhibición, dos casas de Caminito están amuebladas, catorce edificios de la avenida tienen planta baja con acceso y se despejó el túnel hasta la cancha de La Bombonera.
- En Córdoba se amuebló el archivo jesuítico y se agregó una estación con muelle en el San Roque. En Mendoza hay una sala de barricas y un refugio en la cara oeste de la montaña unido a un sendero iluminado. En Misiones hay una estación de selva y una pasarela hacia el mirador.
- Nueve exposiciones se abren tocando sus carteles. Cada una tiene una explicación, una pregunta y recompensa de una sola vez. El pasaporte muestra cuántas se visitaron.
- Pasaron 143 comprobaciones automatizadas. En Axolotl-PM verifiqué nueve carteles físicos, catorce puertas de la avenida y muebles detrás de cada entrada. En una copia existente se aplicó la mejora sin reiniciar la generación de los mundos. La prueba con cliente Bedrock de los recorridos, la visibilidad y las exposiciones sigue pendiente.

## Circuitos a pie

- Cuatro recorridos repetibles: avenida porteña, camino al San Roque, senda al refugio andino y pasarela del Iguazú. Se accede desde el menú o tocando el cartel de salida.
- Hay 23 placas que se pisan en orden. El juego indica la siguiente, registra el mejor tiempo en el pasaporte y entrega 20 monedas por circuito una sola vez. Completar los cuatro agrega 50 monedas y el título Explorador de circuitos. Un teletransporte interrumpe el intento.
- Pasaron 148 comprobaciones automatizadas. Dos arranques aislados confirmaron los cuatro carteles, las 23 placas con espacio libre encima y la conservación de los mundos. Pendientes las carreras completas y la interfaz desde un cliente Bedrock real.

## Penales en La Bombonera

- La cancha tiene un arco con blancos de tres puntajes, marca de tiro y cartel interactivo. Se puede llegar desde el menú. Cada tanda tiene cinco lanzamientos físicos desde la marca y registra el mejor resultado en el pasaporte. Llegar a ocho puntos da una recompensa de 35 monedas una sola vez.
- Pasaron 153 comprobaciones automatizadas. En una copia del servidor se comprobó la instalación del arco y la detección de un impacto físico en el blanco central, también tras reiniciar. Queda pendiente validar el uso de la pelota y una tanda completa desde el celular.

## Acabados de las construcciones existentes

- Buenos Aires: cornisas, balcón, pilastras, molduras e iluminación interior en la Casa Rosada. Nervaduras de color y aleros en Caminito. Barandas y luminarias laterales en La Bombonera.
- Córdoba: cubierta inclinada de ladrillo, pórtico y acabados interiores en el archivo jesuítico. Postes, barandas y faroles en el muelle. Mendoza: fachada de la bodega en capas, vigas, faroles colgantes, postes de viñedo y luz en el acceso al refugio. Misiones: estratos de piedra y musgo detrás de las caídas, vegetación de borde y luz en la pasarela.
- La mejora se aplica por lotes una vez por provincia. Dos arranques sobre una copia existente verificaron muestras de los acabados y comprobaron que entradas, exposiciones, cascadas y blancos de penales seguían intactos. Pasaron 153 comprobaciones de lógica. La valoración visual en Minecraft Bedrock sigue pendiente.

## Caminito y La Boca

- Caminito y La Bombonera tienen señalización separada desde la Plaza de Mayo. El viaje a Caminito empieza bajo su arco, al principio de la calle. El objetivo de la misión sigue dentro del paseo.
- Caminito incorpora un empedrado continuo, interiores en ambas hileras de conventillos, faroles en las entradas y una plaza con galería y paseo junto al agua. Se conservaron la exposición existente y el acceso al estadio.
- En dos arranques aislados se verificaron cuatro carteles, la calle despejada en ocho puntos, un interior amueblado, la plaza, el agua, la exposición y el blanco central de penales. El recorrido desde el celular y la versión instalada en el VPS siguen pendientes de comprobar.
