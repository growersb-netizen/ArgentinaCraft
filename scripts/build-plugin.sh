#!/usr/bin/env bash
# Empaqueta el plugin como PHAR (sin DevTools). Requiere php con phar.readonly=0.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
SRC="$ROOT/plugins/ArgentinaCraft_Core"; OUT="$ROOT/releases"; mkdir -p "$OUT"
PHP="${PHP_BINARY:-}"
[ -n "$PHP" ] || { [ -x "$ROOT/runtime/bin/php7/bin/php" ] && PHP="$ROOT/runtime/bin/php7/bin/php" || PHP="$(command -v php || true)"; }
[ -n "$PHP" ] || { echo "Falta PHP: corré scripts/install.sh o definí PHP_BINARY" >&2; exit 1; }
VER="$(grep -m1 '^version:' "$SRC/plugin.yml" | awk '{print $2}')"
"$PHP" -dphar.readonly=0 -r '
$p = new Phar($argv[2]); $p->startBuffering();
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($argv[1], FilesystemIterator::SKIP_DOTS)) as $f) {
  $p->addFile($f->getPathname(), substr($f->getPathname(), strlen($argv[1]) + 1));
}
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($argv[3], FilesystemIterator::SKIP_DOTS)) as $f) {
  $p->addFile($f->getPathname(), "resources/content/" . substr($f->getPathname(), strlen($argv[3]) + 1));
}
$p->stopBuffering();' "$SRC" "$OUT/ArgentinaCraft_Core-$VER.phar" "$ROOT/content"
echo "[build] $OUT/ArgentinaCraft_Core-$VER.phar"
