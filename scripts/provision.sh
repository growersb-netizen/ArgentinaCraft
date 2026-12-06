#!/usr/bin/env bash
# Provisiona un VPS Ubuntu/Debian x86_64 (como root). Idempotente. DRY_RUN=1 solo muestra lo que haría.
# Uso: sudo [DRY_RUN=1] [SSH_PORT=22] scripts/provision.sh
# Requisito: el repo ya clonado (en cualquier ruta); se copia a /opt/argentinacraft.
set -euo pipefail
SRC="$(cd "$(dirname "$0")/.." && pwd)"; DEST=/opt/argentinacraft; SSH_PORT="${SSH_PORT:-22}"
source "$SRC/scripts/engine.env"
run(){ if [ "${DRY_RUN:-0}" = 1 ]; then echo "[dry-run] $*"; else eval "$*"; fi; }
[ "$(uname -m)" = x86_64 ] || { echo "Solo x86_64 (no hay PHP oficial ARM64)." >&2; exit 1; }
[ "${DRY_RUN:-0}" = 1 ] || [ "$(id -u)" = 0 ] || { echo "Correr como root" >&2; exit 1; }
run "apt-get update -qq && apt-get install -y -qq curl ca-certificates ufw git tar python3 rsync zip"
id argentinacraft >/dev/null 2>&1 || run "useradd --system --home $DEST --shell /usr/sbin/nologin argentinacraft"
run "mkdir -p $DEST && rsync -a --exclude runtime --exclude .git '$SRC/' '$DEST/' 2>/dev/null || cp -a --no-clobber '$SRC/.' '$DEST/'"
run "mkdir -p $DEST/runtime/bin"
if [ ! -x "$DEST/runtime/bin/php7/bin/php" ]; then
  run "curl -fsSL -o /tmp/php.tgz '$PHP_BIN_URL'"
  run "[ \"\$(sha256sum /tmp/php.tgz | cut -d' ' -f1)\" = '$PHP_BIN_SHA256' ] || { echo 'Hash de PHP distinto: aborto' >&2; exit 1; }"
  run "tar -xzf /tmp/php.tgz -C $DEST/runtime/bin && rm -f /tmp/php.tgz"
fi
run "chown -R argentinacraft:argentinacraft $DEST"
run "su -s /bin/bash argentinacraft -c '$DEST/scripts/build-plugin.sh && $DEST/scripts/install.sh'"
run "install -m 0644 $DEST/deployment/systemd/argentinacraft.service /etc/systemd/system/argentinacraft.service"
run "systemctl daemon-reload && systemctl enable --now argentinacraft"
run "ufw allow ${SSH_PORT}/tcp && ufw allow 19132/udp && ufw --force enable"
run "echo '17 4 * * * argentinacraft $DEST/scripts/backup.sh >> $DEST/runtime/logs/backup.log 2>&1' > /etc/cron.d/argentinacraft-backup"
echo "[provision] Listo. Verificá: $DEST/scripts/healthcheck.sh  (y abrí UDP 19132 en el panel del proveedor)"
