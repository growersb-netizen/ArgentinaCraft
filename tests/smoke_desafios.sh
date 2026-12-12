#!/usr/bin/env bash
# Prueba de los desafíos del día en un servidor de verdad: carga el módulo y completa un desafío de prueba.
# Uso: bash tests/smoke_desafios.sh
set -uo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; RT="$ROOT/runtime"; T="$(mktemp -d)"
FAIL=0
start() { pkill -f PocketMine-MP.phar 2>/dev/null; pkill -f "sleep 3000" 2>/dev/null; sleep 1
  rm -f "$T/in"; mkfifo "$T/in"; setsid nohup sleep 3000 > "$T/in" 2>/dev/null &
  setsid nohup bash "$ROOT/scripts/start.sh" < "$T/in" > "$T/log" 2>&1 & sleep "${1:-10}"; }
cmd() { timeout 5 bash -c "echo '$*' > $T/in"; sleep 0.7; }
stop() { timeout 5 bash -c "echo stop > $T/in"; sleep 6; pkill -f "sleep 3000" 2>/dev/null; }
clean() { sed 's/\x1b\[[0-9;]*m//g' "$T/log"; }

start 15
if clean | grep -q "Desafíos del día: 10 desafíos posibles"; then echo "  OK   desafíos cargados"; else echo "  FALLA: no cargó los desafíos"; FAIL=1; fi
shop2() { cmd "acdesafios"; local got; got=$(clean | grep "Command output | desafios" | tail -1 | sed "s/.*desafios //"); if [ "$got" = "hoy=3 cumplido=1" ]; then echo "  OK   $got"; else echo "  FALLA: obtuve $got"; FAIL=1; fi; }
shop2
clean | grep -E "ERROR|CRITICAL|Exception|Error:" | head -5 && { echo "  FALLA: hubo errores en el servidor"; FAIL=1; }
stop
rm -rf "$T"
[ "$FAIL" = 0 ] && echo "DESAFIOS OK" || { echo "DESAFIOS CON FALLAS"; exit 1; }
