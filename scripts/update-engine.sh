#!/usr/bin/env bash
# Actualiza el motor del servidor a la versión fijada en scripts/engine.env, sin tocar mundos ni jugadores.
# Hace copia de seguridad antes, verifica el archivo descargado y, si el servidor no arranca bien,
# vuelve todo como estaba solo. Correr como root en el VPS:
#   bash scripts/update-engine.sh
set -euo pipefail
SRC="$(cd "$(dirname "$0")/.." && pwd)"
# shellcheck source=engine.env
source "$SRC/scripts/engine.env"
SVC="${SVC:-argentinacraft}"
# Dónde corre el servidor: /opt/argentinacraft (provision.sh) o el propio repo.
if [ -z "${DEST:-}" ]; then
  if [ -f /opt/argentinacraft/runtime/PocketMine-MP.phar ]; then DEST=/opt/argentinacraft; else DEST="$SRC"; fi
fi
RT="$DEST/runtime"; PHAR="$RT/PocketMine-MP.phar"
SAFE=/root/argentinacraft-copias; mkdir -p "$SAFE"
say(){ echo; echo ">>> $*"; }
[ "$(id -u)" = 0 ] || { echo "Hay que correrlo como root." >&2; exit 1; }
[ -f "$PHAR" ] || { echo "No encuentro el servidor en $DEST (falta runtime/PocketMine-MP.phar)." >&2; exit 1; }
OWNER="$(stat -c %U "$PHAR")"

if [ "$(sha256sum "$PHAR" | cut -d' ' -f1)" = "$ENGINE_PHAR_SHA256" ] && systemctl is-active --quiet "$SVC"; then
  say "El servidor ya tiene la versión $ENGINE_VERSION y está prendido. No hay nada que hacer."; exit 0
fi

say "1/4 Bajando la versión nueva ($ENGINE_NAME $ENGINE_VERSION) y comprobando que esté sana"
curl -fsSL -o /tmp/ac-motor.phar "$ENGINE_PHAR_URL"
got="$(sha256sum /tmp/ac-motor.phar | cut -d' ' -f1)"
[ "$got" = "$ENGINE_PHAR_SHA256" ] || { rm -f /tmp/ac-motor.phar; echo "El archivo bajado no es el esperado ($got). No cambié nada." >&2; exit 1; }

say "2/4 Apagando el servidor y guardando copia de los mundos"
systemctl stop "$SVC" 2>/dev/null || true
STAMP="$(date +%F_%H-%M)"
tar -czf "$SAFE/mundos_antes_de_actualizar_$STAMP.tar.gz" -C "$RT" worlds players \
  $(cd "$RT" && ls -d server.properties pocketmine.yml ops.txt plugins/ArgentinaCraft_Core 2>/dev/null)
tar -tzf "$SAFE/mundos_antes_de_actualizar_$STAMP.tar.gz" >/dev/null
cp -p "$PHAR" "$SAFE/motor_anterior_$STAMP.phar"
[ -f "$DEST/scripts/engine.env" ] && cp -p "$DEST/scripts/engine.env" "$SAFE/engine_anterior_$STAMP.env"
echo "Copia guardada en $SAFE ($(du -sh "$SAFE" | cut -f1) en total)"

say "3/4 Poniendo la versión nueva"
install -o "$OWNER" -g "$(stat -c %G "$PHAR")" -m 0644 /tmp/ac-motor.phar "$PHAR"; rm -f /tmp/ac-motor.phar
[ "$DEST" != "$SRC" ] && cp -f "$SRC/scripts/engine.env" "$DEST/scripts/engine.env" && chown "$OWNER" "$DEST/scripts/engine.env"

arrancar_y_probar(){ # espera hasta 150 s a que el servidor diga que abrió la red y siga vivo
  local since; since="$(date '+%F %T')"; systemctl start "$SVC"
  for _ in $(seq 1 50); do
    sleep 3
    systemctl is-active --quiet "$SVC" || return 1
    if journalctl -u "$SVC" --since "$since" --no-pager -o cat | grep -qiE "Interfaz de red|network interface"; then
      sleep 10; systemctl is-active --quiet "$SVC" && return 0 || return 1
    fi
  done
  return 1
}

say "4/4 Prendiendo el servidor y comprobando que arranque"
if arrancar_y_probar; then
  ver="$(journalctl -u "$SVC" -n 400 --no-pager -o cat | grep -iE "versión de servidor|server version" | grep -oE "v[0-9]+\.[0-9]+(\.[0-9]+)?" | tail -1 || true)"
  echo; echo "=========================================================="
  echo " LISTO. El servidor está prendido con la versión del juego ${ver:-nueva}."
  echo " Noah ya puede entrar desde el celular y la PC."
  echo "=========================================================="
else
  echo; echo "El servidor no arrancó bien con la versión nueva. Vuelvo todo como estaba..."
  systemctl stop "$SVC" 2>/dev/null || true
  install -o "$OWNER" -m 0644 "$SAFE/motor_anterior_$STAMP.phar" "$PHAR"
  [ -f "$SAFE/engine_anterior_$STAMP.env" ] && [ "$DEST" != "$SRC" ] && cp -f "$SAFE/engine_anterior_$STAMP.env" "$DEST/scripts/engine.env"
  systemctl start "$SVC" || true
  echo "=========================================================="
  echo " NO SE PUDO. Quedó todo como antes (mundos intactos)."
  echo " Sacale una foto a esta pantalla y mandásela a Claude."
  echo "=========================================================="
  journalctl -u "$SVC" -n 25 --no-pager -o cat | cut -c1-150
  exit 1
fi
