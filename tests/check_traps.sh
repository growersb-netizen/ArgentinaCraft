#!/usr/bin/env bash
# Revisa que nadie pueda quedar trabado (pozos, fosos, lagos, escaleras) en las construcciones.
set -euo pipefail
cd "$(dirname "$0")/.."
PHP=${PHP:-runtime/bin/php7/bin/php}
PHAR=${PHAR:-runtime/PocketMine-MP.phar}
T=$(mktemp -d)
"$PHP" tests/dump_build.php "$PHAR" castle "$T/castle.csv" 2>/dev/null
"$PHP" tests/dump_build.php "$PHAR" hubgate "$T/hubgate.csv" 2>/dev/null
echo "== castillo"; python3 tests/trap_check.py "$T/castle.csv"
echo "== puerta del castillo en el HUB"; python3 tests/trap_check.py "$T/hubgate.csv" 3 -11,25,11,52 0,24
"$PHP" tests/dump_ba.php "$PHAR" "$T/ba.csv" 2>/dev/null
echo "== centro de Buenos Aires"; python3 tests/trap_check.py "$T/ba.csv" 3 -50,-32,97,197 0,8
rm -rf "$T"
echo "TRAMPAS OK"
