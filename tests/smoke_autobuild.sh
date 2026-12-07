#!/usr/bin/env bash
# Prueba de primer arranque: sin tocar ningún comando, el plugin debe construir los 5 mundos solo,
# y al reiniciar NO debe volver a construir. DESTRUCTIVA: borra mundos y base de datos de runtime/.
# Uso: AC_SMOKE_RESET=1 bash tests/smoke_autobuild.sh
set -uo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; RT="$ROOT/runtime"; T="$(mktemp -d)"
[ "${AC_SMOKE_RESET:-0}" = "1" ] || { echo "Seteá AC_SMOKE_RESET=1 (borra mundos y base de datos de runtime/)"; exit 2; }
FAIL=0
start() { pkill -f PocketMine-MP.phar 2>/dev/null; pkill -f "sleep 3000" 2>/dev/null; sleep 1
  rm -f "$T/in"; mkfifo "$T/in"; setsid nohup sleep 3000 > "$T/in" 2>/dev/null &
  setsid nohup bash "$ROOT/scripts/start.sh" < "$T/in" > "$T/log" 2>&1 & sleep "${1:-10}"; }
cmd() { timeout 5 bash -c "echo '$*' > $T/in"; sleep 0.7; }
stop() { timeout 5 bash -c "echo stop > $T/in"; sleep 6; pkill -f "sleep 3000" 2>/dev/null; }
clean() { sed 's/\x1b\[[0-9;]*m//g' "$T/log"; }
count() { clean | grep -c "$1"; }
expect() { cmd "acprobe $1 $2 $3 $4"; local got; got=$(clean | grep "Command output | block=" | tail -1 | sed 's/.*block=//')
  if [ "$got" = "$5" ]; then echo "  OK   $1 $2,$3,$4 = $got"; else echo "  FALLA $1 $2,$3,$4: esperado '$5', obtenido '$got'"; FAIL=1; fi; }

rm -rf "$RT/worlds/hub" "$RT/worlds/buenos_aires" "$RT/worlds/cordoba" "$RT/worlds/mendoza" "$RT/worlds/misiones"
rm -f "$RT"/plugins/ArgentinaCraft_Core/argentinacraft.sqlite*
start 75   # 5 mundos: darles tiempo para generar chunks y construir
for w in hub buenos_aires cordoba mendoza misiones; do
  [ "$(count "Construcción de $w lista")" -ge 1 ] && echo "  OK   $w construido solo" || { echo "  FALLA: $w no se construyó solo"; FAIL=1; }
done
[ "$(count "Construcción automática terminada")" -ge 1 ] && echo "  OK   cola terminada" || { echo "  FALLA: la cola no terminó"; FAIL=1; }
expect hub 0 3 -18 "Sea Lantern"; expect buenos_aires 0 46 96 "Sea Lantern"; expect cordoba -45 24 -45 "Sea Lantern"
expect mendoza -60 40 -45 "Sea Lantern"; expect misiones 0 3 50 "Stained Clay"
stop; start 10
[ "$(count "Primer arranque")" -eq 0 ] && echo "  OK   al reiniciar NO reconstruye" || { echo "  FALLA: reconstruyó al reiniciar"; FAIL=1; }
expect hub 0 3 -18 "Sea Lantern"
stop; rm -rf "$T"
[ $FAIL -eq 0 ] && echo "AUTOBUILD OK" || { echo "AUTOBUILD FALLÓ"; exit 1; }
