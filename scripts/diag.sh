#!/usr/bin/env bash
# Diagnóstico de SOLO LECTURA para AC-15 (el cliente Bedrock no logra conectar). No modifica nada.
# Uso: scripts/diag.sh a   -> proceso, config, PHP/WebRTC, transportes, sockets, firewall
#      scripts/diag.sh b   -> logs del servicio en las ventanas del 07/12 (00:12:58Z y 01:58:05Z)
#      scripts/diag.sh c   -> UN intento coordinado: sniffer RakNet 120 s + log (hay que tocar "Jugar" durante ese tiempo)
set -uo pipefail
ROOT="${AC_ROOT:-/opt/argentinacraft}"; [ -d "$ROOT/runtime" ] || ROOT="$(cd "$(dirname "$0")/.." && pwd)"
RT="$ROOT/runtime"; PHP="$RT/bin/php7/bin/php"; SVC=argentinacraft; HERE="$(cd "$(dirname "$0")" && pwd)"
sec(){ echo "== $* =="; }
case "${1:-a}" in
a)
  sec "servicio y proceso"
  echo "estado: $(systemctl is-active $SVC)"; pid="$(systemctl show -p MainPID --value $SVC)"
  systemctl show $SVC -p ActiveEnterTimestamp --value
  [ "${pid:-0}" != 0 ] && ps -o pid=,etime=,args= -p "$pid" | cut -c1-150
  sec "server.properties (puertos y auth)"
  grep -E '^(server-port|server-portv6|xbox-auth|motd|max-players|enable-query)=' "$RT/server.properties" | cut -c1-100
  sec "pocketmine.yml (transporte)"
  grep -n -i -E 'transport|nethernet|raknet|webrtc' "$RT/pocketmine.yml" || echo "sin claves de transporte -> el motor usa su valor por defecto (nethernet,raknet)"
  sec "PHP del motor"
  PHPRC="$RT" "$PHP" -v 2>&1 | head -1
  PHPRC="$RT" "$PHP" --ri webrtc 2>&1 | head -2
  echo "phar sha256: $(sha256sum "$RT/PocketMine-MP.phar" | cut -c1-16)... (esperado: $(grep -o 'ENGINE_PHAR_SHA256="[0-9a-f]\{16\}' "$ROOT/scripts/engine.env" | cut -d'"' -f2)...)"
  sec "transportes que reporta el motor al arrancar"
  journalctl -u $SVC -b --utc --no-pager -o cat | grep -i -E 'nethernet|raknet|webrtc|transport' | cut -c1-140 | sort -u | head -8
  sec "sockets UDP y firewall"
  ss -ulpn | grep -E ':(19132|19133|25565|25566)\b' | awk '{print $1,$4,$NF}' | cut -c1-110
  ufw status | grep -E 'ALLOW|DENY|Status' | cut -c1-70
  ;;
b)
  for w in "2026-12-07 00:10:00|2026-12-07 00:16:00" "2026-12-07 01:55:00|2026-12-07 02:01:00"; do
    s="${w%|*}"; u="${w#*|}"; sec "log $s -> $u UTC"
    out="$(journalctl -u $SVC --utc --since "$s" --until "$u" --no-pager -o short-iso 2>/dev/null | grep -v -E 'Memory Manager|^-- ' | cut -c12-150)"
    [ -n "$out" ] && echo "$out" | tail -12 || echo "(sin líneas del servicio en esa ventana)"
  done
  sec "eventos de jugadores en todo el log actual"
  echo "logins/joins: $(journalctl -u $SVC -b --no-pager -o cat | grep -c -i -E 'logged in|joined|se unió')"
  echo "desconexiones/versión: $(journalctl -u $SVC -b --no-pager -o cat | grep -c -i -E 'disconnect|incompatible|outdated|desconect')"
  journalctl -u $SVC -b --utc --no-pager -o short-iso | grep -i -E 'disconnect|incompatible|outdated|login|desconect|rechaz' | cut -c12-150 | tail -6
  ;;
c)
  P="$(grep -E '^server-port=' "$RT/server.properties" | cut -d= -f2)"; : "${P:=19132}"
  echo "Escuchando 120 s en UDP $P. AHORA tocá 'Jugar' en el celular de Noah (un solo intento)."
  python3 "$HERE/diag_rak.py" "$P" 120
  sec "log del servicio de los últimos 3 minutos"
  journalctl -u $SVC --since "3 min ago" --no-pager -o cat | grep -v 'Memory Manager' | cut -c1-140 | tail -10
  ;;
*) echo "uso: $0 a|b|c"; exit 2;;
esac
