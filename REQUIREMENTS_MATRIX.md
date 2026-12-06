# Matriz de requerimientos (estado real al 2026-12-06)

| Funcionalidad | Implementación | Pruebas | Estado |
|---|---|---|---|
| Motor arranca | scripts/install+start | ninguna | ❌ sin probar |
| Autenticación Xbox | server.properties | ninguna | 🟡 configurado |
| Plugin como PHAR | scripts/build-plugin.sh | PHAR generado | 🟡 sin cargar en motor |
| Persistencia SQLite | no | no | ❌ |
| Anti-farmeo monedas | no (bug vigente en Main.php) | no | ❌ |
| Cooldowns / autosave | no | no | ❌ |
| Mundos (hub + 4 provincias) | no | no | ❌ |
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
