# Runbook de operación

| Tarea | Comando |
|---|---|
| Estado del servidor | `scripts/healthcheck.sh` |
| Backup | `scripts/backup.sh` (rota a 7 días) |
| Reconstruir un mundo | consola: `acbuild <hub\|buenos_aires\|cordoba\|mendoza\|misiones>` (rehace el mundo) |
| Ser admin | consola: `op NombreXbox` |
| Pruebas sin servidor | `php tests/unit_test.php` y `php tests/quest_test.php` |

## Si algo falla
- **No conecta:** revisar que el puerto UDP esté abierto y que coincida con `server.properties`; correr el healthcheck.
- **Mundo roto o vacío:** restaurar el último backup; si no hay, `acbuild <mundo>`.
- **Jugador sin progreso:** los datos viven en `plugins/ArgentinaCraft_Core/argentinacraft.sqlite` (incluido en el backup).
- Nunca commitear `runtime/` ni backups.
