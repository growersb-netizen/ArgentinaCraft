#!/usr/bin/env bash
# Prueba de Mendoza completa en un servidor de verdad. Necesita la provincia base ya construida en runtime/.
# Deja que el servidor la arme sola, revisa bloques clave, carteles, personajes, el Aconcagua
# y la mazmorra de las Minas de Paramillos (mineros, arañas, el Gigante de las Nieves y sus guardias).
# Uso: AC_SMOKE_RESET=1 bash tests/smoke_mendoza.sh
set -uo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; RT="$ROOT/runtime"; T="$(mktemp -d)"
[ "${AC_SMOKE_RESET:-0}" = "1" ] || { echo "Seteá AC_SMOKE_RESET=1 (vuelve a armar Mendoza en runtime/)"; exit 2; }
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
game() { cmd "acmazmorra mendoza $1 $2"; sleep "${3:-0}"; local got; got=$(clean | grep "Command output | mazmorra mendoza" | tail -1 | sed 's/.*mazmorra mendoza //')
  if echo "$got" | grep -q -- "$4"; then echo "  OK   $1 $2: $got"; else echo "  FALLA $1 $2: esperaba '$4', obtuve '$got'"; FAIL=1; fi; }
waitfor() { for _ in $(seq 1 "$2"); do [ "$(count "$1")" -ge 1 ] && return 0; sleep 2; done; return 1; }

DB="$RT/plugins/ArgentinaCraft_Core/argentinacraft.sqlite"
[ -d "$RT/worlds/mendoza" ] || { echo "Falta el mundo mendoza en runtime/"; exit 2; }
"$RT/bin/php7/bin/php" -r '$p=new PDO("sqlite:".$argv[1]); $p->exec("DELETE FROM meta WHERE k = \"mendoza-completa:v1\"");' "$DB" 2>/dev/null
start 10
if waitfor "Mendoza completa: listo" 500; then echo "  OK   Mendoza construida sola"; else echo "  FALLA: no se terminó"; FAIL=1; fi
clean | grep -E "Mendoza completa|ERROR|CRITICAL|Exception|Error:" | grep -v "acmazmorra" | head -20
if clean | grep -q "Mendoza completa: listo, 17/17 carteles"; then echo "  OK   17/17 carteles"; else echo "  FALLA: faltan carteles"; FAIL=1; fi
if waitfor "Mendoza completa: 11 personajes en su puesto" 30; then echo "  OK   11 personajes"; else echo "  FALLA: faltan personajes"; clean | grep "personajes" | tail -3; FAIL=1; fi
expect mendoza -60 45 -45 "Snow Block"                     # la cumbre del Aconcagua
expect mendoza 2 35 -104 "End Rod"                         # la Libertad arriba del monumento
expect mendoza 26 12 -57 "Gold Block"                      # el escudo de los portones del parque
expect mendoza 2 4 -67 "Spruce Planks"                     # el escenario del Teatro Griego
expect mendoza -8 0 -32 "Bricks"                           # el piso de la cava
expect mendoza 55 3 -62 "Prismarine"                       # la fuente de la Plaza Independencia
expect mendoza -48 4 -53 "Dark Oak Fence"                  # reja del Socavón, cerrada
expect mendoza -55 4 -30 "Dark Oak Fence"                  # reja del tesoro, cerrada
sleep 2
game socavon pelear 2 "socavon=fight:5"
game socavon estado 3 "socavon=fight:5"
game socavon ganar 1 "socavon=clear:0"
expect mendoza -48 4 -53 "Air"                             # se abrió
game galeria pelear 1 "galeria=fight:2"
game cristales pelear 1 "cristales=fight:6"
game gigante pelear 2 "gigante=fight:1"
game gigante herir 1 "gigante=fight:5"                     # el Gigante llamó a sus guardias dos veces
game gigante ganar 1 "gigante=clear:0"
expect mendoza -55 4 -30 "Air"                             # el tesoro se abrió
clean | grep -E "ERROR|CRITICAL|Exception|Error:" | head -5 && { echo "  FALLA: hubo errores en el servidor"; FAIL=1; }
stop
start 10
sleep 20
if [ "$(count "Mendoza completa: listo")" -eq 0 ]; then echo "  OK   al reiniciar NO reconstruye"; else echo "  FALLA: reconstruyó al reiniciar"; FAIL=1; fi
expect mendoza -48 4 -53 "Dark Oak Fence"                  # al arrancar, las rejas vuelven a cerrarse
if waitfor "personajes en su puesto" 30; then echo "  OK   personajes de nuevo al reiniciar"; else echo "  FALLA: sin personajes al reiniciar"; FAIL=1; fi
clean | grep -E "ERROR|CRITICAL|Exception|Error:" | head -5 && { echo "  FALLA: errores al reiniciar"; FAIL=1; }
stop
rm -rf "$T"
[ "$FAIL" = 0 ] && echo "MENDOZA OK" || { echo "MENDOZA CON FALLAS"; exit 1; }
