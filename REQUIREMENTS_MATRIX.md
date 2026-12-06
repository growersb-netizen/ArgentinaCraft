# Matriz de requerimientos (estado real al 2026-12-06)

| Funcionalidad | Implementación | Pruebas | Estado |
|---|---|---|---|
| Motor arranca | scripts/install+start | arranque real en Linux x86_64 (2026-12-06): `¡Listo (1.0s)!`, apagado limpio | ✅ verificado |
| Servidor responde por red | RakNet UDP 19132 | ping RakNet local devuelve MOTD, MC 1.26.60, protocolo 2225 | ✅ verificado (sin cliente real) |
| Conexión de cliente real (Android/iOS/Windows) | — | requiere dispositivo de Noah | ⏳ pendiente |
| Autenticación Xbox | server.properties | ninguna | 🟡 configurado |
| Plugin como PHAR | scripts/build-plugin.sh | PHAR generado y `Cargando ArgentinaCraft_Core v1.0.0` en el motor | ✅ carga (funcionalidad aún sin probar con jugador) |
| Persistencia SQLite | no | no | ❌ |
| Anti-farmeo monedas | no (bug vigente en Main.php) | no | ❌ |
| Cooldowns / autosave | no | no | ❌ |
| HUB construido (plaza, bandera, cartel, 4 portales, 4 quioscos) | Build/HubBlueprint + layout.json | tests/smoke_build.sh (18 checks, incluye reinicio) | ✅ construido; ❌ sin NPCs ni teletransporte por pad |
| Buenos Aires (Plaza de Mayo, Casa Rosada, Av. 9 de Julio, Obelisco, Caminito, La Bombonera) | Build/BuenosAiresBlueprint | tests/smoke_build.sh | ✅ construido; ❌ sin NPCs/misiones |
| Córdoba, Misiones, Mendoza | no | no | ❌ vacíos |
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
