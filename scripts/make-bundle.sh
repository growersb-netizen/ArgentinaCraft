#!/usr/bin/env bash
# Arma un .zip para subir a un panel de hosting tipo Pterodactyl (sin acceso root):
# plugin ArgentinaCraft + configuración. El motor (PocketMine-MP.phar de Axolotl-PM) se descarga aparte.
# Uso: scripts/make-bundle.sh [puerto]     (el puerto UDP que asigna el panel; por defecto 19132)
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; PORT="${1:-19132}"
source "$ROOT/scripts/engine.env"
PLUGIN="$(ls -t "$ROOT"/releases/ArgentinaCraft_Core*.phar 2>/dev/null | head -1 || true)"
[ -n "$PLUGIN" ] || { echo "Falta el plugin: corré scripts/build-plugin.sh primero"; exit 1; }
OUT="$ROOT/releases/argentinacraft-panel-bundle.zip"; T="$(mktemp -d)"
mkdir -p "$T/plugins"
cp "$PLUGIN" "$T/plugins/ArgentinaCraft_Core.phar"
sed -e "s/^server-port=.*/server-port=$PORT/" -e "s/^server-portv6=.*/server-portv6=$((PORT+1))/" "$ROOT/server/server.properties" > "$T/server.properties"
cp "$ROOT/server/pocketmine.yml" "$T/pocketmine.yml"
cat > "$T/LEEME.txt" <<TXT
ArgentinaCraft - paquete para panel de hosting (motor ${ENGINE_VERSION})
1) Detené el servidor en el panel.
2) En Archivos: subí PocketMine-MP.phar del motor Axolotl-PM (reemplaza al que hay):
   ${ENGINE_PHAR_URL}
   SHA-256 esperado: ${ENGINE_PHAR_SHA256}
3) Subí este zip y descomprimilo en la raíz del servidor (queda plugins/ArgentinaCraft_Core.phar,
   server.properties y pocketmine.yml; el puerto UDP configurado es ${PORT}).
4) Iniciá el servidor. En el primer arranque construye solo los 5 mundos (1-2 minutos).
5) Para ser admin: en la consola del panel escribí  op TuNombreDeXbox
TXT
rm -f "$OUT"; (cd "$T" && python3 -m zipfile -c "$OUT" LEEME.txt plugins server.properties pocketmine.yml)
rm -rf "$T"; echo "[bundle] $OUT ($(du -h "$OUT" | cut -f1)) puerto=$PORT"
python3 -m zipfile -l "$OUT"
