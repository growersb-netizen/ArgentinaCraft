# Changelog

## Sin publicar (pre-V1.0)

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
