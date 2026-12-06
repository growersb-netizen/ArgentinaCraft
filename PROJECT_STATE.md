# PROJECT_STATE — ArgentinaCraft (2026-12-06)

**Estado real: pre-alfa. NO está en producción y no se probó el arranque del motor.**

## Hecho en esta etapa
- Motor elegido (provisional): Axolotl-PM 5.52.1 → docs/decisions/0001-motor.md
- Repo reestructurado: `content/` (JSON de diseño), `scripts/` (install/start/backup/health/build-plugin), `deployment/systemd/`, `server/` (config real del motor), `legacy/bds-reference/` (BP y config BDS, aislados).
- Plugin empaquetable como PHAR (`scripts/build-plugin.sh`, probado: genera el PHAR con plugin.yml, config.yml y Main.php). Config movida a `resources/`.
- `server.properties`/`pocketmine.yml` con claves reales, `xbox-auth=true`.

## NO hecho (ver REQUIREMENTS_MATRIX.md)
Arranque del motor, mundos, SQLite, anti-farmeo, quests, NPCs, portales, tienda, logros reales, protección, CI de tests, despliegue en servidor.

## Bloqueos
1. Ejecutar el PHAR descargado fue denegado por el clasificador de permisos de la sesión; hace falta autorización explícita.
2. Falta el binario PHP con extensiones del motor (origen y verificación sin resolver).
3. No hay servidor Linux accesible ni credenciales; el despliegue real requiere que Noah provea acceso.
