#!/usr/bin/env bash
# Texturas Faithful 64x (Faithful Resource Pack, https://faithfulpack.net, licencia https://faithfulpack.net/license).
# Se baja de GitHub en una versión fija (commit) y git comprueba que sea exactamente esa. Uso:
#   bash scripts/textures.sh preparar <carpeta_tmp>        -> deja <carpeta_tmp>/faithful64.mcpack (no toca el servidor)
#   bash scripts/textures.sh instalar <carpeta_tmp> <runtime> <dueño> <grupo>
#   bash scripts/textures.sh al_dia <runtime>              -> sale 0 si ya está puesta esta versión
set -euo pipefail
PACK_REPO="https://github.com/Faithful-Resource-Pack/Faithful-Bedrock-64x"
PACK_COMMIT="52d741d39aa8533d09139d0c7a4f8f0d64f11334"   # "Faithful 64x - Release 16", juego 1.26.70
PACK_FILE="faithful64.mcpack"

al_dia(){ local rt="$1"; [ -f "$rt/resource_packs/$PACK_FILE" ] && [ "$(cat "$rt/resource_packs/$PACK_FILE.version" 2>/dev/null)" = "$PACK_COMMIT" ] \
  && grep -qE "^\s*-\s*$PACK_FILE\s*$" "$rt/resource_packs/resource_packs.yml"; }

preparar(){
  local out="$1" src; src="$(mktemp -d)"
  git -C "$src" init -q
  git -C "$src" fetch -q --depth 1 "$PACK_REPO" "$PACK_COMMIT"
  git -C "$src" checkout -q FETCH_HEAD
  [ "$(git -C "$src" rev-parse HEAD)" = "$PACK_COMMIT" ] || { rm -rf "$src"; echo "Las texturas bajadas no son la versión esperada." >&2; return 1; }
  [ -f "$src/manifest.json" ] || { rm -rf "$src"; echo "Las texturas bajadas no tienen manifest.json." >&2; return 1; }
  rm -rf "$src/.git"; mkdir -p "$out"; rm -f "$out/$PACK_FILE"
  (cd "$src" && zip -qr -X "$out/$PACK_FILE" .) 2>/dev/null || python3 - "$src" "$out/$PACK_FILE" <<'PY'
import os, sys, zipfile
src, dst = sys.argv[1], sys.argv[2]
with zipfile.ZipFile(dst, "w", zipfile.ZIP_DEFLATED) as z:
    for root, _, files in os.walk(src):
        for f in sorted(files):
            p = os.path.join(root, f); z.write(p, os.path.relpath(p, src))
PY
  rm -rf "$src"
  [ -s "$out/$PACK_FILE" ]
}

instalar(){
  local out="$1" rt="$2" owner="$3" group="$4" yml="$2/resource_packs/resource_packs.yml"
  mkdir -p "$rt/resource_packs"
  install -o "$owner" -g "$group" -m 0644 "$out/$PACK_FILE" "$rt/resource_packs/$PACK_FILE"
  echo "$PACK_COMMIT" > "$rt/resource_packs/$PACK_FILE.version"; chown "$owner:$group" "$rt/resource_packs/$PACK_FILE.version"
  if [ ! -f "$yml" ]; then printf 'force_resources: false\nresource_stack:\n' > "$yml"; chown "$owner:$group" "$yml"; fi
  grep -qE "^\s*-\s*$PACK_FILE\s*$" "$yml" || echo "  - $PACK_FILE" >> "$yml"
}

case "${1:-}" in
  preparar) preparar "$2" ;;
  instalar) instalar "$2" "$3" "$4" "$5" ;;
  al_dia) al_dia "$2" ;;
  *) echo "uso: $0 preparar|instalar|al_dia ..." >&2; exit 2 ;;
esac
