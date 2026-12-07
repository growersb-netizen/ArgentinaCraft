#!/usr/bin/env bash
# Idempotente: prepara runtime/ sin borrar mundos ni jugadores existentes.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
RT="$ROOT/runtime"
# shellcheck source=engine.env
source "$ROOT/scripts/engine.env"

mkdir -p "$RT"/{worlds,plugins,players,logs,backups,resource_packs}

# 1) Motor: descarga solo si falta o el hash no coincide; aborta si el hash no coincide.
PHAR="$RT/PocketMine-MP.phar"
if [ ! -f "$PHAR" ] || [ "$(sha256sum "$PHAR" | cut -d' ' -f1)" != "$ENGINE_PHAR_SHA256" ]; then
  echo "[install] Descargando $ENGINE_NAME $ENGINE_VERSION ..."
  curl -fsSL -o "$PHAR.tmp" "$ENGINE_PHAR_URL"
  got="$(sha256sum "$PHAR.tmp" | cut -d' ' -f1)"
  if [ "$got" != "$ENGINE_PHAR_SHA256" ]; then
    rm -f "$PHAR.tmp"; echo "[install] ERROR: hash distinto ($got). No se instala." >&2; exit 1
  fi
  mv "$PHAR.tmp" "$PHAR"
fi

# 2) Config: copia SOLO si no existe (nunca pisa cambios del operador).
for f in server.properties pocketmine.yml ops.txt php.ini; do
  [ -f "$RT/$f" ] || cp "$ROOT/server/$f" "$RT/$f"
done

# 3) Plugin: se publica como PHAR (ver scripts/build-plugin.sh); sin DevTools en producción.
if ls "$ROOT"/releases/ArgentinaCraft_Core*.phar >/dev/null 2>&1; then
  cp -f "$(ls -t "$ROOT"/releases/ArgentinaCraft_Core*.phar | head -1)" "$RT/plugins/"
else
  echo "[install] AVISO: no hay releases/ArgentinaCraft_Core*.phar. Corré scripts/build-plugin.sh." >&2
fi

# 4) PHP: debe ser el binario con extensiones del motor (pmmpthread, leveldb, chunkutils2...).
if [ ! -x "${PHP_BINARY:-$RT/bin/php7/bin/php}" ]; then
  echo "[install] AVISO: falta el binario PHP del motor. Ver docs/DEPLOYMENT.md (no sirve el PHP de apt)." >&2
fi
echo "[install] OK. Siguiente: scripts/start.sh"
