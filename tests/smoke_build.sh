#!/usr/bin/env bash
# Prueba de humo: arranca el servidor real, construye HUB y Buenos Aires, verifica bloques clave
# y comprueba que sobreviven a un reinicio. DESTRUCTIVA para runtime/worlds/{hub,buenos_aires} (se regeneran).
# Uso: AC_SMOKE_RESET=1 bash tests/smoke_build.sh
set -uo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; RT="$ROOT/runtime"; T="$(mktemp -d)"
[ "${AC_SMOKE_RESET:-0}" = "1" ] || { echo "Seteá AC_SMOKE_RESET=1 (borra runtime/worlds/hub y buenos_aires)"; exit 2; }
FAIL=0
start() { pkill -f PocketMine-MP.phar 2>/dev/null; pkill -f "sleep 3000" 2>/dev/null; sleep 1
  rm -f "$T/in"; mkfifo "$T/in"; setsid nohup sleep 3000 > "$T/in" 2>/dev/null &
  setsid nohup bash "$ROOT/scripts/start.sh" < "$T/in" > "$T/log" 2>&1 & sleep 10; }
cmd() { timeout 5 bash -c "echo '$*' > $T/in"; sleep "${2:-0.7}"; }
stop() { timeout 5 bash -c "echo stop > $T/in"; sleep 6; pkill -f "sleep 3000" 2>/dev/null; }
clean() { sed 's/\x1b\[[0-9;]*m//g' "$T/log"; }
# expect <mundo> <x> <y> <z> <nombre de bloque>
expect() { cmd "acprobe $1 $2 $3 $4"; local got; got=$(clean | grep "Command output | block=" | tail -1 | sed 's/.*block=//')
  if [ "$got" = "$5" ]; then echo "  OK   $1 $2,$3,$4 = $got"; else echo "  FALLA $1 $2,$3,$4: esperado '$5', obtenido '$got'"; FAIL=1; fi; }
# solid <mundo> <x> <y> <z>: el bloque NO es aire
solid() { cmd "acprobe $1 $2 $3 $4"; local got; got=$(clean | grep "Command output | block=" | tail -1 | sed 's/.*block=//')
  if [ -n "$got" ] && [ "$got" != "Air" ]; then echo "  OK   $1 $2,$3,$4 sólido ($got)"; else echo "  FALLA $1 $2,$3,$4: debía ser sólido, obtenido '$got'"; FAIL=1; fi; }
# standable <mundo> <x> <z>: se puede aparecer ahí (suelo sólido en y=3, aire en y=4 y y=5)
standable() { solid "$1" "$2" 3 "$3"; expect "$1" "$2" 4 "$3" Air; expect "$1" "$2" 5 "$3" Air; }
checks() {
  expect hub 0 4 0 "Iron Bars";        expect hub 0 3 -18 "Sea Lantern"; expect hub 0 4 -18 "Air"
  expect hub -14 3 -14 "Wool";         expect hub 30 3 0 "Grass"
  expect buenos_aires 0 46 96 "Sea Lantern"; expect buenos_aires 0 4 -18 "Air"
  expect buenos_aires 108 5 55 "Concrete";   expect buenos_aires -70 3 30 "Stone Bricks"
  expect buenos_aires 60 7 -30 "Gold Block"   # estatua secreta del mate
  # puntos de llegada: spawns y landmarks (visit de layout.json)
  standable hub 0 10; standable buenos_aires 0 8; standable buenos_aires 0 8; standable buenos_aires 0 -14
  standable buenos_aires 0 90; standable buenos_aires -70 40; standable buenos_aires 85 55
  # Córdoba, Mendoza, Misiones
  expect cordoba -45 24 -45 "Sea Lantern"; solid cordoba 60 3 60; expect cordoba 0 -20 4 Air
  expect mendoza -60 40 -45 "Sea Lantern"; solid mendoza 40 4 0; expect mendoza 44 4 0 Air
  solid misiones 4 10 107; solid misiones 0 3 50
  for w in cordoba mendoza misiones; do standable $w 0 8; done
  standable cordoba -20 -45; standable cordoba 60 36; standable cordoba 0 -20
  standable mendoza 68 0; standable mendoza -18 -45; standable mendoza -3 -18
  standable misiones 0 88
}
rm -rf "$RT/worlds/hub" "$RT/worlds/buenos_aires" "$RT/worlds/cordoba" "$RT/worlds/mendoza" "$RT/worlds/misiones"
start
cmd "acbuild hub" 15; cmd "acbuild buenos_aires" 30; cmd "acbuild cordoba" 30; cmd "acbuild mendoza" 30; cmd "acbuild misiones" 30
clean | grep -q "Construcción de hub lista" || { echo "  FALLA: hub no se construyó"; FAIL=1; }
clean | grep -q "Construcción de buenos_aires lista" || { echo "  FALLA: buenos_aires no se construyó"; FAIL=1; }
for w in cordoba mendoza misiones; do clean | grep -q "Construcción de $w lista" || { echo "  FALLA: $w no se construyó"; FAIL=1; }; done
clean | grep -q "ArgentinaCraft Core listo" || { echo "  FALLA: el plugin no arrancó"; FAIL=1; }
clean | grep -q "errores de contenido: 0" || { echo "  FALLA: el contenido tiene errores de validación o no cargó"; FAIL=1; }
clean | grep -q "Tienda: 4 artículos" && echo "  OK   tienda cargada" || { echo "  FALLA: tienda no cargó"; FAIL=1; }
cmd "acprobe libre 0 3 0"; [ "$(clean | grep -c 'Command output | block=')" -gt 0 ] && echo "  OK   mundo libre existe" || { echo "  FALLA: mundo libre no existe"; FAIL=1; }
clean | grep -q "Misiones: " && echo "  OK   misiones cargadas: $(clean | grep 'Misiones: ' | tail -1 | sed 's/.*Misiones: //')"
[ -s "$RT/plugins/ArgentinaCraft_Core/argentinacraft.sqlite" ] && echo "  OK   base SQLite creada" || { echo "  FALLA: no se creó la base SQLite"; FAIL=1; }
echo "Tras construir:"; checks
stop; start
echo "Tras reiniciar (persistencia):"; checks
stop; rm -rf "$T"
[ $FAIL -eq 0 ] && echo "SMOKE OK" || { echo "SMOKE FALLÓ"; exit 1; }
