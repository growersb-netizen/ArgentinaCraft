<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\math\Facing;

/**
 * La selva misionera y la yerba mate: el yerbal con sus hileras, el secadero (barbacuá) y la casa del
 * yerbatero, el kiosco de chipá al lado de la llegada, el Hito Tres Fronteras donde el Iguazú se junta
 * con el Paraná, y la selva de base vestida de selva de verdad: lianas, helechos y palmeras.
 */
final class MisionesSelva {

    public const YERBAL = [20, -34, 52, -10];
    public const SECADERO = [22, -6, 32, 4];
    public const CASA = [36, -6, 44, 4];
    public const KIOSCO = [12, 3, 16, 7];
    /** El hito argentino y los dos ríos. */
    public const HITO = [44, 87];
    public const IGUAZU_Z = [92, 93];
    public const PARANA_X = [52, 53];
    public const CLEAR = [[18, -36, 54, 6], [10, 1, 18, 9], [24, 80, 58, 97]];

    private static function h(int $x, int $y, int $z): int {
        return crc32("selva" . $x . "," . $y . "," . $z) % 1000;
    }

    public static function ops(int $g): \Generator {
        $removed = [];
        $rects = [...self::CLEAR, ...MisionesRuinas::CLEAR];
        $left = MisionesRuinas::clearTrees($g, $rects, $removed);
        // los de las ruinas los saca el otro archivo; acá solo los del lado este
        $mine = array_values(array_filter($removed, static fn(array $t): bool => $t[0] > 0));
        yield from MisionesRuinas::removeTrees($g, $mine);
        yield from self::yerbal($g);
        yield from self::secadero($g);
        yield from self::casa($g);
        yield from self::kiosco($g);
        yield from self::hito($g);
        yield from self::dressTrees($g, $left);
        yield from self::extraJungle($g, $left);
    }

    private static function yerbal(int $g): \Generator {
        [$x1, $z1, $x2, $z2] = self::YERBAL;
        $earth = Primitives::terracotta("RED");
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                $row = ($x - $x1) % 3 === 1 && $z > $z1 && $z < $z2;
                yield [$x, $g, $z, $earth];
                if ($row && self::h($x, 0, $z) > 60) {
                    // plantas de yerba: arbustos verdes, unos más altos
                    $leaf = self::h($x, 1, $z) % 3 === 0 ? V::AZALEA_LEAVES() : V::JUNGLE_LEAVES();
                    yield [$x, $g + 1, $z, $leaf->setNoDecay(true)];
                    if (self::h($x, 2, $z) % 4 === 0) {
                        yield [$x, $g + 2, $z, V::JUNGLE_LEAVES()->setNoDecay(true)];
                    }
                }
            }
        }
        // alambrado con postes alrededor, abierto del lado del secadero
        for ($x = $x1 - 1; $x <= $x2 + 1; $x++) {
            foreach ([$z1 - 1, $z2 + 1] as $z) {
                if ($z === $z2 + 1 && $x >= 25 && $x <= 29) {
                    continue;
                }
                yield [$x, $g + 1, $z, V::JUNGLE_FENCE()];
            }
        }
        for ($z = $z1; $z <= $z2; $z++) {
            yield [$x1 - 1, $g + 1, $z, V::JUNGLE_FENCE()];
            yield [$x2 + 1, $g + 1, $z, V::JUNGLE_FENCE()];
        }
        // raídos: las bolsas de hojas que cargan los tareferos, listas para llevar
        foreach ([[24, -12], [33, -20], [42, -28], [48, -14]] as [$x, $z]) {
            yield [$x, $g + 1, $z, V::HAY_BALE()];
            yield [$x + 1, $g + 1, $z, V::HAY_BALE()];
        }
        // un carro de madera en la entrada
        yield from BaKit::box(26, $g + 1, -8, 28, $g + 1, -8, V::SPRUCE_SLAB());
        yield [27, $g + 2, -8, V::HAY_BALE()];
    }

    private static function secadero(int $g): \Generator {
        [$x1, $z1, $x2, $z2] = self::SECADERO;
        // piso de tierra y postes
        yield from BaKit::box($x1, $g, $z1, $x2, $g, $z2, V::PACKED_MUD());
        foreach ([$x1, intdiv($x1 + $x2, 2), $x2] as $x) {
            foreach ([$z1, $z2] as $z) {
                yield from BaKit::box($x, $g + 1, $z, $x, $g + 5, $z, V::JUNGLE_LOG());
            }
        }
        // techo a dos aguas de paja
        $mid = intdiv($z1 + $z2, 2);
        for ($x = $x1 - 1; $x <= $x2 + 1; $x++) {
            for ($z = $z1 - 1; $z <= $z2 + 1; $z++) {
                $y = $g + 6 + max(0, 3 - intdiv(abs($z - $mid) + 1, 2));
                yield [$x, $y, $z, V::HAY_BALE()];
            }
        }
        // el catre: la yerba se seca arriba del fuego, sobre un entramado de palos
        for ($x = $x1 + 2; $x <= $x2 - 2; $x++) {
            for ($z = $z1 + 2; $z <= $z2 - 2; $z++) {
                yield [$x, $g + 3, $z, V::JUNGLE_TRAPDOOR()->setOpen(false)->setTop(true)];
                if (self::h($x, 4, $z) > 300) {
                    yield [$x, $g + 4, $z, V::AZALEA_LEAVES()->setNoDecay(true)];
                }
            }
        }
        // el fuego abajo (sin quemar: es de campamento)
        $cx = intdiv($x1 + $x2, 2);
        foreach ([$cx - 2, $cx + 2] as $fx) {
            yield [$fx, $g, $mid, V::CAMPFIRE()];
            foreach ([[-1, -1], [0, -1], [1, -1], [-1, 0], [1, 0], [-1, 1], [0, 1], [1, 1]] as [$dx, $dz]) {
                yield [$fx + $dx, $g + 1, $mid + $dz, V::COBBLESTONE_WALL()];
            }
        }
        yield [$cx, $g + 1, $z1 + 1, V::BARREL()];
        yield [$cx + 1, $g + 1, $z1 + 1, V::BARREL()];
        yield [$x1 + 1, $g + 1, $z2 - 1, V::CHEST()];
        // la canchadora: donde se muele la yerba seca
        yield [$x2 - 1, $g + 1, $z2 - 1, V::STONECUTTER()];
        yield [$x2 - 1, $g + 1, $z2 - 2, V::HAY_BALE()];
    }

    private static function casa(int $g): \Generator {
        [$x1, $z1, $x2, $z2] = self::CASA;
        // casa de madera sobre pilotes bajos, con galería al oeste
        yield from BaKit::box($x1, $g, $z1, $x2, $g, $z2, V::JUNGLE_PLANKS());
        for ($x = $x1 + 2; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                $wall = $x === $x1 + 2 || $x === $x2 || $z === $z1 || $z === $z2;
                if (!$wall) {
                    continue;
                }
                for ($y = 1; $y <= 4; $y++) {
                    $door = $x === $x1 + 2 && abs($z - intdiv($z1 + $z2, 2)) <= 0 && $y <= 2;
                    $window = $y === 2 && ($z === $z1 || $z === $z2) && ($x - $x1) % 3 === 0;
                    if ($door) {
                        continue;
                    }
                    $corner = ($x === $x1 + 2 || $x === $x2) && ($z === $z1 || $z === $z2);
                    yield [$x, $g + $y, $z, $window ? V::GLASS_PANE() : ($corner ? V::JUNGLE_LOG() : V::JUNGLE_PLANKS())];
                }
            }
        }
        // galería con postes y baranda
        foreach ([$z1, $z2] as $z) {
            yield from BaKit::box($x1, $g + 1, $z, $x1, $g + 4, $z, V::JUNGLE_FENCE());
        }
        // techo de chapa colorada
        for ($x = $x1 - 1; $x <= $x2 + 1; $x++) {
            for ($z = $z1 - 1; $z <= $z2 + 1; $z++) {
                yield [$x, $g + 5, $z, BaKit::clay(DyeColor::RED)];
            }
        }
        yield from BaKit::box($x1 + 3, $g + 6, $z1 + 1, $x2 - 1, $g + 6, $z2 - 1, BaKit::clay(DyeColor::RED));
        // adentro: la mesa del mate, la hamaca, la cocina a leña
        $mz = intdiv($z1 + $z2, 2);
        yield from BaKit::table($x1 + 5, $g + 1, $mz);
        yield [$x1 + 4, $g + 1, $mz, BaKit::stair(V::JUNGLE_STAIRS(), Facing::WEST)];
        yield [$x1 + 6, $g + 1, $mz, BaKit::stair(V::JUNGLE_STAIRS(), Facing::EAST)];
        yield [$x2 - 1, $g + 1, $z1 + 1, V::FURNACE()];
        yield [$x2 - 1, $g + 1, $z2 - 1, V::BOOKSHELF()];
        yield [$x2 - 1, $g + 3, $mz, BaKit::hanging()];
        yield [$x2 - 1, $g + 1, $mz, BaKit::wool(DyeColor::ORANGE)];
        // la mecedora en la galería
        yield [$x1 + 1, $g + 1, $z1 + 1, BaKit::stair(V::JUNGLE_STAIRS(), Facing::EAST)];
        yield [$x1, $g + 4, $mz, BaKit::hanging()];
    }

    private static function kiosco(int $g): \Generator {
        [$x1, $z1, $x2, $z2] = self::KIOSCO;
        yield from BaKit::box($x1, $g, $z1, $x2, $g, $z2, V::SPRUCE_PLANKS());
        // postes, pared del fondo y toldo amarillo y blanco
        foreach ([$z1, $z2] as $z) {
            yield from BaKit::box($x1, $g + 1, $z, $x1, $g + 3, $z, V::SPRUCE_FENCE());
        }
        yield from BaKit::box($x2, $g + 1, $z1, $x2, $g + 3, $z2, V::SPRUCE_PLANKS());
        for ($x = $x1 - 1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                yield [$x, $g + 4, $z, BaKit::wool(($z - $z1) % 2 === 0 ? DyeColor::YELLOW : DyeColor::WHITE)];
            }
        }
        // mostrador con la canasta de chipá y el horno
        for ($z = $z1 + 1; $z <= $z2 - 1; $z++) {
            if ($z === $z1 + 2) {
                continue;
            }
            yield [$x1, $g + 1, $z, V::BARREL()];
        }
        yield [$x1, $g + 2, $z1 + 1, V::HAY_BALE()];
        yield [$x2 - 1, $g + 1, $z2 - 1, V::FURNACE()];
        yield [$x2 - 1, $g + 1, $z1 + 1, V::SMOKER()];
        yield [$x2 - 1, $g + 3, $z1 + 2, BaKit::hanging()];
        yield [$x1 - 1, $g + 1, $z1, V::SPRUCE_FENCE()];
        yield [$x1 - 1, $g + 2, $z1, V::LANTERN()];
    }

    private static function hito(int $g): \Generator {
        [$hx, $hz] = self::HITO;
        // los ríos: el Iguazú corre hacia el este y se junta con el Paraná
        yield from BaKit::box(26, $g, self::IGUAZU_Z[0], self::PARANA_X[0] - 1, $g, self::IGUAZU_Z[1], V::WATER());
        yield from BaKit::box(self::PARANA_X[0], $g, 80, self::PARANA_X[1], $g, 100, V::WATER());
        // puentecito sobre el Iguazú para cruzar al lado de Brasil
        foreach ([36, 37, 38] as $x) {
            for ($z = self::IGUAZU_Z[0] - 1; $z <= self::IGUAZU_Z[1] + 1; $z++) {
                yield [$x, $g + 1, $z, V::JUNGLE_SLAB()];
            }
            yield [$x, $g + 1, self::IGUAZU_Z[0] - 2, V::JUNGLE_STAIRS()->setFacing(Facing::SOUTH)];
        }
        foreach ([[35, -1], [39, -1]] as [$x]) {
            for ($z = self::IGUAZU_Z[0] - 1; $z <= self::IGUAZU_Z[1] + 1; $z++) {
                yield [$x, $g + 2, $z, V::JUNGLE_FENCE()];
            }
        }
        // los tres hitos, cada uno con los colores de su país
        yield from self::obelisk($g, $hx, $hz, DyeColor::LIGHT_BLUE, DyeColor::WHITE, 8);
        yield from self::obelisk($g, $hx, 96, DyeColor::GREEN, DyeColor::YELLOW, 6);
        yield from self::obelisk($g, 57, 92, DyeColor::RED, DyeColor::BLUE, 6);
        // mirador con bandera y bancos
        yield from BaKit::box($hx - 4, $g, $hz - 4, $hx + 4, $g, $hz - 2, V::SMOOTH_RED_SANDSTONE());
        yield from BaKit::flagpole($hx - 4, $g + 1, $hz - 3, 7);
        yield from BaKit::bench($hx + 1, $g + 1, $hz - 4, true, Facing::NORTH);
        // camino de tierra desde el circuito
        yield from BaKit::box(5, $g, 85, $hx - 5, $g, 86, Primitives::terracotta("RED"));
    }

    private static function obelisk(int $g, int $x, int $z, DyeColor $a, DyeColor $b, int $h): \Generator {
        yield from BaKit::box($x - 1, $g + 1, $z - 1, $x + 1, $g + 1, $z + 1, V::SMOOTH_STONE());
        for ($y = 2; $y <= $h; $y++) {
            yield [$x, $g + $y, $z, BaKit::concrete(intdiv($y, 2) % 2 === 0 ? $a : $b)];
        }
        yield [$x, $g + $h + 1, $z, V::END_ROD()];
    }

    /** La selva de base se viste: lianas colgando de las copas y helechos abajo. */
    private static function dressTrees(int $g, array $trees): \Generator {
        foreach ($trees as [$x, $z, $hgt]) {
            if (abs($x) < 12 && $z > 0) {
                continue;
            }
            $top = $g + $hgt;
            foreach ([[3, 0, Facing::WEST], [-3, 0, Facing::EAST], [0, 3, Facing::NORTH], [0, -3, Facing::SOUTH]] as [$dx, $dz, $face]) {
                if (self::h($x + $dx, 1, $z + $dz) % 3 === 0) {
                    continue;
                }
                $len = 2 + self::h($x + $dx, 2, $z + $dz) % 3;
                for ($y = $top - 1; $y >= $top - $len && $y >= $g + 3; $y--) {
                    yield [$x + $dx, $y, $z + $dz, V::VINES()->setFace($face, true)];
                }
            }
            foreach ([[2, 1], [-1, 2], [1, -2], [-2, -1]] as [$dx, $dz]) {
                if (self::h($x + $dx, 3, $z + $dz) % 2 === 0) {
                    yield [$x + $dx, $g, $z + $dz, V::PODZOL()];
                    yield [$x + $dx, $g + 1, $z + $dz, V::FERN()];
                }
            }
        }
    }

    /** Árboles de selva y palmeras nuevas en los claros, lejos de lo construido. */
    private static function extraJungle(int $g, array $trees): \Generator {
        $flat = static fn(): int => 0;
        $spots = [
            [-16, 22], [-24, 34], [-30, 48], [-18, 60], [-40, 30], [-46, 58], [-26, 70], [-48, 12],
            [16, 20], [24, 30], [30, 46], [18, 58], [40, 24], [46, 50], [26, 70], [44, 66],
        ];
        foreach ($spots as $i => [$x, $z]) {
            $clash = false;
            foreach ($trees as [$tx, $tz]) {
                if (abs($tx - $x) <= 4 && abs($tz - $z) <= 4) {
                    $clash = true;
                    break;
                }
            }
            if ($clash) {
                continue;
            }
            if ($i % 4 === 3) {
                yield from BaKit::palm($x, $g + 1, $z, 6 + $i % 3);
            } else {
                yield from MisionesCataratas::jungleTree($g, $x, $z, 7 + $i % 3, $flat);
            }
            yield [$x + 2, $g + 1, $z + 1, V::FERN()];
            yield [$x - 1, $g + 1, $z + 2, V::LARGE_FERN()];
            yield [$x - 1, $g + 2, $z + 2, V::LARGE_FERN()->setTop(true)];
        }
    }
}
