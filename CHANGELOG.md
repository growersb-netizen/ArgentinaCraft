# Changelog

## Sin publicar (pre-V1.0)
- 2026-12-12: motor actualizado a Axolotl-PM 5.53.0 (Bedrock 26.70). Los clientes de Noah se actualizaron a 26.70 el 8/12 y el servidor (26.60) los rechazaba. Nuevo `scripts/update-engine.sh`: copia de seguridad, verificación del archivo y vuelta atrás automática si no arranca.
- Plugin `ArgentinaCraft_Core` reescrito sobre Axolotl-PM: hub, 4 provincias y mundo libre generados por script.
- Portales, pasaporte, monedas (virtuales), logros, misiones (incluida la diaria) y tienda cosmética, con SQLite.
- Protección de mundos, menú con formularios, healthcheck, backup y bundle para paneles.
- Pruebas: `tests/unit_test.php`, `tests/quest_test.php`, humos de servidor.
- Pendiente: prueba con un cliente Bedrock real (nada se da por "funciona" hasta entonces).
