#!/usr/bin/env python3
"""Busca lugares donde un jugador puede quedar trabado (entrar caminando/cayendo y no poder volver al spawn).
Modelo simple de Bedrock: salta 1 bloque (1.25), cae cualquier altura, nada hacia arriba en agua/lava,
no puede pasar por encima de muros/cercas (1.5), sin romper bloques (modo aventura).
Uso: python3 tests/trap_check.py castle.csv  (mundo plano: grass en y=63)"""
import csv, sys
from collections import deque

# uso: trap_check.py archivo.csv [suelo x1,z1,x2,z2 spawnx,spawnz]
G = int(sys.argv[2]) if len(sys.argv) > 2 else 63
BOUNDS = tuple(int(v) for v in sys.argv[3].split(",")) if len(sys.argv) > 3 else (-52, -92, 48, 50)  # afuera es pasto libre
_sp = [int(v) for v in sys.argv[4].split(",")] if len(sys.argv) > 4 else [0, 46]
SPAWN = (_sp[0], G + 1, _sp[1])
PASS = {"Air", "Carpet", "Lantern", "Soul Lantern", "Torch", "Rail", "Oak Sign", "Spruce Sign", "Cobweb", "Chain",
        "Amethyst Cluster", "Mob Head", "Water", "Lava", "Ladder", "Oak Wall Sign", "Short Grass", "Tall Grass", "Fern", "Dandelion", "Poppy", "Flower Pot",
        "Vines", "Cave Vines", "Large Fern", "Allium", "Blue Orchid", "Oxeye Daisy", "Orange Tulip", "Red Tulip", "Spore Blossom",
        "Dead Bush", "Small Dripleaf", "Candle", "Hanging Roots", "Glow Lichen"}
LIQUID = {"Water", "Lava"}
TALL = {"Oak Fence", "Spruce Fence", "Dark Oak Fence", "Cobblestone Wall", "Stone Brick Wall", "Cobbled Deepslate Wall",
        "Mossy Cobblestone Wall", "Deepslate Brick Wall", "Oak Fence Gate", "Spruce Fence Gate",
        "Iron Bars", "Glass Pane", "Stained Glass Pane"}

def preset(y):
    if y < 0: return "Bedrock"
    if y == 0: return "Bedrock"
    if y <= G - 5: return "Stone"
    if y <= G - 1: return "Dirt"
    if y == G: return "Grass"
    return "Air"

cells = {}
for x, y, z, n in csv.reader(open(sys.argv[1])):
    cells[(int(x), int(y), int(z))] = n

def blk(x, y, z):
    return cells.get((x, y, z)) or preset(y)

def passable(n): return n in PASS or n.endswith("Carpet") or n.endswith("Sign") or n.endswith("Pressure Plate") or n.endswith("Button")
def tall(n): return n in TALL or n.endswith(" Wall") or n.endswith(" Fence") or n.endswith(" Fence Gate")
def top(x, y, z):
    """altura de apoyo si los pies están en y (None si no hay apoyo)."""
    b = blk(x, y - 1, z)
    if passable(b): return None
    return (y - 1) + (1.5 if tall(b) else 1.0)

def inside(x, z):
    return BOUNDS[0] - 2 <= x <= BOUNDS[2] + 2 and BOUNDS[1] - 2 <= z <= BOUNDS[3] + 2

def ok(x, y, z):
    return passable(blk(x, y, z)) and passable(blk(x, y + 1, z))

def settle(x, y, z):
    """cae hasta apoyarse o entrar en líquido."""
    while y > 0 and top(x, y, z) is None and blk(x, y, z) not in LIQUID:
        y -= 1
    return y

def moves(s):
    x, y, z = s
    here = blk(x, y, z)
    swim = here in LIQUID
    level = top(x, y, z)
    if swim:
        # en la superficie del agua se puede salir a un borde 1 bloque más alto que el agua (como de un río)
        deep = blk(x, y - 1, z) in LIQUID
        if not deep and top(x, y, z) is not None:
            level = top(x, y, z)   # agua baja: se está parado en el fondo, se salta como en tierra
        else:
            level = y + 0.75 if blk(x, y + 1, z) not in LIQUID else y - 0.4
    elif level is None:
        level = y - 1
    out = []
    # trepar por una escalera de mano (los pies o la cabeza tocan la escalera)
    if (here == "Ladder" or blk(x, y + 1, z) == "Ladder") and ok(x, y + 1, z):
        out.append((x, y + 1, z))
    if here == "Ladder" and ok(x, y - 1, z):
        out.append((x, y - 1, z))
    # nadar hacia arriba
    if swim and ok(x, y + 1, z):
        out.append((x, y + 1, z))
    if swim and ok(x, y - 1, z):
        out.append((x, y - 1, z))
    for dx, dz in ((1, 0), (-1, 0), (0, 1), (0, -1)):
        nx, nz = x + dx, z + dz
        if not inside(nx, nz):
            out.append(("FUERA",)); continue
        # mismo nivel o bajar
        if ok(nx, y, nz):
            ny = settle(nx, y, nz)
            out.append((nx, ny, nz))
        # subir un escalón saltando (necesita lugar arriba de la cabeza)
        if ok(nx, y + 1, nz) and passable(blk(x, y + 2, z)):
            t = top(nx, y + 1, nz)
            if t is not None and t - level <= 1.25:
                out.append((nx, y + 1, nz))
        # desde la superficie del agua se trepa a un borde que está 1 bloque arriba del agua
        if swim and blk(x, y - 1, z) in LIQUID and blk(x, y + 1, z) not in LIQUID and ok(nx, y + 2, nz) \
                and passable(blk(x, y + 2, z)) and passable(blk(x, y + 3, z)):
            t = top(nx, y + 2, nz)
            if t is not None and t <= y + 2:
                out.append((nx, y + 2, nz))
    return out

start = settle(*SPAWN)
start = (SPAWN[0], start, SPAWN[2])
seen = {start}; q = deque([start]); edges = {}
while q:
    s = q.popleft()
    ms = moves(s); edges[s] = ms
    for m in ms:
        if m[0] == "FUERA" or m in seen: continue
        seen.add(m); q.append(m)
# reverso: desde qué estados se llega al spawn (o afuera, que es pasto abierto y vuelve caminando)
rev = {}
for s, ms in edges.items():
    for m in ms:
        rev.setdefault(m, []).append(s)
good = set(); q = deque([start, ("FUERA",)])
good.update(q)
while q:
    s = q.popleft()
    for p in rev.get(s, []):
        if p not in good:
            good.add(p); q.append(p)
trapped = [s for s in seen if s not in good]
print(f"lugares alcanzables: {len(seen)}, trabados: {len(trapped)}")
# TARGETS="nombre:x,y,z;..." revisa que se pueda llegar caminando a esos lugares
import os
missing = []
for t in filter(None, os.environ.get("TARGETS", "").split(";")):
    name, pos = t.split(":")
    p = tuple(int(v) for v in pos.split(","))
    if p not in seen:
        missing.append(name)
        print(f"  NO SE LLEGA a {name} {p} pies={blk(*p)} abajo={blk(p[0], p[1]-1, p[2])}")
if missing:
    trapped = trapped or []
    print(f"sin llegar: {len(missing)}")
# agrupar
groups = []
left = set(trapped)
while left:
    s = left.pop(); grp = [s]; st = [s]
    while st:
        c = st.pop()
        for d in ((1,0,0),(-1,0,0),(0,1,0),(0,-1,0),(0,0,1),(0,0,-1)):
            n = (c[0]+d[0], c[1]+d[1], c[2]+d[2])
            if n in left: left.remove(n); grp.append(n); st.append(n)
    groups.append(grp)
groups.sort(key=len, reverse=True)
for g in groups[:40]:
    xs = [p[0] for p in g]; ys = [p[1] for p in g]; zs = [p[2] for p in g]
    print(f"  {len(g):4d} lugares  x {min(xs)}..{max(xs)}  y {min(ys)}..{max(ys)}  z {min(zs)}..{max(zs)}  ej: {g[0]} pies={blk(*g[0])} abajo={blk(g[0][0], g[0][1]-1, g[0][2])}")
sys.exit(1 if trapped or missing else 0)
