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
"$PHP" tests/dump_build.php "$PHAR" catacumbas "$T/catacumbas.csv" 2>/dev/null
# las 7 salas de las Catacumbas (con las rejas abiertas) y volver al castillo
CAT_TARGETS="mazmorra:-19,40,-30;armeria:-18,26,-60;cripta:-18,26,-76;pasillo:-18,26,-96;aranas:-18,26,-117;antesala:-18,26,-133;rey:-18,26,-150;estrado:-18,28,-172;tesoro:-27,26,-182"
echo "== Catacumbas debajo del castillo"; TARGETS="$CAT_TARGETS" python3 tests/trap_check.py "$T/catacumbas.csv" 63 -52,-192,48,50 0,46
echo "== puerta del castillo en el HUB"; python3 tests/trap_check.py "$T/hubgate.csv" 3 -11,25,11,52 0,24
"$PHP" tests/dump_ba.php "$PHAR" "$T/ba.csv" 2>/dev/null
# lugares a los que se tiene que poder llegar caminando (cúpula, pullman, torre, milonga, etc.)
BA_TARGETS="cupula:248,16,145;rex_pullman:82,9,116;rex_platea:75,4,125;rex_escenario:75,6,139;sanmartin_mirador:141,39,117;ideal_milonga:113,9,98;ideal_salon:117,14,95;guerrin_arriba:47,9,128;opera_pullman:62,9,89;opera_escenario:83,6,89;paseo_sala:195,4,135;libreria_lectura:45,9,96;glorieta:291,4,183;puente:229,5,182;astral_pullman:131,9,89;lola_escenario:198,6,89"
echo "== Buenos Aires (centro, Corrientes y Planetario)"; TARGETS="$BA_TARGETS" python3 tests/trap_check.py "$T/ba.csv" 3 -50,-32,300,197 0,8
rm -rf "$T"
echo "TRAMPAS OK"
