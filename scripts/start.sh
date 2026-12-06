#!/usr/bin/env bash
# Arranca el motor desde runtime/ (donde viven plugins/, worlds/, players/).
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
RT="$ROOT/runtime"
PHP="${PHP_BINARY:-$RT/bin/php7/bin/php}"
[ -x "$PHP" ] || { echo "[ERROR] PHP del motor no encontrado: $PHP (ver docs/DEPLOYMENT.md)" >&2; exit 1; }
[ -f "$RT/PocketMine-MP.phar" ] || { echo "[ERROR] Falta PocketMine-MP.phar. Corré scripts/install.sh" >&2; exit 1; }
export PHPRC="$RT"
cd "$RT"
exec "$PHP" -dmemory_limit=1024M -ddate.timezone=America/Argentina/Buenos_Aires PocketMine-MP.phar --no-wizard
