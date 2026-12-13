#!/usr/bin/env bash
# Prueba de Córdoba completa en un servidor de verdad. Necesita la provincia base ya construida en runtime/.
# Deja que el servidor la arme sola, revisa bloques clave, carteles, personajes, el Reloj Cucú
# y la mazmorra de las Grutas de Ongamira (monstruos, empalizadas, el Guardián y sus pumas).
# Uso: AC_SMOKE_RESET=1 bash tests/smoke_cordoba.sh
set -uo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; RT="$ROOT/runtime"; T="$(mktemp -d)"
[ "${AC_SMOKE_RESET:-0}" = "1" ] || { echo "Seteá AC_SMOKE_RESET=1 (vuelve a armar Córdoba en runtime/)"; exit 2; }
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
game() { cmd "acmazmorra cordoba $1 $2"; sleep "${3:-0}"; local got; got=$(clean | grep "Command output | mazmorra cordoba" | tail -1 | sed 's/.*mazmorra cordoba //')
  if echo "$got" | grep -q -- "$4"; then echo "  OK   $1 $2: $got"; else echo "  FALLA $1 $2: esperaba '$4', obtuve '$got'"; FAIL=1; fi; }
waitfor() { for _ in $(seq 1 "$2"); do [ "$(count "$1")" -ge 1 ] && return 0; sleep 2; done; return 1; }

DB="$RT/plugins/ArgentinaCraft_Core/argentinacraft.sqlite"
[ -d "$RT/worlds/cordoba" ] || { echo "Falta el mundo cordoba en runtime/"; exit 2; }
"$RT/bin/php7/bin/php" -r '$p=new PDO("sqlite:".$argv[1]); $p->exec("DELETE FROM meta WHERE k = \"cordoba-completa:v1\"");' "$DB" 2>/dev/null
start 10
if waitfor "Córdoba completa: listo" 400; then echo "  OK   Córdoba construida sola"; else echo "  FALLA: no se terminó"; FAIL=1; fi
clean | grep -E "Córdoba completa|ERROR|CRITICAL|Exception|Error:" | grep -v "acmazmorra" | head -20
if clean | grep -q "Córdoba completa: listo, 21/21 carteles"; then echo "  OK   21/21 carteles"; else echo "  FALLA: faltan carteles"; FAIL=1; fi
if waitfor "Córdoba completa: 10 personajes en su puesto" 30; then echo "  OK   10 personajes"; else echo "  FALLA: faltan personajes"; clean | grep "personajes" | tail -3; FAIL=1; fi
expect cordoba -45 22 -45 "Stone Bricks"                 # cumbre del cerro
expect cordoba -45 24 -45 "Air"                           # la luz del cono viejo ya no está
expect cordoba 23 3 -70 "Smooth Stone"                    # la plaza San Martín
expect cordoba -6 4 -71 "Water Cauldron"                  # el aljibe del Cabildo
expect cordoba 47 3 -80 "Water"                           # el arroyo de La Cañada
expect cordoba 60 9 85 "Polished Andesite"                # el paseo del dique
cmd "acmazmorra cordoba reloj 3 0"                          # las 3 en punto: minutero arriba, horario al norte
got=$(clean | grep "Command output | reloj" | tail -1 | sed 's/.*reloj //')
if [ "$got" = "centro=Gold Block arriba=Polished Blackstone norte=Polished Blackstone Wall" ]; then echo "  OK   Reloj Cucú marca las 3"; else echo "  FALLA reloj: $got"; FAIL=1; fi
expect cordoba -61 4 47 "Dark Oak Fence"                  # empalizada de la Grieta, cerrada
expect cordoba -39 4 80 "Dark Oak Fence"                  # empalizada del tesoro, cerrada
sleep 2
game grieta pelear 2 "grieta=fight:5"
game grieta estado 3 "grieta=fight:5"
game grieta ganar 1 "grieta=clear:0"
expect cordoba -61 4 47 "Air"                             # se abrió
game pumas pelear 1 "pumas=fight:5"
game arroyo pelear 1 "arroyo=fight:2"
game guardian pelear 2 "guardian=fight:1"
game guardian herir 1 "guardian=fight:5"                  # el Guardián llamó a los pumas dos veces
game guardian ganar 1 "guardian=clear:0"
expect cordoba -39 4 80 "Air"                             # el tesoro se abrió
clean | grep -E "ERROR|CRITICAL|Exception|Error:" | head -5 && { echo "  FALLA: hubo errores en el servidor"; FAIL=1; }
stop
start 10
sleep 20
if [ "$(count "Córdoba completa: listo")" -eq 0 ]; then echo "  OK   al reiniciar NO reconstruye"; else echo "  FALLA: reconstruyó al reiniciar"; FAIL=1; fi
expect cordoba -61 4 47 "Dark Oak Fence"                  # al arrancar, las empalizadas vuelven a cerrarse
if waitfor "personajes en su puesto" 30; then echo "  OK   personajes de nuevo al reiniciar"; else echo "  FALLA: sin personajes al reiniciar"; FAIL=1; fi
clean | grep -E "ERROR|CRITICAL|Exception|Error:" | head -5 && { echo "  FALLA: errores al reiniciar"; FAIL=1; }
stop
rm -rf "$T"
[ "$FAIL" = 0 ] && echo "CORDOBA OK" || { echo "CORDOBA CON FALLAS"; exit 1; }
