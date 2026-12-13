# Changelog

## Sin publicar (pre-V1.0)

### Arreglo: el Botón Misterioso tiraba abajo el servidor (2026-12-13)
- El botón de "¡Una torta!" usaba `VanillaItems::CAKE()`, que no existe en el motor: al tocarlo se caía todo el
  servidor (Noah veía "server closed"; el servicio vuelve solo a los ~2 minutos). Ahora usa `VanillaBlocks::CAKE()->asItem()`.
- Nuevo `tests/check_engine_calls.php`: revisa que cada llamada estática a clases del motor exista (este error
  pasa el chequeo de sintaxis). Revisó 4058 llamadas: no hay otra rota.

### La Isla de los Desafíos (2026-12-13)
- Mundo nuevo `isla` (`Build/IslaDesafios.php`, `isla:v1`, ~75 mil bloques), se arma solo una vez. Pruebas estilo
  programa de desafíos, todas originales:
  - Plaza con trofeo gigante, escenario con pantalla, Rulo el presentador (explica cada prueba) y la Bóveda del Millón
    (se abre con las 6 medallas: 300 monedas, lingotes, diamantes, esmeraldas).
  - Torre Arcoíris: 40 escalones en espiral sobre una pileta, 3 descansos, la cima con faro y trofeo.
  - Fiesta de Colores: piso de 25 baldosas, 10 rondas cada vez más rápidas, varios jugadores a la vez.
  - El Laberinto: 13x13 celdas de seto, con tiempo y récord por jugador.
  - El Botón Misterioso: 15 botones, 1 gana; los demás lanzan, ciegan, dan velocidad, galletitas o te encierran.
  - La Gran Fuga: celda con pared rajada, túnel, cuarto del guardia con llavero, patio con reja y zona de libertad.
  - El Coliseo (`Build/ColiseoZombis.php`): 3 rondas y la Gran Final contra el Zombi Gigante (`Entity/Monster.php`),
    tribunas, el Entrenador y la Sala de los Campeones.
- `ShowGame.php`: la lógica de las pruebas y las medallas (`isla:medalla:*`). Portal dorado al sudeste del HUB
  (`isla:hub-gate:v1`) y opción en el menú. Comando de prueba `/acisla`.
- Verificado: `smoke_isla.sh`, `trap_check.py` (0 trabados; la celda, la jaula y la bóveda tienen cartel de salida),
  unit y quest.

### Misiones completa con la mazmorra de las Cuevas del Pombero (2026-12-12)
- `Build/MisionesCiudad.php` (`misiones-completa:v1`, ~125 mil bloques) se arma sola una vez sobre la provincia base:
  - `MisionesCataratas`: herradura de saltos con la Garganta del Diablo, paseo inferior, paseo superior con escalera,
    balcón sobre la Garganta, isla, arcoíris de vidrio y selva con árboles de la jungla.
  - `MisionesRuinas`: San Ignacio Miní con plaza, cruz, lapachos, iglesia en ruinas con fachada tallada y altar,
    colegio con claustro y reloj de sol, y viviendas con galería de columnas.
  - `MisionesSelva`: yerbal con tareferos, secadero con barbacuá, casa del colono, kiosco de chipá y el Hito Tres
    Fronteras (ríos Iguazú y Paraná, obeliscos de Argentina, Brasil y Paraguay, mirador con mástil).
  - `CuevasPombero`: mazmorra detrás de la cascada: gruta, río subterráneo (ahogados), puente de lianas, nido de
    tarántulas, cueva del arcoíris, la guarida del Pombero (jefe) y el tesoro.
  - 9 personajes (`MisionesTalk`) con regalos y 16 carteles.
- `trap_check.py` reconoce más plantas y vidrios. Verificado: `smoke_misiones.sh`, `trap_check.py` (0 trabados en la
  provincia y en la mazmorra), unit, quest, `smoke_mendoza.sh` y `smoke_cordoba.sh`.

### Mendoza completa con la mazmorra de las Minas de Paramillos (2026-12-12)
- `Build/MendozaCiudad.php` (`mendoza-completa:v1`, ~129 mil bloques) se arma sola una vez sobre la provincia base:
  - `MendozaAndes`: el cono viejo se reemplaza por el Aconcagua (42 de alto) con glaciar en la cara sur, nieve, sendero
    en espiral iluminado, portada del parque con casilla del guardaparque, Plaza de Mulas (carpas, helipuerto, fogón)
    y cumbre con cruz, pirca, bandera y cofre.
  - `MendozaVinos`: bodega nueva en el mismo lugar (degustación, tanques de acero, sala de barricas y cava bajo tierra),
    galería con parral y viñedos con racimos de Malbec y Torrontés, rosas en las cabeceras, cajones y carreta.
  - `MendozaCentro`: avenida San Martín con acequias y plátanos, letras MENDOZA, Plaza Independencia (fuente elevada),
    Teatro Independencia (pórtico, sala con butacas rojas y palcos), peatonal Sarmiento con 12 negocios y Plaza España.
  - `MendozaParque`: Portones del Parque, lago con isla y puente, rosedal con pérgola, Teatro Griego (gradas, escenario
    y trono de la Vendimia) y Cerro de la Gloria con camino en espiral y el monumento al Ejército de los Andes.
  - `Paramillos`: mazmorra adentro del Aconcagua: Socavón (mineros), Galería helada con flechas, Gruta de cristales
    (arañas), lago subterráneo, la Caverna del Gigante de las Nieves (jefe que llama a sus guardias) y el tesoro.
  - 10 personajes (`MendozaTalk`) y 17 carteles. `CordobaTalk::show` ahora sirve para cualquier provincia.
- Verificado: `smoke_mendoza.sh`, `trap_check.py` (0 trabados, cumbre, cava, gradas y monumento alcanzables), unit,
  quest y `smoke_cordoba.sh`.

### Córdoba completa con la mazmorra de las Grutas de Ongamira (2026-12-12)
- Motor de mazmorras reutilizable: `Build/DungeonPlan.php` (cada mazmorra es un plan: salas, oleadas, rejas, trampas,
  carteles, premios); `DungeonGame` ahora juega cualquier plan. Las Catacumbas pasaron a ser un plan más.
- `Build/CordobaCiudad.php` (`cordoba-completa:v1`, ~113 mil bloques) se arma sola una vez sobre la provincia base:
  - `CordobaSierras`: el cono escalonado se reemplaza por un cerro redondeado con sendero en espiral iluminado, algarrobos,
    espinillos, piedras y una cumbre con cruz, banco, fogón y bandera.
  - `CordobaCentro`: Catedral (nave, crucero, cúpula, dos torres con campanas, pórtico, retablo, bancos), Cabildo
    (recova, patio con aljibe, galería alta y sala capitular), Plaza San Martín (estatua ecuestre, fuentes, tipas,
    jacarandás, tablado del cuarteto), Iglesia de la Compañía (bóveda de casco de barco), calle Obispo Trejo, Pasaje
    Santa Catalina y La Cañada con puentes.
  - `CarlosPaz`: costanera del lago San Roque con puestos, muelle y botes cisne, el Reloj Cucú (marca la hora de
    Argentina; el pájaro sale cada 5 minutos y en punto canta la hora) y el dique San Roque con paseo arriba y el río.
  - `Ongamira`: mazmorra en el acantilado de arenisca roja con 4 salas de pelea (Grieta, Cueva de los Pumas, Arroyo de las
    flechas y el Guardián de Piedra, que llama a los pumas), sala de pinturas rupestres, tesoro y El Baqueano como armero.
  - 9 personajes que hablan y regalan cosas (`CordobaTalk`): guías de Catedral, Cabildo y Compañía, el Cuartetero, la
    Alfajorera, el Heladero, el Relojero (dice la hora real), el Guardaparque y la guía de las pinturas. 21 carteles.
- Monstruos nuevos: Puma y Guardián de Piedra (jefe de 200 de vida).
- Pruebas: `tests/smoke_cordoba.sh` (comando `/acmazmorra`), caso `cordoba` en `tests/dump_build.php` y revisión de
  lugares donde trabarse (`trap_check.py`): 52.787 lugares alcanzables, 0 trabados.

### Desafíos del día (2026-12-12)
- `Core/DailyChallenges.php`: cada jugador tiene 3 desafíos por día (hora de Argentina), elegidos de una lista de 10 y
  fijos para ese día: monstruos y Rey de las Catacumbas, visitar 3 provincias distintas, hablar con 5 personajes,
  goles en los penales, llegar a la meta de un circuito, subirse a juegos, caminar 800 bloques, mimos a la mascota
  (solo si tiene una paseando) y visitar el castillo. Cada uno paga 15–50 monedas una sola vez.
- Hacer los 3 paga 50 monedas extra; si se hacen varios días seguidos, el premio sube 10 por día (hasta 100).
- Se ven en el menú («Desafíos de hoy») y al entrar al servidor; el avance aparece abajo de la pantalla.
- Ganchos: `Guide::$onTalk`, `Pet::$onCuddle`, `AdventureRides::$onStart`, muerte de monstruos (`Main::onMonsterDeath`),
  penales, circuitos, `recordProvinceVisit`, `teleportToCastle` y la caminata en `onPlayerMove`.
- Pruebas: casos nuevos en `tests/unit_test.php` (elección, no repetir, pago único, premio de los 3 y racha) y
  `tests/smoke_desafios.sh` con el comando de prueba `/acdesafios`.

### Tienda: armas, armaduras y mascotas (2026-12-12)
- La tienda ahora tiene secciones (Armas, Armaduras, Mascotas, Para lucir) y 13 artículos nuevos en
  `content/economy/economy.json`: espada de diamante, arco del cazador, hacha de guerra, espada de netherita, armaduras de
  malla, diamante y netherita (se ponen solas), y 6 mascotas (perro, gato, zorro, loro, panda y hada).
- Las monedas no se compran con plata, solo se ganan jugando; por eso la tienda puede vender cosas que ayudan a pelear.
- Mascotas (`Entity/Pet.php`, `Pets.php`): siguen al dueño a todos lados y entre mundos, no se lastiman, hacen corazones
  al tocarlas; se sacan a pasear o se guardan desde la tienda.
- El armero de las Catacumbas ofrece la tienda si tenés 100 monedas o más; la espada de netherita quema a los monstruos.
- Prueba nueva `tests/smoke_tienda.sh` (comando de prueba `/actienda`).

### Las Catacumbas: mazmorra para pelear debajo del castillo (2026-12-12)
- Se arma sola una vez (`catacumbas:v1`, ~37 mil bloques) cuando el castillo ya está. Se baja por una escalera nueva al
  fondo de las mazmorras (pasa por debajo del túnel de la mina). 7 salas en fila: Armería, Cripta de los Zombis, Pasillo
  de las Flechas, Nido de las Arañas, Antesala, Sala del Rey y Tesoro del Rey. `Build/Catacumbas.php`.
- Monstruos propios (`Entity/Monster.php`): zombis, momia, esqueletos con arco, arañas, arañitas y el Rey de las
  Catacumbas (esqueleto negro grande con corona y barra de vida). Persiguen, pegan y disparan solo dentro de su sala;
  no se guardan en el mapa.
- `CatacumbasGame`: la sala larga a sus monstruos cuando entrás y la reja se abre cuando los vencés; calaveras que tiran
  flechas en el pasillo; el Rey llama a dos guardias a 2/3 y a 1/3 de vida. Si te ganan no te morís: volvés curado a la
  última sala ganada. Te curás en las salas tranquilas. Un minuto sin nadie abajo y todo vuelve a empezar.
- Premio: Espada del Rey (diamante, filo III) y Corona del Rey (protección II) una sola vez, 100 monedas la primera vez y
  20 por día después, mejor tiempo y cantidad de victorias (cartel «Tus récords»). Armero que equipa con espada, arco,
  flechas, armadura de hierro y manzanas doradas.
- Solo dentro de las Catacumbas los monstruos y sus flechas hacen daño; caídas, fuego, lava y jugadores siguen sin hacer.
- Pruebas: `tests/smoke_catacumbas.sh` (servidor real, comando de prueba `/accatacumbas`) y la revisión de trampas ahora
  recorre las 7 salas con las rejas abiertas.

### Buenos Aires segunda tanda: Corrientes y Planetario (2026-12-12)
- Se arma solo una vez (`ba-corrientes:v2`, ~895 mil bloques) cuando la primera tanda ya está. Rehace la calle Corrientes
  entre la 9 de Julio y Paraná con veredas, cordones, faroles, paradas de colectivo, cruces de Suipacha y Paraná.
- Pizzería Güerrín (horno, mostrador de porciones, barra, salón de arriba); Confitería La Ideal (piso damero, columnas,
  vitral, mostrador de masas, milonga con orquesta y salón privado); Café La Paz; kiosco; librerías nueva y de usados con
  sala de lectura; disquería.
- Teatros con marquesina de letras: Gran Rex y San Martín (hall, boletería, candy, platea, pullman, escenario con telón,
  araña) y Ópera, Astral y Lola Membrives (sala de costado). El San Martín tiene torre de 5 pisos con mirador.
- Planetario Galileo Galilei: patas inclinadas, cúpula con estrellas, Cruz del Sur y Tres Marías, butacas en anillos,
  proyector y escalera de entrada; meteorito; parque de Palermo con lago, puente, botes, Rosedal con pérgola y glorieta.
- 15 personajes en su puesto (mozos, tanguera, libreros, disquero, kiosquero, acomodadores, actor, guía del Planetario)
  que hablan y regalan porción de muzza, fainá, medialunas, alfajores, libros, discos y programas. 8 peatones nuevos.
- Prueba nueva `tests/smoke_ba_corrientes.sh`; la revisión de trampas ahora también exige llegar a 16 lugares clave.

### Texturas Faithful 64x en el servidor (2026-12-12)
- `scripts/textures.sh` baja Faithful 64x (Release 16, juego 1.26.70) de GitHub en un commit fijo, git verifica que sea
  ese commit, arma `faithful64.mcpack` (~46 MB) y lo suma a `resource_stack`. Es una sola capa para todos los mundos.
- `scripts/update-engine.sh` la baja antes de apagar el servidor, la instala con el resto, la tiene en cuenta para decir
  «no hay nada que hacer» y la saca si tiene que volver atrás. Si no se puede bajar, la actualización sigue sin ella.
- `force_resources` queda en `false`: el juego le pregunta a cada jugador si la baja. Créditos y licencia en `CREDITS.md`.

### Centro de Buenos Aires, primera tanda (2026-12-12)
- Se arma solo una vez (`ba-ciudad:v1`, ~444 mil bloques) cuando el resto de Buenos Aires ya está, sin tocar la llegada,
  el arco al HUB, el guía ni los carteles que ya existen. Clases nuevas en `Build/`: `BaKit`, `BaPlaza`, `BaAvenida`,
  `BaColon`, `BuenosAiresCity`.
- Plaza de Mayo con pirámide, fuentes, palmeras, jacarandás y lapachos; Casa Rosada de 3 pisos con patio de las palmeras,
  escalera de honor, balcón, Salón Blanco, despacho, oficinas y helipuerto; Cabildo con recova, torre, campana, calabozo
  y patio con aljibe; Catedral con pórtico, naves, retablo, mausoleo de San Martín y cúpula; Café Tortoni con billar y tango.
- 9 de Julio: carriles, sendas peatonales, semáforos, Metrobus con paradas, bulevar con árboles y 14 edificios con
  locales temáticos, pisos amueblados, escaleras y terraza. Obelisco con puerta y escalera de mano hasta el mirador.
- Teatro Colón: plaza, pórtico, foyer con escalera de honor y galerías, sala en herradura con platea, 4 pisos de palcos,
  foso de orquesta de un bloque, escenario con telón, decorado, araña y cúpula pintada. 18 carteles nuevos.
- El hambre queda apagada fuera de la reserva de supervivencia (en el castillo se morían de hambre).
- Revisión de trampas: también Buenos Aires (0 lugares donde quedar trabado); el modelo ahora sube y baja escaleras de mano
  y trata muros y cercas de cualquier material como no saltables. Prueba nueva: `tests/smoke_ba_city.sh`.

### El Castillo y las Minas (2026-12-12)
- Mundo nuevo `castillo` (plano, se construye solo una vez, ~75 mil bloques): camino con faroles, foso con agua y puente,
  muralla con almenas y adarve, 4 torres redondas con escalera caracol, ventanas y techo cónico con bandera argentina,
  torre de entrada con rastrillo, patio con pozo, establo y herrería, torre del homenaje de 3 pisos + terraza
  (gran salón con trono y chimenea, biblioteca con mesa de encantamientos, cuarto del rey) y aguja central.
- Mundo subterráneo (24 bloques abajo) por una escalera desde el patio: mazmorras con celdas, gran caverna con minerales,
  lago oscuro, río de lava con puente de piedra, geoda de amatista, galerías mineras con vías y un paseo en carrito
  (`mina`), y la bóveda del tesoro (premio único de 60 monedas, cartel «Tesoro»).
- Entrada desde el menú («El Castillo y las Minas») y con `/castillo`. Carteles para volver al HUB y subir al carrito.
- Arreglo: entrar al mundo libre ya no crea otra vez el sistema de paseos ni suma un temporizador extra en cada visita.
- `scripts/update-engine.sh` ahora también arma e instala el plugin desde el repo (copia y vuelta atrás incluidas) y
  comprueba que el plugin prendió sin errores. Prueba nueva: `tests/smoke_castle.sh`.
- 2026-12-12: motor actualizado a Axolotl-PM 5.53.0 (Bedrock 26.70). Los clientes de Noah se actualizaron a 26.70 el 8/12 y el servidor (26.60) los rechazaba. Nuevo `scripts/update-engine.sh`: copia de seguridad, verificación del archivo y vuelta atrás automática si no arranca.
- Plugin `ArgentinaCraft_Core` reescrito sobre Axolotl-PM: hub, 4 provincias y mundo libre generados por script.
- Portales, pasaporte, monedas (virtuales), logros, misiones (incluida la diaria) y tienda cosmética, con SQLite.
- Protección de mundos, menú con formularios, healthcheck, backup y bundle para paneles.
- Pruebas: `tests/unit_test.php`, `tests/quest_test.php`, humos de servidor.
- Pendiente: prueba con un cliente Bedrock real (nada se da por "funciona" hasta entonces).
