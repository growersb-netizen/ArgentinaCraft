#!/usr/bin/env bash
# Prueba del Castillo y las Minas: borra solo el mundo "castillo", lo deja construirse solo
# y revisa bloques clave del castillo y del mundo subterráneo. Usa el plugin ya copiado a runtime/plugins.
# Uso: AC_SMOKE_RESET=1 bash tests/smoke_castle.sh
set -uo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; RT="$ROOT/runtime"; T="$(mktemp -d)"
[ "${AC_SMOKE_RESET:-0}" = "1" ] || { echo "Seteá AC_SMOKE_RESET=1 (borra el mundo castillo de runtime/)"; exit 2; }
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
waitfor() { for _ in $(seq 1 "$2"); do [ "$(count "$1")" -ge 1 ] && return 0; sleep 2; done; return 1; }

rm -rf "$RT/worlds/castillo"
DB="$RT/plugins/ArgentinaCraft_Core/argentinacraft.sqlite"
[ -f "$DB" ] && "$RT/bin/php7/bin/php" -r '$p=new PDO("sqlite:".$argv[1]); $p->exec("DELETE FROM meta WHERE k IN (\"castillo:v1\",\"castillo:v2\",\"castillo:hub-gate:v1\")");' "$DB" 2>/dev/null
start 10
if waitfor "El Castillo y las Minas: listo" 120; then echo "  OK   castillo construido solo"; else echo "  FALLA: el castillo no se terminó"; FAIL=1; fi
clean | grep -E "El Castillo|ERROR|CRITICAL|Exception" | grep -v "acprobe" | head -20
G=63; L=39
expect castillo 0 $G 46 "Grass Path"            # camino de llegada
expect castillo 0 $((G+1)) 33 "Air"             # puente libre para caminar
expect castillo 0 $((G-1)) 34 "Water"           # foso
expect castillo -23 $((G+21)) -23 "Polished Deepslate" # techo de torre
expect castillo 0 $((G+1)) 23 "Air"             # pasaje de la puerta
expect castillo 0 $((G+1)) -10 "Carpet"         # alfombra roja del gran salón
expect castillo 0 $((L+1)) -30 "Air"            # pasillo de las mazmorras a la caverna
expect castillo 0 72 -11 "Enchanting Table"     # biblioteca, piso 2
expect castillo -20 $((L+1)) -84 "Gold Block"   # bóveda del tesoro
expect castillo 30 $L -30 "Lava"                # río de lava
expect castillo 30 $((L+1)) -40 "Air"           # puente sobre la lava
expect castillo 43 $((L+3)) -40 "Air"           # interior de la geoda
expect castillo -20 $((L+1)) -46 "Rail"         # vía del carrito
expect castillo 7 $((G+1)) 13 "Iron Bars"     # reja del aljibe (nadie se cae)
expect castillo 7 $G 13 "Water"            # agua del aljibe a la vista
if waitfor "Puerta del castillo en el HUB: lista" 60; then echo "  OK   puerta del castillo en el HUB"; else echo "  FALLA: no se armó la puerta del HUB"; FAIL=1; fi
expect hub 0 3 45 "Glowstone"                 # centro del portal al castillo
expect hub 0 4 45 "Air"                 # pasadizo libre
expect hub 0 6 42 "Air"                 # arco de entrada
expect hub 0 10 41 "Gold Block"          # adorno arriba del arco
cmd "acprobe castillo 0 46"; clean | grep "Command output | top" | tail -1
stop; start 12
[ "$(count "El Castillo y las Minas: empezando")" -eq 0 ] && [ "$(count "Puerta del castillo en el HUB: lista")" -eq 0 ] && echo "  OK   al reiniciar NO reconstruye" || { echo "  FALLA: reconstruyó al reiniciar"; FAIL=1; }
stop; rm -rf "$T"
[ $FAIL -eq 0 ] && echo "CASTILLO OK" || { echo "CASTILLO FALLÓ"; exit 1; }
