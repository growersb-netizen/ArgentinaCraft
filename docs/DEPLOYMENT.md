# Despliegue de ArgentinaCraft

Estado: **ningún despliegue real verificado todavía.** Lo que sigue describe los dos caminos previstos; los pasos marcados (sin probar) no se ejecutaron en un host real.

## Qué se necesita siempre
- Motor Axolotl-PM (`PocketMine-MP.phar`), versión y SHA-256 fijados en `scripts/engine.env`.
- Plugin `ArgentinaCraft_Core.phar` (`scripts/build-plugin.sh`), que lleva `content/` adentro.
- Puerto **UDP** abierto (19132 por defecto).
- PHP 8.3 con las extensiones del motor (binario oficial de pmmp/PHP-Binaries, Linux x86_64; no hay binario oficial ARM64).

## Camino A: VPS Linux (control total) — recomendado como respaldo
1. Ubuntu x86_64 cerca de Argentina (ej. São Paulo). Costo de referencia ~US$7,50/mes (dato a reconfirmar al contratar).
2. `git clone` del repo y `sudo scripts/provision.sh` (usuario de servicio, PHP con hash verificado, plugin, systemd, ufw, cron de backup). Probar antes con `DRY_RUN=1`: solo la simulación se corrió; **la ejecución real no se probó**.
3. Abrir UDP 19132 en el firewall del panel del proveedor.
4. `scripts/healthcheck.sh`.

Nota: MineHost (plan "Bedrock 6gb") corre Bedrock Dedicated Server oficial; no ejecuta Axolotl-PM, por eso no sirve para este proyecto.

## Camino B: panel Pterodactyl (ej. MineHost)
Solo sirve si el panel permite ejecutar un `.phar` propio (hay que mirar Startup y Files). Si el plan solo corre Bedrock oficial, **no sirve**: nuestro plugin es PHP.
1. `scripts/build-plugin.sh` y `scripts/make-bundle.sh <puerto UDP del panel>`.
2. Seguir `LEEME.txt` dentro del zip (sin probar en host real).

## Verificación obligatoria antes de decir "funciona"
- Arranque limpio sin errores en consola.
- Conexión desde un cliente Bedrock real (el de Noah): entrar, usar un portal, abrir `/menu`, completar un paso de misión.
- Reinicio y comprobación de que el progreso persiste.
