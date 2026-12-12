<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\math\Facing;

/**
 * Las ruinas jesuíticas de San Ignacio Miní, de piedra arenisca roja: la plaza grande con su cruz,
 * la iglesia sin techo con la fachada tallada, el colegio con el claustro de arcos y las hileras de
 * casas de los guaraníes. Todo a medio caer, con raíces, helechos y enredaderas.
 * Un sendero de tierra colorada lo une con la llegada.
 */
final class MisionesRuinas {

    /** Plaza, iglesia, colegio y casas. */
    public const PLAZA = [-52, -22, -34, -6];
    public const CHURCH = [-50, -40, -36, -24];
    public const FACADE_Z = -23;
    public const COLEGIO = [-33, -40, -24, -26];
    public const HOUSES = [-62, -40, -56, -8];
    /** Zonas donde se sacan los árboles viejos. */
    public const CLEAR = [[-64, -44, -20, -4], [-12, -13, -6, 8], [-36, -14, -6, -6]];

    private static function h(int $x, int $y, int $z): int {
        return crc32("sim" . $x . "," . $y . "," . $z) % 1000;
    }

    private static function sand(int $x, int $y, int $z): Block {
        $r = self::h($x, $y, $z);
        return match (true) {
            $r < 120 => V::RED_SANDSTONE(),
            $r < 200 => V::MOSSY_COBBLESTONE(),
            $r < 260 => V::SMOOTH_RED_SANDSTONE(),
            default => V::CUT_RED_SANDSTONE(),
        };
    }

    /** Los árboles de la selva de base: [x, z, alto]. */
    public static function baseTrees(): array {
        $out = [];
        for ($i = 0; $i < 90; $i++) {
            $x = (Structures::hash($i * 7 + 1) % 105) - 52;
            $z = (Structures::hash($i * 13 + 5) % 112) - 36;
            if (abs($x) < 10) {
                continue;
            }
            $out[] = [$x, $z, 6 + (Structures::hash($i) % 3)];
        }
        return $out;
    }

    /**
     * Saca los árboles de base cuya copa toca alguna de las zonas, y los vecinos que quedarían colgando.
     * @param list<array{int,int,int,int}> $rects
     * @return list<array{int,int,int}> los árboles que quedan en pie
     */
    public static function clearTrees(int $g, array $rects, array &$removed): array {
        $trees = self::baseTrees();
        $gone = [];
        foreach ($trees as $k => [$x, $z]) {
            foreach ($rects as [$x1, $z1, $x2, $z2]) {
                if ($x + 2 >= $x1 && $x - 2 <= $x2 && $z + 2 >= $z1 && $z - 2 <= $z2) {
                    $gone[$k] = true;
                }
            }
        }
        do {
            $more = false;
            foreach ($trees as $k => [$x, $z]) {
                if (isset($gone[$k])) {
                    continue;
                }
                foreach (array_keys($gone) as $j) {
                    if (abs($trees[$j][0] - $x) <= 4 && abs($trees[$j][1] - $z) <= 4) {
                        $gone[$k] = true;
                        $more = true;
                        break;
                    }
                }
            }
        } while ($more);
        $left = [];
        foreach ($trees as $k => $t) {
            if (isset($gone[$k])) {
                $removed[] = $t;
            } else {
                $left[] = $t;
            }
        }
        return $left;
    }

    /** @param list<array{int,int,int}> $trees */
    public static function removeTrees(int $g, array $trees): \Generator {
        foreach ($trees as [$x, $z, $h]) {
            yield from BaKit::air($x - 2, $g + 1, $z - 2, $x + 2, $g + $h + 2, $z + 2);
        }
    }

    public static function ops(int $g): \Generator {
        $removed = [];
        self::clearTrees($g, self::CLEAR, $removed);
        yield from self::removeTrees($g, $removed);
        yield from self::path($g);
        yield from self::plaza($g);
        yield from self::church($g);
        yield from self::colegio($g);
        yield from self::houses($g);
    }

    private static function path(int $g): \Generator {
        $earth = Primitives::terracotta("RED");
        yield from BaKit::box(-10, $g, -11, -8, $g, 6, $earth);
        yield from BaKit::box(-33, $g, -11, -8, $g, -9, $earth);
        // faroles a los costados
        foreach ([-2, 4] as $z) {
            yield from self::lamp(-11, $g + 1, $z);
        }
        foreach ([-14, -22, -30] as $x) {
            yield from self::lamp($x, $g + 1, -12);
        }
    }

    /** Farol de misión: poste de arenisca y farol. */
    private static function lamp(int $x, int $y, int $z): \Generator {
        yield [$x, $y, $z, V::RED_SANDSTONE_WALL()];
        yield [$x, $y + 1, $z, V::JUNGLE_FENCE()];
        yield [$x, $y + 2, $z, V::LANTERN()];
    }

    private static function plaza(int $g): \Generator {
        [$x1, $z1, $x2, $z2] = self::PLAZA;
        $earth = Primitives::terracotta("RED");
        // pasto con caminos en cruz y borde de piedra
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                $edge = $x === $x1 || $x === $x2 || $z === $z1 || $z === $z2;
                $cross = abs($x + 43) <= 1 || abs($z + 14) <= 1;
                yield [$x, $g, $z, $edge ? V::SMOOTH_RED_SANDSTONE() : ($cross ? $earth : V::GRASS())];
                if (!$edge && !$cross && self::h($x, 1, $z) % 9 === 0) {
                    yield [$x, $g + 1, $z, self::h($x, 2, $z) % 2 === 0 ? V::TALL_GRASS() : V::FERN()];
                }
            }
        }
        // la cruz de piedra en el medio
        yield from BaKit::box(-44, $g + 1, -15, -42, $g + 1, -13, V::CUT_RED_SANDSTONE());
        for ($y = $g + 2; $y <= $g + 6; $y++) {
            yield [-43, $y, -14, V::RED_SANDSTONE_WALL()];
        }
        yield [-44, $g + 5, -14, V::RED_SANDSTONE_WALL()];
        yield [-42, $g + 5, -14, V::RED_SANDSTONE_WALL()];
        // lapachos en las esquinas y bancos
        foreach ([[$x1 + 2, $z1 + 2], [$x2 - 2, $z1 + 2], [$x1 + 2, $z2 - 2], [$x2 - 2, $z2 - 2]] as [$x, $z]) {
            yield from BaKit::lapacho($x, $g + 1, $z);
        }
        yield from BaKit::bench(-48, $g + 1, -10, true, Facing::NORTH);
        yield from BaKit::bench(-38, $g + 1, -10, true, Facing::NORTH);
        yield from BaKit::bench(-48, $g + 1, -18, true, Facing::SOUTH);
        yield from BaKit::bench(-38, $g + 1, -18, true, Facing::SOUTH);
    }

    private static function church(int $g): \Generator {
        [$x1, $z1, $x2, $z2] = self::CHURCH;
        $fz = self::FACADE_Z;
        // piso de lajas con pasto que se mete
        for ($x = $x1 + 1; $x < $x2; $x++) {
            for ($z = $z1 + 1; $z <= $z2; $z++) {
                $r = self::h($x, 0, $z);
                yield [$x, $g, $z, $r < 650 ? V::SMOOTH_RED_SANDSTONE() : ($r < 850 ? V::GRASS() : V::MOSSY_COBBLESTONE())];
                if ($r >= 650 && $r < 720) {
                    yield [$x, $g + 1, $z, V::FERN()];
                }
            }
        }
        // paredes de los costados y del fondo, rotas a distintas alturas
        for ($z = $z1; $z <= $z2; $z++) {
            foreach ([$x1, $x2] as $x) {
                $top = 6 + self::h($x, 7, $z) % 4 - (abs($z - ($z1 + 8)) < 2 ? 3 : 0);
                for ($y = 1; $y <= $top; $y++) {
                    // ventanas altas cada cuatro bloques
                    if ($y >= 4 && $y <= 5 && ($z - $z1) % 4 === 2) {
                        continue;
                    }
                    yield [$x, $g + $y, $z, self::sand($x, $y, $z)];
                }
            }
        }
        for ($x = $x1; $x <= $x2; $x++) {
            $top = 8 + self::h($x, 8, $z1) % 3;
            for ($y = 1; $y <= $top; $y++) {
                yield [$x, $g + $y, $z1, self::sand($x, $y, $z1)];
            }
        }
        // columnas de la nave, algunas caídas
        foreach ([$x1 + 4, $x2 - 4] as $x) {
            for ($z = $z1 + 3; $z <= $z2 - 2; $z += 4) {
                $top = self::h($x, 5, $z) % 3 === 0 ? 2 : 6;
                for ($y = 1; $y <= $top; $y++) {
                    yield [$x, $g + $y, $z, $y === $top ? V::CHISELED_RED_SANDSTONE() : V::CUT_RED_SANDSTONE()];
                }
                if ($top === 2) {
                    // los pedazos de la columna en el piso
                    yield [$x + 1, $g + 1, $z, V::RED_SANDSTONE_SLAB()];
                    yield [$x + 1, $g + 1, $z + 1, V::CUT_RED_SANDSTONE()];
                }
            }
        }
        // el altar al fondo, con escalones
        $ax = intdiv($x1 + $x2, 2);
        yield from BaKit::box($ax - 3, $g + 1, $z1 + 1, $ax + 3, $g + 1, $z1 + 3, V::SMOOTH_RED_SANDSTONE());
        for ($x = $ax - 3; $x <= $ax + 3; $x++) {
            yield [$x, $g + 1, $z1 + 4, BaKit::stair(V::RED_SANDSTONE_STAIRS(), Facing::NORTH)];
        }
        yield from BaKit::box($ax - 1, $g + 2, $z1 + 1, $ax + 1, $g + 2, $z1 + 1, V::CHISELED_RED_SANDSTONE());
        yield [$ax - 1, $g + 3, $z1 + 1, V::CANDLE()->setLit(true)->setCount(3)];
        yield [$ax + 1, $g + 3, $z1 + 1, V::CANDLE()->setLit(true)->setCount(3)];
        for ($y = $g + 3; $y <= $g + 6; $y++) {
            yield [$ax, $y, $z1 + 1, V::CUT_RED_SANDSTONE()];
        }
        yield [$ax - 1, $g + 5, $z1 + 1, V::CUT_RED_SANDSTONE()];
        yield [$ax + 1, $g + 5, $z1 + 1, V::CUT_RED_SANDSTONE()];
        // la fachada tallada, un poco más ancha y alta
        yield from self::facade($g, $x1 - 1, $x2 + 1, $fz);
        // enredaderas y raíces sobre las paredes de adentro
        for ($z = $z1 + 1; $z < $z2; $z++) {
            foreach ([[$x1 + 1, Facing::WEST], [$x2 - 1, Facing::EAST]] as [$x, $face]) {
                if (self::h($x, 11, $z) % 5 === 0) {
                    for ($y = $g + 5; $y >= $g + 2; $y--) {
                        yield [$x, $y, $z, V::VINES()->setFace($face, true)];
                    }
                }
            }
        }
        // un higuerón que se come la esquina de afuera
        yield from MisionesCataratas::jungleTree($g, $x2 + 2, $z1 + 2, 9, static fn(): int => 0);
        for ($y = $g + 1; $y <= $g + 5; $y++) {
            yield [$x2 + 1, $y, $z1 + 1 + ($y % 2), V::JUNGLE_WOOD()];
        }
    }

    private static function facade(int $g, int $x1, int $x2, int $z): \Generator {
        $mid = intdiv($x1 + $x2, 2);
        $half = intdiv($x2 - $x1, 2);
        for ($x = $x1; $x <= $x2; $x++) {
            $d = abs($x - $mid);
            // frontón: sube hasta 12 en el medio, rota de un lado
            $top = 9 + max(0, 3 - intdiv($d, 3));
            if ($x < $x1 + 3) {
                $top -= 2 + self::h($x, 3, $z) % 2;
            }
            for ($y = 1; $y <= $top; $y++) {
                // puerta grande en arco
                if ($d <= 1 && $y <= 4) {
                    continue;
                }
                $b = self::sand($x, $y, $z);
                $pilaster = $d === 3 || $d === $half - 1 || $d === $half;
                if ($pilaster) {
                    $b = $y % 4 === 0 ? V::CHISELED_RED_SANDSTONE() : V::CUT_RED_SANDSTONE();
                } elseif ($d === 2 && $y === 5) {
                    $b = BaKit::stair(V::RED_SANDSTONE_STAIRS(), $x < $mid ? Facing::EAST : Facing::WEST, true);
                } elseif ($y === 7 || $y === 9) {
                    $b = V::CHISELED_RED_SANDSTONE();
                }
                yield [$x, $g + $y, $z, $b];
            }
            // cornisa que sobresale
            if ($top >= 7) {
                yield [$x, $g + 7, $z + 1, V::RED_SANDSTONE_SLAB()];
            }
        }
        // nichos de los santos a los costados de la puerta
        foreach ([-5, 5] as $dx) {
            yield [$mid + $dx, $g + 3, $z, V::AIR()];
            yield [$mid + $dx, $g + 4, $z, V::AIR()];
            yield [$mid + $dx, $g + 3, $z - 1, V::CHISELED_RED_SANDSTONE()];
            yield [$mid + $dx, $g + 2, $z + 1, V::RED_SANDSTONE_SLAB()];
        }
        // ventana redonda arriba de la puerta y escalones de entrada
        yield [$mid, $g + 6, $z, V::AIR()];
        yield [$mid, $g + 6, $z - 1, BaKit::glass(DyeColor::ORANGE)];
        for ($x = $mid - 2; $x <= $mid + 2; $x++) {
            yield [$x, $g, $z + 1, V::SMOOTH_RED_SANDSTONE()];
        }
        // enredaderas cayendo por la fachada
        for ($x = $x1; $x <= $x2; $x++) {
            if (abs($x - $mid) > 2 && self::h($x, 12, $z) % 4 === 0) {
                for ($y = $g + 8; $y >= $g + 3; $y--) {
                    yield [$x, $y, $z + 1, V::VINES()->setFace(Facing::NORTH, true)];
                }
            }
        }
    }

    private static function colegio(int $g): \Generator {
        [$x1, $z1, $x2, $z2] = self::COLEGIO;
        $earth = Primitives::terracotta("RED");
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                $wall = $x === $x1 || $x === $x2 || $z === $z1 || $z === $z2;
                $gallery = !$wall && ($x === $x1 + 1 || $x === $x2 - 1 || $z === $z1 + 1 || $z === $z2 - 1);
                yield [$x, $g, $z, $wall || $gallery ? V::SMOOTH_RED_SANDSTONE() : V::GRASS()];
                if ($wall) {
                    // arcos: aberturas de 2 cada 3, con columna
                    $along = ($x === $x1 || $x === $x2) ? $z - $z1 : $x - $x1;
                    $open = $along % 3 !== 0;
                    $top = 4 + (self::h($x, 4, $z) % 3 === 0 ? 0 : 1);
                    for ($y = 1; $y <= $top; $y++) {
                        if ($open && $y <= 3) {
                            continue;
                        }
                        yield [$x, $g + $y, $z, $open && $y === 4 ? V::SMOOTH_RED_SANDSTONE() : self::sand($x, $y, $z)];
                    }
                }
            }
        }
        // jardín del claustro con caminito y reloj de sol
        $cx = intdiv($x1 + $x2, 2);
        $cz = intdiv($z1 + $z2, 2);
        yield from BaKit::box($cx, $g, $z1 + 2, $cx, $g, $z2 - 2, $earth);
        yield from BaKit::box($x1 + 2, $g, $cz, $x2 - 2, $g, $cz, $earth);
        yield [$cx, $g + 1, $cz, V::CUT_RED_SANDSTONE()];
        yield [$cx, $g + 2, $cz, V::RED_SANDSTONE_WALL()];
        yield [$cx, $g + 3, $cz, V::SMOOTH_STONE_SLAB()];
        foreach ([[-2, -2], [2, -2], [-2, 2], [2, 2]] as [$dx, $dz]) {
            $b = match (self::h($cx + $dx, 1, $cz + $dz) % 3) {
                0 => V::RED_TULIP(),
                1 => V::ORANGE_TULIP(),
                default => V::BLUE_ORCHID(),
            };
            yield [$cx + $dx, $g + 1, $cz + $dz, $b];
        }
        // la imprenta: los jesuitas imprimían libros acá
        yield [$x1 + 1, $g + 1, $z2 - 1, V::LECTERN()->setFacing(Facing::EAST)];
        yield [$x1 + 1, $g + 1, $z2 - 3, V::BOOKSHELF()];
        yield [$x1 + 1, $g + 2, $z2 - 3, V::BOOKSHELF()];
    }

    private static function houses(int $g): \Generator {
        [$x1, $z1, $x2, $z2] = self::HOUSES;
        // dos hileras de casas guaraníes con galería, cada casa de 5
        for ($z = $z1; $z + 4 <= $z2; $z += 6) {
            for ($x = $x1; $x <= $x2; $x++) {
                for ($dz = 0; $dz <= 4; $dz++) {
                    $wall = $x === $x1 || $x === $x2 || $dz === 0 || $dz === 4;
                    yield [$x, $g, $z + $dz, $wall ? V::CUT_RED_SANDSTONE() : V::PACKED_MUD()];
                    if (!$wall) {
                        continue;
                    }
                    // puerta al este y paredes caídas
                    if ($x === $x2 && $dz >= 1 && $dz <= 3) {
                        if ($dz === 2) {
                            continue;
                        }
                    }
                    $top = 2 + self::h($x, 3, $z + $dz) % 3;
                    if ($x === $x2 && $dz === 2) {
                        continue;
                    }
                    for ($y = 1; $y <= $top; $y++) {
                        yield [$x, $g + $y, $z + $dz, self::sand($x, $y, $z + $dz)];
                    }
                }
            }
            // adentro: una hamaca, una vasija y fuego apagado
            yield [$x1 + 2, $g + 1, $z + 2, self::h($x1, 9, $z) % 2 === 0 ? V::BARREL() : V::CAMPFIRE()->setLit(false)];
            yield [$x1 + 3, $g + 1, $z + 1, V::FLOWER_POT()];
        }
        // galería de columnas frente a las casas
        for ($z = $z1; $z <= $z2; $z += 3) {
            yield [$x2 + 2, $g + 1, $z, V::CUT_RED_SANDSTONE()];
            yield [$x2 + 2, $g + 2, $z, V::RED_SANDSTONE_WALL()];
        }
    }
}
