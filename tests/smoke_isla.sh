#!/usr/bin/env bash
# Prueba de la Isla de los Desafíos en un servidor de verdad: se arma sola, revisa las construcciones,
# los carteles, Rulo y el Entrenador, el portal del HUB, el piso de colores, la cárcel y el Coliseo.
# Uso: AC_SMOKE_RESET=1 bash tests/smoke_isla.sh
set -uo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; RT="$ROOT/runtime"; T="$(mktemp -d)"
[ "${AC_SMOKE_RESET:-0}" = "1" ] || { echo "Seteá AC_SMOKE_RESET=1 (vuelve a armar la isla en runtime/)"; exit 2; }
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
game() { cmd "acmazmorra isla $1 $2"; sleep "${3:-0}"; local got; got=$(clean | grep "Command output | mazmorra isla" | tail -1 | sed 's/.*mazmorra isla //')
  if echo "$got" | grep -q -- "$4"; then echo "  OK   $1 $2: $got"; else echo "  FALLA $1 $2: esperaba '$4', obtuve '$got'"; FAIL=1; fi; }
isla() { cmd "acisla $1"; sleep "${2:-0}"; local got; got=$(clean | grep "Command output | isla" | tail -1 | sed 's/.*| isla //')
  if echo "$got" | grep -q -- "$3"; then echo "  OK   acisla $1: $got"; else echo "  FALLA acisla $1: esperaba '$3', obtuve '$got'"; FAIL=1; fi; }
waitfor() { for _ in $(seq 1 "$2"); do [ "$(count "$1")" -ge 1 ] && return 0; sleep 2; done; return 1; }

DB="$RT/plugins/ArgentinaCraft_Core/argentinacraft.sqlite"
"$RT/bin/php7/bin/php" -r '$p=new PDO("sqlite:".$argv[1]); $p->exec("DELETE FROM meta WHERE k IN (\"isla:v1\", \"isla:hub-gate:v1\")");' "$DB" 2>/dev/null
start 10
if waitfor "La Isla de los Desafíos: lista" 300; then echo "  OK   isla construida sola"; else echo "  FALLA: la isla no se terminó"; FAIL=1; fi
clean | grep -E "Isla de los Desafíos|isla en el HUB|ERROR|CRITICAL|Exception|Error:" | grep -v "acmazmorra\|acisla" | head -20
if clean | grep -q "La Isla de los Desafíos: lista, 26/26 carteles"; then echo "  OK   26/26 carteles"; else echo "  FALLA: faltan carteles"; FAIL=1; fi
if waitfor "La Isla de los Desafíos: 2 personajes en su puesto" 30; then echo "  OK   Rulo y el Entrenador"; else echo "  FALLA: faltan personajes"; FAIL=1; fi
if waitfor "Portal de la isla en el HUB: listo" 60; then echo "  OK   portal en el HUB"; else echo "  FALLA: sin portal en el HUB"; FAIL=1; fi
expect hub 33 3 33 "Glowstone"                     # el centro del portal dorado
expect hub 33 12 33 "Beacon"                       # el faro arriba del portal
expect isla 0 64 0 "Quartz Pillar"                 # el pedestal del trofeo de la plaza
expect isla 0 70 0 "Diamond Block"                 # la copa
expect isla 41 64 -1 "Concrete"                    # el primer escalón de la Torre Arcoíris
expect isla 44 104 -4 "Gold Block"                 # el escalón de llegada a la cima
expect isla 48 105 0 "Beacon"                      # el faro de la cima
expect isla -49 64 -50 "Cracked Stone Bricks"      # la pared rajada de la celda
expect isla -30 64 -32 "Iron Bars"                 # la reja del patio
expect isla 38 65 46 "Iron Bars"                   # la reja de la Ronda 1, cerrada
expect isla 72 65 46 "Iron Bars"                   # la reja de la Sala de los Campeones, cerrada
sleep 2
isla "piso todo" 1 "huecos=0 "
isla "piso RED" 1 "huecos=[1-9]"
isla "piso todo" 1 "huecos=0 "
isla abrir 0 "abierto"
expect isla -49 64 -50 "Air"                       # la pared se abrió
expect isla -30 65 -32 "Air"                       # la reja se abrió
sleep 5
expect isla -49 64 -50 "Cracked Stone Bricks"      # y se vuelven a cerrar solas
expect isla -30 65 -32 "Iron Bars"
isla estado 0 "colores=idle"
game ronda1 pelear 2 "ronda1=fight:5"
game ronda1 ganar 1 "ronda1=clear:0"
expect isla 38 65 46 "Air"                         # se abrió la reja
game ronda2 pelear 2 "ronda2=fight:5"
game ronda2 ganar 1 "ronda2=clear:0"
game final pelear 2 "final=fight:1"
game final herir 1 "final=fight:"
game final ganar 1 "final=clear:0"
expect isla 72 65 46 "Air"                         # la Sala de los Campeones se abrió
clean | grep -E "ERROR|CRITICAL|Exception|Error:" | head -5 && { echo "  FALLA: hubo errores en el servidor"; FAIL=1; }
stop
start 10
sleep 20
if [ "$(count "La Isla de los Desafíos: lista")" -eq 0 ]; then echo "  OK   al reiniciar NO reconstruye"; else echo "  FALLA: reconstruyó al reiniciar"; FAIL=1; fi
expect isla 38 65 46 "Iron Bars"                   # al arrancar, las rejas vuelven a cerrarse
if waitfor "La Isla de los Desafíos: 2 personajes" 30; then echo "  OK   personajes de nuevo al reiniciar"; else echo "  FALLA: sin personajes al reiniciar"; FAIL=1; fi
clean | grep -E "ERROR|CRITICAL|Exception|Error:" | head -5 && { echo "  FALLA: errores al reiniciar"; FAIL=1; }
stop
rm -rf "$T"
[ "$FAIL" = 0 ] && echo "ISLA OK" || { echo "ISLA CON FALLAS"; exit 1; }
