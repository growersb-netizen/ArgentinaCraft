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
| Mundos (hub + 4 provincias) | se crean y cargan vacíos (flat) | carga verificada | 🟡 sin construcciones |
| Portales / carteles | stub vacío | no | ❌ |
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
