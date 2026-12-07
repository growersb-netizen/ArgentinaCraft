#!/usr/bin/env python3
"""Sniffer RakNet de solo lectura (AF_PACKET, requiere root). Muestra en qué etapa del handshake se corta una conexión.
Uso: diag_rak.py <puerto> [segundos]"""
import socket, struct, sys, time
port = int(sys.argv[1]); secs = float(sys.argv[2]) if len(sys.argv) > 2 else 120
STAGES = {0x01: "ping sin conexión (lista de servidores)", 0x02: "ping sin conexión", 0x1c: "pong (respuesta a la lista)",
          0x05: "OpenConnectionRequest1 (el cliente empieza a conectar)", 0x06: "OpenConnectionReply1 (servidor responde)",
          0x07: "OpenConnectionRequest2", 0x08: "OpenConnectionReply2 (canal abierto)",
          0x19: "IncompatibleProtocol (servidor rechaza la versión RakNet)"}
def stage(b):
    if b in STAGES: return STAGES[b]
    if 0x80 <= b <= 0x8f: return "datos del juego (sesión conectada)"
    if b == 0xc0: return "ACK"
    if b == 0xa0: return "NACK"
    return "otro (0x%02x)" % b
s = socket.socket(socket.AF_PACKET, socket.SOCK_RAW, socket.ntohs(3))
s.settimeout(1.0); t0 = time.time(); seen = []; best = {}
order = [0x01, 0x02, 0x1c, 0x05, 0x06, 0x07, 0x08]
while time.time() - t0 < secs:
    try: d = s.recvfrom(65535)[0]
    except socket.timeout: continue
    if len(d) < 14 + 20 + 8 or d[12:14] != b"\x08\x00": continue
    ip = d[14:]; ihl = (ip[0] & 15) * 4
    if ip[9] != 17: continue
    sp, dp = struct.unpack("!HH", ip[ihl:ihl + 4]); pay = ip[ihl + 8:]
    if not pay or port not in (sp, dp): continue
    src = socket.inet_ntoa(ip[12:16]); dst = socket.inet_ntoa(ip[16:20])
    dire = "ENTRA " if dp == port else "SALE  "
    cli = src if dp == port else dst
    key = (cli, pay[0], dire)
    if key in seen: continue
    seen.append(key)
    print("%6.1fs %s cli=%s  %s (%d bytes)" % (time.time() - t0, dire, cli, stage(pay[0]), len(pay)), flush=True)
    if dp == port: best.setdefault(cli, []).append(pay[0])
print("\n== resumen ==")
if not best: print("NO llegó ningún paquete UDP de ningún cliente al puerto %d." % port)
for cli, ids in best.items():
    conn = [i for i in ids if i in (0x05, 0x07) or 0x80 <= i <= 0x8f]
    print("cliente %s: %s" % (cli, "llegó a conexión real" if conn else "solo ping de lista, nunca intentó conectar"))
