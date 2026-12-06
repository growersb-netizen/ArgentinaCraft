#!/usr/bin/env bash
# Backup consistente de mundos, jugadores y config. Rotación 7 días. Idempotente.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
RT="$ROOT/runtime"; OUT="$RT/backups"; mkdir -p "$OUT"
NAME="ac_backup_$(date +%F_%H-%M).tar.gz"
tar -czf "$OUT/$NAME" -C "$RT" worlds players server.properties pocketmine.yml ops.txt plugins/ArgentinaCraft_Core 2>/dev/null || tar -czf "$OUT/$NAME" -C "$RT" worlds players server.properties pocketmine.yml
tar -tzf "$OUT/$NAME" >/dev/null && echo "[backup] OK $OUT/$NAME ($(du -h "$OUT/$NAME" | cut -f1))"
find "$OUT" -name 'ac_backup_*.tar.gz' -mtime +7 -delete
