#!/usr/bin/env bash
# Prueba de la tienda en un servidor de verdad: carga las secciones, arma cada artículo (con sus encantamientos)
# y hace aparecer cada mascota en el castillo para ver que el servidor las mueve sin errores.
# Uso: bash tests/smoke_tienda.sh
set -uo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; RT="$ROOT/runtime"; T="$(mktemp -d)"
FAIL=0
start() { pkill -f PocketMine-MP.phar 2>/dev/null; pkill -f "sleep 3000" 2>/dev/null; sleep 1
  rm -f "$T/in"; mkfifo "$T/in"; setsid nohup sleep 3000 > "$T/in" 2>/dev/null &
  setsid nohup bash "$ROOT/scripts/start.sh" < "$T/in" > "$T/log" 2>&1 & sleep "${1:-10}"; }
cmd() { timeout 5 bash -c "echo '$*' > $T/in"; sleep 0.7; }
stop() { timeout 5 bash -c "echo stop > $T/in"; sleep 6; pkill -f "sleep 3000" 2>/dev/null; }
clean() { sed 's/\x1b\[[0-9;]*m//g' "$T/log"; }
shop() { cmd "actienda $1"; sleep "${2:-0}"; local got; got=$(clean | grep "Command output | tienda" | tail -1 | sed 's/.*tienda //')
  if [ "$got" = "$3" ]; then echo "  OK   $1: $got"; else echo "  FALLA $1: esperaba '$3', obtuve '$got'"; FAIL=1; fi; }

start 15
if clean | grep -q "Tienda: 17 artículos en 4 secciones"; then echo "  OK   17 artículos en 4 secciones"; else echo "  FALLA: no cargó la tienda"; clean | grep "Tienda" ; FAIL=1; fi
shop armar 0 "articulos=17 malos="
shop mascotas 6 "mascotas=6"
shop vivas 0 "vivas=6"
clean | grep -E "ERROR|CRITICAL|Exception|Error:" | head -5 && { echo "  FALLA: hubo errores en el servidor"; FAIL=1; }
stop
rm -rf "$T"
[ "$FAIL" = 0 ] && echo "TIENDA OK" || { echo "TIENDA CON FALLAS"; exit 1; }
