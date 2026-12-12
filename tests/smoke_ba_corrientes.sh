#!/usr/bin/env bash
# Prueba de la segunda tanda de Buenos Aires (Corrientes completa y el Planetario).
# Necesita un mundo buenos_aires ya construido en runtime/. Guarda una copia, deja que el
# servidor arme Corrientes y el Planetario solos, revisa bloques clave y que al reiniciar no lo vuelva a armar.
# Uso: AC_SMOKE_RESET=1 bash tests/smoke_ba_city.sh
set -uo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; RT="$ROOT/runtime"; T="$(mktemp -d)"
[ "${AC_SMOKE_RESET:-0}" = "1" ] || { echo "Seteá AC_SMOKE_RESET=1 (vuelve a armar Corrientes y el Planetario en runtime/)"; exit 2; }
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

DB="$RT/plugins/ArgentinaCraft_Core/argentinacraft.sqlite"
[ -d "$RT/worlds/buenos_aires" ] || { echo "Falta el mundo buenos_aires en runtime/"; exit 2; }
"$RT/bin/php7/bin/php" -r '$p=new PDO("sqlite:".$argv[1]); $p->exec("DELETE FROM meta WHERE k = \"ba-corrientes:v2\"");' "$DB" 2>/dev/null
start 10
if waitfor "Corrientes y Planetario: listo" 400; then echo "  OK   Corrientes y Planetario construidos solos"; else echo "  FALLA: no se terminó"; FAIL=1; fi
clean | grep -E "Corrientes y Planetario|Personal de Corrientes|ERROR|CRITICAL|Exception" | grep -v "acprobe" | head -20
if clean | grep -q "Corrientes y Planetario: listo, 21/21 carteles"; then echo "  OK   21/21 carteles"; else echo "  FALLA: faltan carteles"; FAIL=1; fi
if waitfor "Personal de Corrientes y el Planetario" 30; then echo "  OK   personal en su puesto"; else echo "  FALLA: no apareció el personal"; FAIL=1; fi
expect buenos_aires 53 4 140 "Campfire"                    # horno de Güerrín
expect buenos_aires 75 5 139 "Spruce Planks"               # escenario del Gran Rex
expect buenos_aires 114 8 97 "Gold Block"                  # marco del vitral de La Ideal
expect buenos_aires 250 16 145 "Polished Blackstone Wall"  # proyector del Planetario
expect buenos_aires 236 4 145 "Polished Andesite Stairs"   # escalera del Planetario
expect buenos_aires 58 4 108 "Air"                         # cartel viejo de la calle, sacado
stop
start 10
sleep 20
if [ "$(count "Corrientes y Planetario: listo")" -eq 0 ]; then echo "  OK   al reiniciar NO reconstruye"; else echo "  FALLA: reconstruyó al reiniciar"; FAIL=1; fi
stop
rm -rf "$T"
[ "$FAIL" = 0 ] && echo "CORRIENTES OK" || { echo "CORRIENTES CON FALLAS"; exit 1; }
