#!/usr/bin/env bash
# Prueba de Misiones completa en un servidor de verdad. Necesita la provincia base ya construida en runtime/.
# Deja que el servidor la arme sola, revisa bloques clave, carteles, personajes, las Cataratas
# y la mazmorra de las Cuevas del Pombero (ahogados, arañas, el Pombero y sus guardias).
# Uso: AC_SMOKE_RESET=1 bash tests/smoke_misiones.sh
set -uo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; RT="$ROOT/runtime"; T="$(mktemp -d)"
[ "${AC_SMOKE_RESET:-0}" = "1" ] || { echo "Seteá AC_SMOKE_RESET=1 (vuelve a armar Misiones en runtime/)"; exit 2; }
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
game() { cmd "acmazmorra misiones $1 $2"; sleep "${3:-0}"; local got; got=$(clean | grep "Command output | mazmorra misiones" | tail -1 | sed 's/.*mazmorra misiones //')
  if echo "$got" | grep -q -- "$4"; then echo "  OK   $1 $2: $got"; else echo "  FALLA $1 $2: esperaba '$4', obtuve '$got'"; FAIL=1; fi; }
waitfor() { for _ in $(seq 1 "$2"); do [ "$(count "$1")" -ge 1 ] && return 0; sleep 2; done; return 1; }

DB="$RT/plugins/ArgentinaCraft_Core/argentinacraft.sqlite"
[ -d "$RT/worlds/misiones" ] || { echo "Falta el mundo misiones en runtime/"; exit 2; }
"$RT/bin/php7/bin/php" -r '$p=new PDO("sqlite:".$argv[1]); $p->exec("DELETE FROM meta WHERE k = \"misiones-completa:v1\"");' "$DB" 2>/dev/null
start 10
if waitfor "Misiones completa: listo" 500; then echo "  OK   Misiones construida sola"; else echo "  FALLA: no se terminó"; FAIL=1; fi
clean | grep -E "Misiones completa|ERROR|CRITICAL|Exception|Error:" | grep -v "acmazmorra" | head -20
if clean | grep -q "Misiones completa: listo, 16/16 carteles"; then echo "  OK   16/16 carteles"; else echo "  FALLA: faltan carteles"; FAIL=1; fi
if waitfor "Misiones completa: 10 personajes en su puesto" 30; then echo "  OK   10 personajes"; else echo "  FALLA: faltan personajes"; clean | grep "personajes" | tail -3; FAIL=1; fi
expect misiones 0 17 130 "Stained Glass"                   # el arcoíris sobre el pozo
expect misiones 3 19 152 "Jungle Planks"                   # el balcón de la Garganta del Diablo
expect misiones -43 10 -23 "Chiseled Red Sandstone"        # la fachada de la iglesia de San Ignacio
expect misiones 44 12 87 "End Rod"                         # la punta del Hito Tres Fronteras
expect misiones 12 4 4 "Barrel"                            # el mostrador del chipá
expect misiones -26 4 143 "Jungle Fence"                   # reja del río, cerrada
expect misiones 19 4 164 "Jungle Fence"                    # reja del tesoro, cerrada
sleep 2
game rio pelear 2 "rio=fight:5"
game rio estado 3 "rio=fight:5"
game rio ganar 1 "rio=clear:0"
expect misiones -26 4 143 "Air"                            # se abrió
game lianas pelear 1 "lianas=fight:2"
game tarantulas pelear 1 "tarantulas=fight:6"
game pombero pelear 2 "pombero=fight:1"
game pombero herir 1 "pombero=fight:5"                     # el Pombero llamó a sus guardias dos veces
game pombero ganar 1 "pombero=clear:0"
expect misiones 19 4 164 "Air"                             # el tesoro se abrió
clean | grep -E "ERROR|CRITICAL|Exception|Error:" | head -5 && { echo "  FALLA: hubo errores en el servidor"; FAIL=1; }
stop
start 10
sleep 20
if [ "$(count "Misiones completa: listo")" -eq 0 ]; then echo "  OK   al reiniciar NO reconstruye"; else echo "  FALLA: reconstruyó al reiniciar"; FAIL=1; fi
expect misiones -26 4 143 "Jungle Fence"                   # al arrancar, las rejas vuelven a cerrarse
if waitfor "personajes en su puesto" 30; then echo "  OK   personajes de nuevo al reiniciar"; else echo "  FALLA: sin personajes al reiniciar"; FAIL=1; fi
clean | grep -E "ERROR|CRITICAL|Exception|Error:" | head -5 && { echo "  FALLA: errores al reiniciar"; FAIL=1; }
stop
rm -rf "$T"
[ "$FAIL" = 0 ] && echo "MISIONES OK" || { echo "MISIONES CON FALLAS"; exit 1; }
