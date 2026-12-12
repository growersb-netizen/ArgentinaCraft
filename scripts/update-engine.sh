#!/usr/bin/env bash
# Actualiza el motor del servidor a la versión fijada en scripts/engine.env y el plugin ArgentinaCraft_Core
# (construido desde este repo), sin tocar mundos ni jugadores. Hace copia de seguridad antes, verifica el
# motor descargado y, si el servidor no arranca bien, vuelve todo como estaba solo. Correr como root en el VPS:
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
OWNER="$(stat -c %U "$PHAR")"; GROUP="$(stat -c %G "$PHAR")"
PLUGIN_DIRS="plugins/ArgentinaCraft_Core content"   # código del plugin y contenido que se copian del repo al servidor

ENGINE_OK=0; [ "$(sha256sum "$PHAR" | cut -d' ' -f1)" = "$ENGINE_PHAR_SHA256" ] && ENGINE_OK=1
PLUGIN_OK=1
if [ "$DEST" != "$SRC" ]; then
  for d in $PLUGIN_DIRS; do diff -rq "$SRC/$d" "$DEST/$d" >/dev/null 2>&1 || PLUGIN_OK=0; done
fi
ls "$RT"/plugins/ArgentinaCraft_Core*.phar >/dev/null 2>&1 || PLUGIN_OK=0
TEX_OK=0; bash "$SRC/scripts/textures.sh" al_dia "$RT" && TEX_OK=1
if [ "$ENGINE_OK" = 1 ] && [ "$PLUGIN_OK" = 1 ] && [ "$TEX_OK" = 1 ] && systemctl is-active --quiet "$SVC"; then
  say "El servidor ya tiene la versión $ENGINE_VERSION, los mundos al día y está prendido. No hay nada que hacer."; exit 0
fi

say "1/4 Bajando la versión nueva ($ENGINE_NAME $ENGINE_VERSION) y armando los mundos nuevos"
if [ "$ENGINE_OK" = 1 ]; then
  cp -p "$PHAR" /tmp/ac-motor.phar
else
  curl -fsSL -o /tmp/ac-motor.phar "$ENGINE_PHAR_URL"
fi
got="$(sha256sum /tmp/ac-motor.phar | cut -d' ' -f1)"
[ "$got" = "$ENGINE_PHAR_SHA256" ] || { rm -f /tmp/ac-motor.phar; echo "El archivo bajado no es el esperado ($got). No cambié nada." >&2; exit 1; }
# El plugin se arma en una carpeta aparte con el PHP del servidor; si falla, no se tocó nada.
BUILD="$(mktemp -d)"; mkdir -p "$BUILD/scripts"
cp -a "$SRC/scripts/build-plugin.sh" "$BUILD/scripts/"; for d in $PLUGIN_DIRS; do mkdir -p "$BUILD/$(dirname "$d")"; cp -a "$SRC/$d" "$BUILD/$d"; done
PHP_BINARY="$RT/bin/php7/bin/php" bash "$BUILD/scripts/build-plugin.sh" >/dev/null 2>"$BUILD/error.txt" \
  || { cat "$BUILD/error.txt" >&2; rm -rf "$BUILD" /tmp/ac-motor.phar; echo "No pude armar los mundos nuevos. No cambié nada." >&2; exit 1; }
NEWPLUGIN="$(ls -t "$BUILD"/releases/ArgentinaCraft_Core*.phar | head -1)"
# Texturas Faithful 64x: si no se pueden bajar, se sigue igual sin ellas (no frenan la actualización).
TEX_NEW=0
if [ "$TEX_OK" = 0 ]; then
  echo "Bajando las texturas Faithful 64x (unos 46 MB)..."
  if bash "$SRC/scripts/textures.sh" preparar "$BUILD/tex"; then TEX_NEW=1; else echo "No pude bajar las texturas; sigo sin ellas." >&2; fi
fi

say "2/4 Apagando el servidor y guardando copia de los mundos"
systemctl stop "$SVC" 2>/dev/null || true
STAMP="$(date +%F_%H-%M)"
tar -czf "$SAFE/mundos_antes_de_actualizar_$STAMP.tar.gz" -C "$RT" worlds players \
  $(cd "$RT" && ls -d server.properties pocketmine.yml ops.txt plugins/ArgentinaCraft_Core 2>/dev/null)
tar -tzf "$SAFE/mundos_antes_de_actualizar_$STAMP.tar.gz" >/dev/null
cp -p "$PHAR" "$SAFE/motor_anterior_$STAMP.phar"
OLDPLUG="$SAFE/plugin_anterior_$STAMP"; mkdir -p "$OLDPLUG/runtime"
cp -p "$RT"/plugins/ArgentinaCraft_Core*.phar "$OLDPLUG/runtime/" 2>/dev/null || true
if [ "$DEST" != "$SRC" ]; then
  for d in $PLUGIN_DIRS; do [ -d "$DEST/$d" ] && mkdir -p "$OLDPLUG/$(dirname "$d")" && cp -a "$DEST/$d" "$OLDPLUG/$d"; done
fi
[ -f "$RT/resource_packs/resource_packs.yml" ] && cp -p "$RT/resource_packs/resource_packs.yml" "$OLDPLUG/resource_packs.yml"
[ -f "$DEST/scripts/engine.env" ] && cp -p "$DEST/scripts/engine.env" "$SAFE/engine_anterior_$STAMP.env"
echo "Copia guardada en $SAFE ($(du -sh "$SAFE" | cut -f1) en total)"

say "3/4 Poniendo la versión nueva"
install -o "$OWNER" -g "$GROUP" -m 0644 /tmp/ac-motor.phar "$PHAR"; rm -f /tmp/ac-motor.phar
rm -f "$RT"/plugins/ArgentinaCraft_Core*.phar
install -o "$OWNER" -g "$GROUP" -m 0644 "$NEWPLUGIN" "$RT/plugins/$(basename "$NEWPLUGIN")"
if [ "$DEST" != "$SRC" ]; then
  cp -f "$SRC/scripts/engine.env" "$DEST/scripts/engine.env" && chown "$OWNER" "$DEST/scripts/engine.env"
  for d in $PLUGIN_DIRS; do rm -rf "$DEST/$d"; mkdir -p "$DEST/$(dirname "$d")"; cp -a "$SRC/$d" "$DEST/$d"; chown -R "$OWNER:$GROUP" "$DEST/$d"; done
fi
if [ "$TEX_NEW" = 1 ]; then bash "$SRC/scripts/textures.sh" instalar "$BUILD/tex" "$RT" "$OWNER" "$GROUP" || { TEX_NEW=0; echo "No pude poner las texturas; sigo sin ellas." >&2; }; fi
rm -rf "$BUILD"

arrancar_y_probar(){ # espera hasta 150 s a que el servidor diga que abrió la red y siga vivo
  local since; since="$(date '+%F %T')"; systemctl start "$SVC"
  for _ in $(seq 1 50); do
    sleep 3
    systemctl is-active --quiet "$SVC" || return 1
    if journalctl -u "$SVC" --since "$since" --no-pager -o cat | grep -qiE "Interfaz de red|network interface"; then
      sleep 10; systemctl is-active --quiet "$SVC" || return 1
      local log; log="$(journalctl -u "$SVC" --since "$since" --no-pager -o cat)"
      # Los mundos de ArgenCraft viven en el plugin: tiene que haber prendido y no haberse apagado por un error.
      echo "$log" | grep -qiE "(Activando|Enabling) ArgentinaCraft_Core" || return 1
      echo "$log" | grep -qiE "(Desactivando|Disabling) ArgentinaCraft_Core" && return 1
      return 0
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
  echo " El Castillo y las Minas se arma solo en un minuto: en el menú,"
  echo " 'El Castillo y las Minas'."
  if bash "$SRC/scripts/textures.sh" al_dia "$RT"; then
  echo " Texturas Faithful 64x puestas: la primera vez que Noah entre"
  echo " el juego le pregunta si las baja (unos 46 MB). Que diga que si."
  fi
  echo "=========================================================="
else
  echo; echo "El servidor no arrancó bien con la versión nueva. Vuelvo todo como estaba..."
  systemctl stop "$SVC" 2>/dev/null || true
  install -o "$OWNER" -m 0644 "$SAFE/motor_anterior_$STAMP.phar" "$PHAR"
  rm -f "$RT"/plugins/ArgentinaCraft_Core*.phar
  cp -p "$OLDPLUG"/runtime/ArgentinaCraft_Core*.phar "$RT/plugins/" 2>/dev/null || true
  if [ "$DEST" != "$SRC" ]; then
    for d in $PLUGIN_DIRS; do [ -d "$OLDPLUG/$d" ] && rm -rf "$DEST/$d" && cp -a "$OLDPLUG/$d" "$DEST/$d"; done
  fi
  if [ -f "$OLDPLUG/resource_packs.yml" ]; then cp -p "$OLDPLUG/resource_packs.yml" "$RT/resource_packs/resource_packs.yml"; fi
  if [ "$TEX_NEW" = 1 ]; then rm -f "$RT/resource_packs/faithful64.mcpack" "$RT/resource_packs/faithful64.mcpack.version"; fi
  [ -f "$SAFE/engine_anterior_$STAMP.env" ] && [ "$DEST" != "$SRC" ] && cp -f "$SAFE/engine_anterior_$STAMP.env" "$DEST/scripts/engine.env"
  systemctl start "$SVC" || true
  echo "=========================================================="
  echo " NO SE PUDO. Quedó todo como antes (mundos intactos)."
  echo " Sacale una foto a esta pantalla y mandásela a Claude."
  echo "=========================================================="
  journalctl -u "$SVC" -n 25 --no-pager -o cat | cut -c1-150
  exit 1
fi
