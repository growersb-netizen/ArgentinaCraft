#!/usr/bin/env bash
# Salud del servidor: (1) el proceso responde por RakNet (ping UDP real, como lo hace el cliente de Minecraft)
# y (2) si hay systemd, el servicio está activo. Sale con 0 si todo está bien, 1 si algo falla.
# Uso: scripts/healthcheck.sh [host] [puerto]     (por defecto 127.0.0.1 19132)
set -uo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; RT="$ROOT/runtime"
HOST="${1:-127.0.0.1}"; PORT="${2:-19132}"
PHP="${PHP_BINARY:-$RT/bin/php7/bin/php}"
[ -x "$PHP" ] || { echo "FALLA: no existe el binario PHP ($PHP). ¿Corriste scripts/install.sh?"; exit 1; }

RC=0
if command -v systemctl >/dev/null 2>&1 && systemctl list-unit-files argentinacraft.service >/dev/null 2>&1 \
   && systemctl list-unit-files argentinacraft.service | grep -q argentinacraft; then
  systemctl is-active --quiet argentinacraft && echo "OK: servicio argentinacraft activo" || { echo "FALLA: servicio argentinacraft caído"; RC=1; }
fi

PHPRC="$RT" "$PHP" -r '
$host = $argv[1]; $port = (int) $argv[2];
$magic = hex2bin("00ffff00fefefefefdfdfdfd12345678");
$ping = "\x01" . pack("J", (int) (microtime(true) * 1000)) . $magic . pack("J", 0);
$s = @stream_socket_client("udp://$host:$port", $e, $m, 2);
if (!$s) { fwrite(STDERR, "FALLA: no se pudo abrir el socket ($m)\n"); exit(1); }
stream_set_timeout($s, 3);
fwrite($s, $ping);
$r = fread($s, 2048);
if ($r === false || $r === "" || $r[0] !== "\x1c") { fwrite(STDERR, "FALLA: sin respuesta RakNet en $host:$port\n"); exit(1); }
$motd = substr($r, 35);
echo "OK: responde en $host:$port (" . preg_replace("/[^\x20-\x7e]/", "", $motd) . ")\n";
' "$HOST" "$PORT" || RC=1
exit $RC
