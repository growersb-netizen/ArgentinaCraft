#!/usr/bin/env bash
# Prueba de las Catacumbas en un servidor de verdad. Necesita el castillo ya construido en runtime/.
# Deja que el servidor las arme solas, revisa bloques clave, el armero, que los monstruos aparezcan,
# que las rejas se abran al ganar cada sala, que el Rey llame a sus guardias y que al reiniciar no se vuelva a armar.
# Uso: AC_SMOKE_RESET=1 bash tests/smoke_catacumbas.sh
set -uo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; RT="$ROOT/runtime"; T="$(mktemp -d)"
[ "${AC_SMOKE_RESET:-0}" = "1" ] || { echo "Seteá AC_SMOKE_RESET=1 (vuelve a armar las Catacumbas en runtime/)"; exit 2; }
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
game() { cmd "accatacumbas $1 $2"; sleep "${3:-0}"; local got; got=$(clean | grep "Command output | catacumbas" | tail -1 | sed 's/.*catacumbas //')
  if echo "$got" | grep -q -- "$4"; then echo "  OK   $1 $2: $got"; else echo "  FALLA $1 $2: esperaba '$4', obtuve '$got'"; FAIL=1; fi; }
waitfor() { for _ in $(seq 1 "$2"); do [ "$(count "$1")" -ge 1 ] && return 0; sleep 2; done; return 1; }

DB="$RT/plugins/ArgentinaCraft_Core/argentinacraft.sqlite"
[ -d "$RT/worlds/castillo" ] || { echo "Falta el mundo castillo en runtime/"; exit 2; }
"$RT/bin/php7/bin/php" -r '$p=new PDO("sqlite:".$argv[1]); $p->exec("DELETE FROM meta WHERE k = \"catacumbas:v1\"");' "$DB" 2>/dev/null
start 10
if waitfor "Catacumbas: listo" 300; then echo "  OK   Catacumbas construidas solas"; else echo "  FALLA: no se terminó"; FAIL=1; fi
clean | grep -E "Catacumbas|ERROR|CRITICAL|Exception|Error:" | grep -v "accatacumbas" | head -20
if clean | grep -q "Catacumbas: listo, 8/8 carteles"; then echo "  OK   8/8 carteles"; else echo "  FALLA: faltan carteles"; FAIL=1; fi
if waitfor "el armero está en su puesto" 30; then echo "  OK   armero en su puesto"; else echo "  FALLA: no apareció el armero"; FAIL=1; fi
expect castillo -18 40 -40 "Air"                         # pared de la mazmorra abierta hacia la escalera
expect castillo -18 38 -41 "Deepslate Brick Stairs"      # primer escalón
expect castillo -18 26 -66 "Air"                          # entrada a la cripta, abierta
expect castillo -18 26 -86 "Iron Bars"                    # reja de salida de la cripta, cerrada
expect castillo -28 26 -176 "Iron Bars"                   # reja del tesoro, cerrada
sleep 2
game cripta pelear 2 "cripta=fight:5"
game cripta estado 3 "cripta=fight:5"                     # siguen vivos después de varios ticks
game cripta ganar 1 "cripta=clear:0"
expect castillo -18 26 -86 "Air"                          # la reja se abrió
game pasillo pelear 1 "pasillo=fight:2"
game aranas pelear 1 "aranas=fight:6"
game rey pelear 2 "rey=fight:1"
game rey herir 1 "rey=fight:5"                            # el Rey llamó a sus guardias dos veces (2/3 y 1/3)
game rey ganar 1 "rey=clear:0"
expect castillo -28 26 -176 "Air"                         # el tesoro se abrió
clean | grep -E "ERROR|CRITICAL|Exception|Error:" | head -5 && { echo "  FALLA: hubo errores en el servidor"; FAIL=1; }
stop
start 10
sleep 20
if [ "$(count "Catacumbas: listo")" -eq 0 ]; then echo "  OK   al reiniciar NO reconstruye"; else echo "  FALLA: reconstruyó al reiniciar"; FAIL=1; fi
expect castillo -18 26 -86 "Iron Bars"                    # al arrancar, las rejas vuelven a cerrarse
if waitfor "el armero está en su puesto" 30; then echo "  OK   armero de nuevo al reiniciar"; else echo "  FALLA: sin armero al reiniciar"; FAIL=1; fi
clean | grep -E "ERROR|CRITICAL|Exception|Error:" | head -5 && { echo "  FALLA: errores al reiniciar"; FAIL=1; }
stop
rm -rf "$T"
[ "$FAIL" = 0 ] && echo "CATACUMBAS OK" || { echo "CATACUMBAS CON FALLAS"; exit 1; }
