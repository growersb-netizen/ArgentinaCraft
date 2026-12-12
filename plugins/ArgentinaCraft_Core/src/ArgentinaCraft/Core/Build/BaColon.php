<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\math\Facing;

/**
 * Teatro Colón al final de la 9 de Julio, mirando al norte: plaza de entrada, fachada con pórtico,
 * foyer con escalera de honor y galerías, sala en herradura con platea, cuatro pisos de palcos
 * con baranda, foso de orquesta de un bloque, escenario con telón, araña y cúpula pintada.
 * Todo el piso de la sala está al nivel de la calle, así nadie tiene que saltar para entrar.
 */
final class BaColon {

    public const X1 = -24;
    public const X2 = 24;
    public const Z1 = 150;
    public const Z2 = 196;
    /** Pisos de las galerías y los palcos (sobre el suelo $g). */
    public const TIERS = [4, 8, 12, 16];

    public static function ops(int $g): \Generator {
        yield from self::plaza($g);
        yield from self::shell($g);
        yield from self::foyer($g);
        yield from self::hall($g);
        yield from self::stage($g);
        yield from self::facade($g);
    }

    // ── centro de la herradura y radios de los palcos
    private const CX = 0;
    private const CZ = 182;

    private static function ellipse(int $x, int $z, float $a, float $b): float {
        return (($x - self::CX) / $a) ** 2 + (($z - self::CZ) / $b) ** 2;
    }

    private static function inHall(int $x, int $z): bool {
        return $z >= 162 && $z <= 184 && ($z >= self::CZ || self::ellipse($x, $z, 23.5, 20.5) <= 1.0);
    }

    private static function inRing(int $x, int $z): bool {
        return $z >= 162 && $z <= 180 && self::inHall($x, $z) && self::ellipse($x, $z, 20.5, 17.5) > 1.0;
    }

    private static function plaza(int $g): \Generator {
        yield from BaKit::air(-26, $g + 1, 141, 26, $g + 12, 149);
        for ($x = -26; $x <= 26; $x++) {
            for ($z = 141; $z <= 149; $z++) {
                $b = abs($x) <= 16 && $z <= 143 ? V::POLISHED_ANDESITE()
                    : (($x + $z) % 2 === 0 ? V::POLISHED_DIORITE() : V::SMOOTH_STONE());
                if (abs($x) >= 19 && $z >= 143 && $z <= 148) {
                    $b = V::GRASS();
                }
                yield [$x, $g, $z, $b];
            }
        }
        foreach ([-22, 22] as $x) {
            yield from BaKit::platano($x, $g + 1, 145);
            yield from BaKit::bench($x, $g + 1, 148, true, Facing::SOUTH);
        }
        foreach ([-17, -9, 9, 17] as $x) {
            yield from BaKit::streetLamp($x, $g + 1, 142);
        }
        foreach ([[-19, 143], [19, 143]] as [$x, $z]) {
            yield from BaKit::planter($x, $g + 1, $z, $x > 0 ? 2 : 3);
        }
    }

    private static function shell(int $g): \Generator {
        $sand = V::SMOOTH_SANDSTONE();
        $cut = V::CUT_SANDSTONE();
        $top = $g + 21;
        yield from BaKit::air(self::X1, $g + 1, self::Z1, self::X2, $g + 34, self::Z2);
        for ($x = self::X1; $x <= self::X2; $x++) {
            for ($z = self::Z1; $z <= self::Z2; $z++) {
                $outer = $x === self::X1 || $x === self::X2 || $z === self::Z1 || $z === self::Z2;
                $stageArea = $z >= 185;
                $roofY = $stageArea ? $g + 27 : $top;
                if ($outer) {
                    for ($y = $g + 1; $y <= $roofY; $y++) {
                        $r = $y - $g;
                        $b = $r === 1 ? V::POLISHED_GRANITE() : (in_array($r, [6, 11, 16, 21, 27], true) ? $cut : $sand);
                        $side = $x === self::X1 || $x === self::X2;
                        if ($side && ($z - self::Z1) % 4 === 2 && in_array($r % 5, [2, 3], true) && $r < 20) {
                            $b = V::GLASS_PANE();   // ventanas de los costados
                        }
                        yield [$x, $y, $z, $b];
                    }
                    yield [$x, $roofY + 1, $z, $cut];
                } else {
                    yield [$x, $g, $z, ($x + $z) % 2 === 0 ? V::POLISHED_DIORITE() : V::POLISHED_ANDESITE()];
                    yield [$x, $roofY, $z, V::SMOOTH_STONE()];
                    yield [$x, $roofY + 1, $z, V::DEEPSLATE_TILES()];
                }
            }
        }
        // techo a la francesa en los bordes del frente
        for ($x = self::X1; $x <= self::X2; $x++) {
            yield [$x, $top + 2, self::Z1 + 1, BaKit::stair(V::DEEPSLATE_TILE_STAIRS(), Facing::SOUTH)];
        }
        // muro entre foyer y sala, y la boca del escenario
        for ($x = self::X1 + 1; $x < self::X2; $x++) {
            for ($y = $g + 1; $y < $top; $y++) {
                yield [$x, $y, 161, $sand];
            }
        }
        // rellenar las esquinas de la sala que quedan afuera de la herradura
        for ($x = self::X1 + 1; $x < self::X2; $x++) {
            for ($z = 162; $z <= 184; $z++) {
                if (!self::inHall($x, $z)) {
                    for ($y = $g + 1; $y < $top; $y++) {
                        yield [$x, $y, $z, $sand];
                    }
                }
            }
        }
    }

    private static function facade(int $g): \Generator {
        $z = self::Z1;
        $sand = V::SMOOTH_SANDSTONE();
        // tres puertas grandes
        foreach ([-5, 0, 5] as $cx) {
            yield from BaKit::air($cx - 1, $g + 1, $z, $cx + 1, $g + 4, $z);
            yield [$cx, $g + 5, $z, V::CHISELED_SANDSTONE()];
            yield [$cx - 1, $g + 5, $z, BaKit::stair(V::SANDSTONE_STAIRS(), Facing::WEST, true)];
            yield [$cx + 1, $g + 5, $z, BaKit::stair(V::SANDSTONE_STAIRS(), Facing::EAST, true)];
        }
        // pórtico con columnas y balcón arriba
        for ($x = -13; $x <= 13; $x++) {
            for ($pz = 146; $pz <= 149; $pz++) {
                yield [$x, $g, $pz, V::POLISHED_GRANITE()];
                yield [$x, $g + 10, $pz, V::CUT_SANDSTONE()];
            }
            yield [$x, $g + 11, 146, abs($x) % 2 === 0 ? V::SANDSTONE_WALL() : V::AIR()];
        }
        foreach ([-13, -9, -6, -3, 3, 6, 9, 13] as $x) {
            for ($y = $g + 1; $y <= $g + 9; $y++) {
                yield [$x, $y, 146, V::QUARTZ_PILLAR()];
            }
            yield [$x, $g + 9, 146, V::CHISELED_QUARTZ()];
        }
        // ventanales en arco del primer piso y ventanas de arriba
        for ($x = -20; $x <= 20; $x++) {
            if (abs($x) % 4 === 2 && abs($x) >= 2) {
                for ($y = $g + 7; $y <= $g + 10; $y++) {
                    yield [$x, $y, $z, V::GLASS_PANE()];
                }
                yield [$x, $g + 11, $z, V::CHISELED_SANDSTONE()];
                for ($y = $g + 14; $y <= $g + 16; $y++) {
                    yield [$x, $y, $z, V::GLASS_PANE()];
                }
            }
            if (abs($x) % 4 === 2 && abs($x) >= 18) {
                yield [$x, $g + 3, $z, V::GLASS_PANE()];
                yield [$x, $g + 4, $z, V::GLASS_PANE()];
            }
        }
        // frontón central con el escudo y el nombre
        for ($k = 0; $k <= 4; $k++) {
            $half = 10 - $k * 2;
            for ($x = -$half; $x <= $half; $x++) {
                yield [$x, $g + 22 + $k, $z, abs($x) === $half ? V::CUT_SANDSTONE() : $sand];
            }
        }
        yield [0, $g + 23, $z - 1, V::GOLD()];
        yield [-1, $g + 23, $z - 1, BaKit::wool(DyeColor::LIGHT_BLUE)];
        yield [1, $g + 23, $z - 1, BaKit::wool(DyeColor::LIGHT_BLUE)];
        // cúpulas de las esquinas
        foreach ([self::X1 + 2, self::X2 - 2] as $cx) {
            $cz = self::Z1 + 2;
            for ($y = $g + 22; $y <= $g + 25; $y++) {
                $r = $y - $g - 22;
                $half = $r <= 1 ? 2 : 1;
                for ($dx = -$half; $dx <= $half; $dx++) {
                    for ($dz = -$half; $dz <= $half; $dz++) {
                        yield [$cx + $dx, $y, $cz + $dz, $r <= 1 ? ($r === 1 && (abs($dx) === 2 || abs($dz) === 2) && $dx * $dz === 0 ? V::GLASS_PANE() : $sand) : V::CUT_COPPER()];
                    }
                }
            }
            yield [$cx, $g + 26, $cz, V::CUT_COPPER()];
            yield [$cx, $g + 27, $cz, V::LIGHTNING_ROD()];
        }
        foreach ([-11, 11] as $x) {
            yield [$x, $g + 9, $z - 1, BaKit::hanging()];
        }
        yield from BaKit::flagpole(0, $g + 23, $z + 3, 10, 5);
    }

    private static function foyer(int $g): \Generator {
        // piso de mármol, columnas y arañas
        for ($x = self::X1 + 1; $x < self::X2; $x++) {
            for ($z = 151; $z <= 160; $z++) {
                yield [$x, $g, $z, ($x + $z) % 2 === 0 ? V::POLISHED_DIORITE() : BaKit::clay(DyeColor::RED)];
            }
        }
        // galerías de cada piso sobre el fondo del foyer (z 158..160), con baranda
        foreach (self::TIERS as $t) {
            $y = $g + $t;
            for ($x = self::X1 + 1; $x < self::X2; $x++) {
                for ($z = 158; $z <= 160; $z++) {
                    yield [$x, $y, $z, V::DARK_OAK_PLANKS()];
                    yield [$x, $y + 1, $z, BaKit::carpet(DyeColor::RED)];
                }
                if ($t > self::TIERS[0] || abs($x) > 3) {
                    yield [$x, $y + 1, 157, V::DARK_OAK_FENCE()];
                }
                yield [$x, $y, 157, V::GOLD()];
            }
            // puerta a los palcos de ese piso
            yield from BaKit::air(-2, $y + 1, 161, 2, $y + 3, 161);
            yield [0, $t < 16 ? $y + 3 : $g + 20, 160, BaKit::hanging()];
        }
        // puertas de la planta baja a la platea
        yield from BaKit::air(-2, $g + 1, 161, 2, $g + 3, 161);
        // Escalera de Honor: del hall a la primera galería
        yield from BaKit::box(-3, $g + 4, 157, 3, $g + 4, 157, V::DARK_OAK_PLANKS());
        yield from BaKit::flight(-3, $g + 1, 153, 0, 1, 4, 7, 1, 0, V::QUARTZ_STAIRS(), V::SMOOTH_QUARTZ());
        for ($z = 153; $z <= 156; $z++) {
            yield [-4, $g + 1 + ($z - 153) + 1, $z, V::DARK_OAK_FENCE()];
            yield [4, $g + 1 + ($z - 153) + 1, $z, V::DARK_OAK_FENCE()];
            yield [-4, $g + ($z - 153) + 1, $z, V::SMOOTH_QUARTZ()];
            yield [4, $g + ($z - 153) + 1, $z, V::SMOOTH_QUARTZ()];
        }
        for ($z = 153; $z <= 156; $z++) {
            yield [0, $g + 2 + ($z - 153), $z, BaKit::carpet(DyeColor::RED)];
        }
        // escaleras entre galerías, alternando lados
        foreach ([[0, 10, 1], [1, -10, -1], [2, 10, 1]] as [$k, $x0, $dx]) {
            $y = $g + self::TIERS[$k] + 1;
            yield from BaKit::flight($x0, $y, 159, $dx, 0, 4, 2, 0, 1, V::DARK_OAK_STAIRS(), V::DARK_OAK_PLANKS());
        }
        // columnas y bustos
        foreach ([-18, -12, 12, 18] as $x) {
            for ($y = $g + 1; $y < $g + self::TIERS[0]; $y++) {
                yield [$x, $y, 155, V::QUARTZ_PILLAR()];
            }
            yield [$x, $g + self::TIERS[0], 155, V::CHISELED_QUARTZ()];
        }
        foreach ([-21, 21] as $x) {
            yield [$x, $g + 1, 152, V::POLISHED_GRANITE()];
            yield [$x, $g + 2, 152, BaKit::concrete(DyeColor::LIGHT_GRAY)];
        }
        foreach ([-18, -12, 12, 18] as $x) {
            yield [$x, $g + self::TIERS[0] + 1, 155, V::LANTERN()];
        }
        // boletería
        yield from BaKit::box(-22, $g + 1, 156, -19, $g + 1, 156, V::DARK_OAK_PLANKS());
        yield [-20, $g + 2, 156, V::LECTERN()];
        yield [0, $g + 20, 155, V::CHAIN()];
        yield [0, $g + 19, 155, V::GLOWSTONE()];
        foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dz]) {
            yield [$dx, $g + 19, 155 + $dz, V::GOLD()];
        }
    }

    private static function hall(int $g): \Generator {
        $top = $g + 21;
        // platea: piso de madera, filas de butacas rojas con pasillo central y laterales
        for ($x = -23; $x <= 23; $x++) {
            for ($z = 162; $z <= 184; $z++) {
                if (!self::inHall($x, $z)) {
                    continue;
                }
                yield [$x, $g, $z, V::DARK_OAK_PLANKS()];
                if ($z >= 167 && $z <= 180 && $z % 2 === 1 && abs($x) >= 2 && abs($x) <= 14
                    && self::ellipse($x, $z, 19.5, 16.5) <= 1.0) {
                    yield [$x, $g + 1, $z, BaKit::stair(V::CRIMSON_STAIRS(), Facing::NORTH)];
                }
            }
        }
        // foso de orquesta: un bloque de hondo (se sale caminando)
        for ($x = -12; $x <= 12; $x++) {
            foreach ([182, 183] as $z) {
                yield [$x, $g, $z, V::AIR()];
                yield [$x, $g - 1, $z, V::DARK_OAK_PLANKS()];
            }
        }
        foreach ([-9, -5, 5, 9] as $x) {
            yield [$x, $g, 183, V::NOTE_BLOCK()];
        }
        for ($x = -12; $x <= 12; $x++) {
            yield [$x, $g, 184, V::DARK_OAK_PLANKS()];
        }
        // cuatro pisos de palcos en herradura, con baranda de madera y frente dorado
        foreach (self::TIERS as $t) {
            $y = $g + $t;
            for ($x = -23; $x <= 23; $x++) {
                for ($z = 162; $z <= 180; $z++) {
                    if (!self::inRing($x, $z)) {
                        continue;
                    }
                    $edge = false;
                    foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dz]) {
                        $nx = $x + $dx; $nz = $z + $dz;
                        if (self::inHall($nx, $nz) && !self::inRing($nx, $nz)) {
                            $edge = true;
                        }
                    }
                    yield [$x, $y, $z, $edge ? V::GOLD() : BaKit::wool(DyeColor::RED)];
                    if ($edge) {
                        yield [$x, $y + 1, $z, V::DARK_OAK_FENCE()];
                    } elseif (($x + $z) % 3 === 0) {
                        yield [$x, $y + 1, $z, BaKit::stair(V::CRIMSON_STAIRS(), self::faceInward($x, $z))];
                    }
                }
            }
            // final de cada herradura junto al escenario: cerrado con baranda
            foreach ([-1, 1] as $s) {
                for ($x = 21; $x <= 23; $x++) {
                    if (self::inRing($s * $x, 180)) {
                        yield [$s * $x, $y + 1, 180, V::DARK_OAK_FENCE()];
                    }
                }
            }
            for ($x = -23; $x <= 23; $x++) {
                if (self::inRing($x, 180)) {
                    yield [$x, $y + 1, 180, V::DARK_OAK_FENCE()];
                }
            }
            yield [0, $t < 16 ? $y + 3 : $g + 20, 163, BaKit::hanging()];
        }
        // cúpula pintada y la gran araña
        for ($x = -23; $x <= 23; $x++) {
            for ($z = 162; $z <= 184; $z++) {
                if (!self::inHall($x, $z)) {
                    continue;
                }
                $d = sqrt(($x / 1.1) ** 2 + ($z - 172) ** 2);
                $ring = (int) floor($d / 3) % 4;
                yield [$x, $top, $z, [BaKit::concrete(DyeColor::YELLOW), BaKit::concrete(DyeColor::WHITE),
                    BaKit::concrete(DyeColor::LIGHT_BLUE), BaKit::concrete(DyeColor::ORANGE)][$ring]];
            }
        }
        for ($y = $top - 3; $y < $top; $y++) {
            yield [0, $y, 172, V::CHAIN()];
        }
        yield [0, $top - 4, 172, V::GLOWSTONE()];
        foreach ([[1, 0], [-1, 0], [0, 1], [0, -1], [1, 1], [-1, -1], [1, -1], [-1, 1]] as [$dx, $dz]) {
            yield [$dx, $top - 4, 172 + $dz, V::GOLD()];
        }
        foreach ([[2, 0], [-2, 0], [0, 2], [0, -2]] as [$dx, $dz]) {
            yield [$dx, $top - 4, 172 + $dz, V::SEA_LANTERN()];
            yield [$dx, $top - 5, 172 + $dz, BaKit::hanging()];
        }
    }

    private static function faceInward(int $x, int $z): int {
        // respaldo del lado de la pared: mira hacia el centro de la sala
        $dx = $x - self::CX; $dz = $z - 172;
        if (abs($dx) > abs($dz)) {
            return $dx > 0 ? Facing::EAST : Facing::WEST;
        }
        return $dz > 0 ? Facing::SOUTH : Facing::NORTH;
    }

    private static function stage(int $g): \Generator {
        $top = $g + 27;
        // boca del escenario con marco dorado
        for ($x = -23; $x <= 23; $x++) {
            for ($y = $g + 1; $y < $top; $y++) {
                if (abs($x) >= 15 || $y >= $g + 16) {
                    yield [$x, $y, 185, abs($x) === 15 || $y === $g + 16 ? V::GOLD() : V::SMOOTH_SANDSTONE()];
                }
            }
        }
        // tablado de dos de alto, con escalones a los costados
        for ($x = -23; $x <= 23; $x++) {
            for ($z = 185; $z <= 195; $z++) {
                if ($z === 185 && abs($x) >= 15) {
                    continue;
                }
                yield [$x, $g + 1, $z, V::SPRUCE_PLANKS()];
                yield [$x, $g + 2, $z, V::SPRUCE_PLANKS()];
            }
        }
        foreach ([-1, 1] as $s) {
            yield [$s * 13, $g + 1, 184, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::SOUTH)];
            yield [$s * 14, $g + 1, 184, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::SOUTH)];
        }
        // telón rojo: cortinas a los costados y bambalina arriba, el centro abierto
        for ($x = -14; $x <= 14; $x++) {
            for ($y = $g + 3; $y <= $g + 15; $y++) {
                if (abs($x) >= 10 || $y >= $g + 13) {
                    yield [$x, $y, 186, BaKit::wool(DyeColor::RED)];
                }
            }
            yield [$x, $g + 15, 186, V::GOLD()];
        }
        // decorado de fondo: un paisaje de la pampa
        for ($x = -14; $x <= 14; $x++) {
            for ($y = $g + 3; $y <= $g + 14; $y++) {
                $c = $y <= $g + 5 ? DyeColor::GREEN : ($y <= $g + 6 ? DyeColor::LIME : DyeColor::LIGHT_BLUE);
                if ($y === $g + 12 && abs($x - 6) <= 1) {
                    $c = DyeColor::YELLOW;
                }
                yield [$x, $y, 195, BaKit::wool($c)];
            }
        }
        // utilería: un piano y un ombú de cartón
        yield [-6, $g + 3, 190, BaKit::concrete(DyeColor::BLACK)];
        yield [-5, $g + 3, 190, BaKit::concrete(DyeColor::BLACK)];
        yield [-6, $g + 4, 190, V::NOTE_BLOCK()];
        yield [-5, $g + 3, 189, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::NORTH)];
        yield from BaKit::roundTree(7, $g + 3, 192, 4, V::OAK_LOG(), V::OAK_LEAVES()->setNoDecay(true), 2);
        // luces del escenario
        for ($x = -12; $x <= 12; $x += 4) {
            for ($y = $g + 16; $y < $g + 27; $y++) {
                yield [$x, $y, 188, V::CHAIN()];
            }
            yield [$x, $g + 15, 188, V::SEA_LANTERN()];
        }
        for ($x = -12; $x <= 12; $x += 6) {
            yield [$x, $g + 3, 187, V::END_ROD()];
        }
    }
}
