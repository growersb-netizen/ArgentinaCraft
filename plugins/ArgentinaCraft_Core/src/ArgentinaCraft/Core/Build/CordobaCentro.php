<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\utils\CopperOxidation;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\math\Axis;
use pocketmine\math\Facing;

/**
 * El centro histórico de Córdoba: la Catedral y el Cabildo frente a la Plaza San Martín (con el
 * monumento ecuestre), la Iglesia de la Compañía de Jesús con su bóveda de madera, la calle Obispo
 * Trejo, el Pasaje Santa Catalina y La Cañada con sus muros de calicanto y sus tipas.
 *
 * x crece al este, z al sur. La plaza de llegada está en (0, 8). Todo se camina sin escalar:
 * los únicos lugares con agua profunda (La Cañada) tienen baranda.
 */
final class CordobaCentro {

    private static function h(int $x, int $y, int $z): int {
        return crc32("cba" . $x . "," . $y . "," . $z) % 1000;
    }

    public static function ops(int $g): \Generator {
        yield from self::streets($g);
        yield from self::plaza($g);
        yield from self::cabildo($g);
        yield from self::catedral($g);
        yield from self::compania($g);
        yield from self::canada($g);
    }

    // ------------------------------------------------------------------ calles

    private static function pave(int $x1, int $z1, int $x2, int $z2, int $g, bool $cobble = false): \Generator {
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                $r = self::h($x, 0, $z);
                $b = $cobble
                    ? ($r < 300 ? V::COBBLESTONE() : ($r < 650 ? V::STONE_BRICKS() : V::POLISHED_ANDESITE()))
                    : ($r < 120 ? V::ANDESITE() : V::POLISHED_ANDESITE());
                yield [$x, $g, $z, $b];
                for ($y = $g + 1; $y <= $g + 3; $y++) {
                    yield [$x, $y, $z, V::AIR()];
                }
            }
        }
    }

    private static function streets(int $g): \Generator {
        // de la plaza de llegada hacia el este
        yield from self::pave(-2, -3, 29, -1, $g);
        // Obispo Trejo, peatonal empedrada
        yield from self::pave(26, -61, 29, -1, $g, true);
        // 27 de Abril
        yield from self::pave(-16, -61, 52, -58, $g);
        // Independencia, entre el Cabildo y la plaza
        yield from self::pave(5, -105, 7, -58, $g);
        // Pasaje Santa Catalina, entre el Cabildo y la Catedral
        yield from self::pave(-18, -83, 4, -81, $g, true);
        // faroles
        for ($x = 2; $x <= 26; $x += 8) {
            yield from BaKit::streetLamp($x, $g + 1, -4);
        }
        for ($z = -9; $z >= -57; $z -= 8) {
            yield from BaKit::streetLamp(30, $g + 1, $z);
        }
        foreach ([-14, -6, 2, 12, 18, 34, 40] as $x) {
            yield from BaKit::streetLamp($x, $g + 1, -57);
        }
        foreach ([-96, -104] as $z) {
            yield from BaKit::streetLamp(8, $g + 1, $z);
        }
        yield from BaKit::trafficLight(25, $g + 1, -57);
        yield from BaKit::trafficLight(8, $g + 1, -57);
        // Obispo Trejo: macetas y mesas de bar estudiantil (la calle de la Universidad)
        foreach ([-10, -18, -26, -34, -42, -50] as $i => $z) {
            yield from BaKit::planter(25, $g + 1, $z, $i);
        }
        foreach ([-30, -38, -46] as $z) {
            yield from BaKit::table(31, $g + 1, $z);
            yield [31, $g + 1, $z - 1, BaKit::stair(V::SPRUCE_STAIRS(), Facing::SOUTH)];
        }
    }

    // ------------------------------------------------------------------ Plaza San Martín

    private static function plaza(int $g): \Generator {
        $cx = 23;
        $cz = -77;
        for ($x = 8; $x <= 38; $x++) {
            for ($z = -92; $z <= -62; $z++) {
                $edge = $x === 8 || $x === 38 || $z === -92 || $z === -62;
                $cross = abs($x - $cx) <= 1 || abs($z - $cz) <= 1;
                $diag = abs(abs($x - $cx) - abs($z - $cz)) <= 1;
                $b = match (true) {
                    $edge => V::SMOOTH_STONE(),
                    $cross || $diag => (($x + $z) % 2 === 0 ? V::POLISHED_ANDESITE() : V::STONE_BRICKS()),
                    default => V::GRASS(),
                };
                yield [$x, $g, $z, $b];
                for ($y = $g + 1; $y <= $g + 3; $y++) {
                    yield [$x, $y, $z, V::AIR()];
                }
                if ($b instanceof \pocketmine\block\Grass && self::h($x, 1, $z) < 60) {
                    yield [$x, $g + 1, $z, match (self::h($x, 2, $z) % 4) {
                        0 => V::RED_TULIP(), 1 => V::WHITE_TULIP(), 2 => V::ALLIUM(), default => V::POPPY(),
                    }];
                }
            }
        }
        // monumento al General San Martín: pedestal y estatua ecuestre de bronce
        yield from BaKit::box(20, $g + 1, -80, 26, $g + 1, -74, V::STONE_BRICKS());
        yield from BaKit::box(21, $g + 2, -79, 25, $g + 4, -75, V::POLISHED_ANDESITE());
        yield from BaKit::box(21, $g + 5, -79, 25, $g + 5, -75, V::STONE_BRICK_SLAB());
        foreach ([[21, -79], [25, -79], [21, -75], [25, -75]] as [$x, $z]) {
            yield [$x, $g + 2, $z, V::CHISELED_STONE_BRICKS()];
        }
        yield from self::statue($g + 5);
        // fuentes (agua al ras, con borde bajo: el que se cae sale caminando)
        foreach ([[$cx, -87], [$cx, -67]] as [$fx, $fz]) {
            yield from self::fountain($fx, $fz, $g);
        }
        // tipas y jacarandás
        foreach ([[11, -83], [17, -89], [35, -83], [29, -89], [11, -71], [17, -65], [35, -71], [29, -65]] as $i => [$x, $z]) {
            yield from $i % 2 === 0 ? self::tipa($x, $g + 1, $z) : BaKit::jacaranda($x, $g + 1, $z);
        }
        // bancos a lo largo de los caminos
        foreach ([[19, -82, Facing::EAST], [27, -82, Facing::WEST], [19, -72, Facing::EAST], [27, -72, Facing::WEST]] as [$x, $z, $f]) {
            yield from BaKit::bench($x, $g + 1, $z, false, $f);
        }
        foreach ([[14, -79, Facing::NORTH], [32, -79, Facing::NORTH], [14, -75, Facing::SOUTH], [32, -75, Facing::SOUTH]] as [$x, $z, $f]) {
            yield from BaKit::bench($x, $g + 1, $z, true, $f);
        }
        foreach ([[9, -91], [37, -91], [9, -63], [37, -63]] as $i => [$x, $z]) {
            yield from BaKit::planter($x, $g + 1, $z, $i);
        }
        yield from BaKit::flagpole(36, $g + 1, -64, 8);
        // tablado del cuarteto
        yield from BaKit::box(15, $g + 1, -74, 18, $g + 1, -70, BaKit::topSlab(V::SPRUCE_SLAB()));
        foreach ([[15, -74], [15, -70]] as [$x, $z]) {
            yield [$x, $g + 2, $z, V::NOTE_BLOCK()];
            yield [$x, $g + 3, $z, V::JUKEBOX()];
        }
        foreach ([16, 17] as $x) {
            yield [$x, $g + 4, -75, BaKit::wool(DyeColor::RED)];
            yield [$x, $g + 4, -69, BaKit::wool(DyeColor::WHITE)];
        }
        // faroles de la plaza
        foreach ([[12, -66], [34, -66], [12, -88], [34, -88], [23, -91], [23, -63], [9, -77], [37, -77]] as [$x, $z]) {
            yield [$x, $g + 1, $z, V::POLISHED_BLACKSTONE_WALL()];
            yield [$x, $g + 2, $z, V::POLISHED_BLACKSTONE_WALL()];
            yield [$x, $g + 3, $z, V::LANTERN()];
        }
    }

    /** San Martín a caballo, mirando al este, señalando con el brazo. */
    private static function statue(int $y0): \Generator {
        $b = static fn(): Block => V::COPPER()->setOxidation(CopperOxidation::WEATHERED);
        $z = -77;
        // patas (la de adelante levantada)
        foreach ([[21, -78], [21, -76], [24, -78]] as [$x, $zz]) {
            yield [$x, $y0 + 1, $zz, V::COPPER()->setOxidation(CopperOxidation::OXIDIZED)];
            yield [$x, $y0 + 2, $zz, V::COPPER()->setOxidation(CopperOxidation::OXIDIZED)];
        }
        yield [24, $y0 + 2, -76, $b()];
        yield [25, $y0 + 3, -76, $b()];
        // cuerpo
        yield from BaKit::box(21, $y0 + 3, -78, 24, $y0 + 4, -76, $b());
        yield [20, $y0 + 3, $z, $b()];
        yield [20, $y0 + 2, $z, V::CUT_COPPER_SLAB()->setOxidation(CopperOxidation::WEATHERED)];
        // cuello y cabeza
        yield [25, $y0 + 4, $z, $b()];
        yield [25, $y0 + 5, $z, $b()];
        yield [26, $y0 + 5, $z, $b()];
        yield [26, $y0 + 6, $z, $b()];
        yield [27, $y0 + 5, $z, V::CUT_COPPER_SLAB()->setOxidation(CopperOxidation::WEATHERED)];
        // jinete y brazo señalando
        yield [22, $y0 + 5, $z, $b()];
        yield [22, $y0 + 6, $z, $b()];
        yield [22, $y0 + 7, $z, $b()];
        yield [22, $y0 + 8, $z, V::CUT_COPPER()->setOxidation(CopperOxidation::WEATHERED)];
        yield [23, $y0 + 7, $z, $b()];
        yield [24, $y0 + 7, $z, V::CUT_COPPER_SLAB()->setOxidation(CopperOxidation::WEATHERED)];
        foreach ([-78, -76] as $zz) {
            yield [22, $y0 + 5, $zz, V::CUT_COPPER_STAIRS()->setOxidation(CopperOxidation::WEATHERED)->setFacing(Facing::EAST)];
        }
    }

    private static function fountain(int $fx, int $fz, int $g): \Generator {
        for ($dx = -3; $dx <= 3; $dx++) {
            for ($dz = -3; $dz <= 3; $dz++) {
                $d2 = $dx * $dx + $dz * $dz;
                if ($d2 <= 5) {
                    yield [$fx + $dx, $g, $fz + $dz, V::WATER()];
                    yield [$fx + $dx, $g - 1, $fz + $dz, V::PRISMARINE_BRICKS()];
                } elseif ($d2 <= 10) {
                    yield [$fx + $dx, $g, $fz + $dz, V::SMOOTH_STONE()];
                }
            }
        }
        yield [$fx, $g, $fz, V::STONE_BRICKS()];
        yield [$fx, $g + 1, $fz, V::STONE_BRICK_WALL()];
        yield [$fx, $g + 2, $fz, V::CHISELED_STONE_BRICKS()];
        yield [$fx, $g + 3, $fz, V::SEA_LANTERN()];
    }

    /** Tipa: tronco claro y copa ancha con flores amarillas. */
    private static function tipa(int $x, int $y, int $z): \Generator {
        yield from BaKit::roundTree($x, $y, $z, 5, V::OAK_LOG(), V::OAK_LEAVES()->setNoDecay(true), 3);
        foreach ([[2, 0], [-2, 1], [0, 2], [1, -2]] as [$a, $b]) {
            yield [$x + $a, $y + 5, $z + $b, V::FLOWERING_AZALEA_LEAVES()->setNoDecay(true)];
        }
    }

    // ------------------------------------------------------------------ Cabildo

    private static function cabildo(int $g): \Generator {
        $white = V::SMOOTH_QUARTZ();
        $trim = V::QUARTZ_PILLAR();
        // núcleo en forma de anillo alrededor del patio
        for ($x = -14; $x <= 1; $x++) {
            for ($z = -80; $z <= -62; $z++) {
                $outer = $x === -14 || $x === 1 || $z === -80 || $z === -62;
                $patio = $x >= -9 && $x <= -3 && $z >= -75 && $z <= -67;
                $patioWall = !$patio && $x >= -10 && $x <= -2 && $z >= -76 && $z <= -66;
                yield [$x, $g, $z, $patio ? V::GRASS() : (($x + $z) % 2 === 0 ? V::POLISHED_DEEPSLATE() : V::SMOOTH_QUARTZ())];
                for ($y = $g + 1; $y <= $g + 12; $y++) {
                    $floor2 = $y === $g + 6;
                    $roof = $y === $g + 12;
                    if ($patio) {
                        $b = V::AIR();
                    } elseif ($outer || $patioWall) {
                        $win = $outer && $y !== $g + 6 && $y < $g + 12 && (in_array($y, [$g + 3, $g + 4, $g + 8, $g + 9], true))
                            && ((($x === -14 || $x === 1) && $z % 3 === 0) || (($z === -80 || $z === -62) && $x % 3 === 0));
                        $b = $win ? V::GLASS_PANE() : ($y === $g + 5 || $y === $g + 11 ? $trim : $white);
                    } elseif ($floor2 || $roof) {
                        $b = $floor2 ? V::DARK_OAK_PLANKS() : $white;
                    } else {
                        $b = V::AIR();
                    }
                    yield [$x, $y, $z, $b];
                }
                // parapeto
                if (!$patio && ($outer || $patioWall)) {
                    yield [$x, $g + 13, $z, ($x + $z) % 2 === 0 ? V::QUARTZ_SLAB() : V::AIR()];
                }
            }
        }
        // arcos del patio en planta baja y alta
        foreach ([-71, -68, -74] as $z) {
            foreach ([-10, -2] as $x) {
                yield from self::archOpening($x, $z, $g + 1, false);
                yield from self::archOpening($x, $z, $g + 7, true);
            }
        }
        foreach ([-8, -6, -4] as $x) {
            foreach ([-76, -66] as $z) {
                yield from self::archOpening($x, $z, $g + 1, false);
                yield from self::archOpening($x, $z, $g + 7, true);
            }
        }
        // puerta principal hacia la plaza
        yield from BaKit::air(1, $g + 1, -72, 1, $g + 4, -70);
        yield [1, $g + 5, -71, V::CHISELED_QUARTZ()];
        // recova: arcada de dos pisos sobre la vereda (x 2..4)
        for ($z = -80; $z <= -62; $z++) {
            $col = ($z + 80) % 3 === 0;
            yield [2, $g, $z, V::POLISHED_ANDESITE()];
            yield [3, $g, $z, V::POLISHED_ANDESITE()];
            yield [4, $g, $z, $col ? V::SMOOTH_QUARTZ() : V::POLISHED_ANDESITE()];
            for ($y = $g + 1; $y <= $g + 10; $y++) {
                $arcTop = $y === $g + 4 || $y === $g + 9;
                $slab = $y === $g + 5 || $y === $g + 6 || $y === $g + 10;
                if ($col && !$slab) {
                    yield [4, $y, $z, $y === $g + 4 || $y === $g + 9 ? $trim : V::QUARTZ_PILLAR()];
                } elseif ($arcTop) {
                    yield [4, $y, $z, BaKit::stair(V::QUARTZ_STAIRS(), ($z + 80) % 3 === 1 ? Facing::SOUTH : Facing::NORTH, true)];
                } elseif ($slab) {
                    yield [4, $y, $z, $y === $g + 10 ? $white : ($y === $g + 5 ? $white : V::DARK_OAK_PLANKS())];
                } else {
                    yield [4, $y, $z, V::AIR()];
                }
                foreach ([2, 3] as $x) {
                    yield [$x, $y, $z, $slab ? ($y === $g + 6 ? V::DARK_OAK_PLANKS() : $white) : V::AIR()];
                }
            }
            yield [4, $g + 7, $z, $col ? V::QUARTZ_PILLAR() : V::IRON_BARS()];
            yield [4, $g + 11, $z, $z % 2 === 0 ? V::QUARTZ_SLAB() : V::AIR()];
        }
        // del primer piso a la galería de arriba se pasa por el frente
        foreach ([-75, -67] as $z) {
            yield from BaKit::air(1, $g + 7, $z, 1, $g + 9, $z);
        }
        // faroles bajo la recova
        foreach ([-78, -72, -66] as $z) {
            yield [3, $g + 4, $z, BaKit::hanging()];
            yield [3, $g + 9, $z, BaKit::hanging()];
        }
        // escalera a la planta alta (rincón noroeste)
        yield from BaKit::flight(-13, $g + 1, -79, 1, 0, 5, 1, 0, 1, V::DARK_OAK_STAIRS(), V::DARK_OAK_PLANKS());
        // patio: aljibe y naranjos
        yield from self::aljibe(-6, -71, $g);
        foreach ([[-8, -74], [-4, -74], [-8, -68], [-4, -68]] as [$x, $z]) {
            yield from BaKit::roundTree($x, $g + 1, $z, 2, V::OAK_LOG(), V::FLOWERING_AZALEA_LEAVES()->setNoDecay(true), 1);
        }
        for ($z = -75; $z <= -67; $z++) {
            yield [-6, $g, $z, V::GRASS_PATH()];
        }
        // sala capitular (planta alta, lado oeste): estrado, escaños y la bandera
        yield from BaKit::box(-13, $g + 7, -74, -13, $g + 7, -68, BaKit::topSlab(V::DARK_OAK_SLAB()));
        foreach ([-73, -71, -69] as $z) {
            yield [-11, $g + 7, $z, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::WEST)];
        }
        yield [-13, $g + 8, -71, V::LECTERN()->setFacing(Facing::EAST)];
        yield from BaKit::flag(static fn(int $dx, int $dy): array => [-14, $g + 8 + $dy, -77 + $dx], 3);
        foreach ([[-12, -64], [-4, -64], [-12, -78], [-4, -78], [-1, -71]] as [$x, $z]) {
            yield [$x, $g + 5, $z, BaKit::hanging()];
            yield [$x, $g + 11, $z, BaKit::hanging()];
        }
        // planta baja: museo con vitrinas
        foreach ([[-13, -64], [-13, -66], [0, -64], [0, -78]] as [$x, $z]) {
            yield [$x, $g + 1, $z, V::BOOKSHELF()];
            yield [$x, $g + 2, $z, V::GLASS()];
        }
        yield from BaKit::painting(static fn(int $dx, int $dy): array => [-14, $g + 2 + $dy, -70 + $dx], DyeColor::BROWN, DyeColor::YELLOW);
    }

    /** Hueco de 1 de ancho y 3 de alto en una pared; arriba, con baranda (balcón al patio). */
    private static function archOpening(int $x, int $z, int $y, bool $balcony): \Generator {
        for ($k = 0; $k < 3; $k++) {
            yield [$x, $y + $k, $z, $balcony && $k === 0 ? V::DARK_OAK_FENCE() : V::AIR()];
        }
    }

    private static function aljibe(int $x, int $z, int $g): \Generator {
        foreach ([[-1, -1], [0, -1], [1, -1], [-1, 0], [1, 0], [-1, 1], [0, 1], [1, 1]] as [$a, $b]) {
            yield [$x + $a, $g + 1, $z + $b, V::STONE_BRICKS()];
        }
        yield [$x, $g + 1, $z, V::WATER_CAULDRON()];
        foreach ([[-1, 0], [1, 0]] as [$a]) {
            yield [$x + $a, $g + 2, $z, V::DARK_OAK_FENCE()];
            yield [$x + $a, $g + 3, $z, V::DARK_OAK_FENCE()];
        }
        yield from BaKit::box($x - 1, $g + 4, $z, $x + 1, $g + 4, $z, V::DARK_OAK_SLAB());
        yield [$x, $g + 3, $z, V::CHAIN()];
    }

    // ------------------------------------------------------------------ Catedral

    private static function catedral(int $g): \Generator {
        $stone = V::SMOOTH_SANDSTONE();
        $cut = V::CUT_SANDSTONE();
        $floor = static fn(int $x, int $z): Block => ($x + $z) % 2 === 0 ? V::SMOOTH_QUARTZ() : V::POLISHED_BASALT();

        // nave (de oeste a este) y crucero
        $inNave = static fn(int $x, int $z): bool => $x >= -18 && $x <= 0 && $z >= -98 && $z <= -90;
        $inTransept = static fn(int $x, int $z): bool => $x >= -12 && $x <= -6 && $z >= -103 && $z <= -85;
        for ($x = -18; $x <= 0; $x++) {
            for ($z = -103; $z <= -85; $z++) {
                if (!$inNave($x, $z) && !$inTransept($x, $z)) {
                    continue;
                }
                $edge = !($inNave($x - 1, $z) || $inTransept($x - 1, $z)) || !($inNave($x + 1, $z) || $inTransept($x + 1, $z))
                    || !($inNave($x, $z - 1) || $inTransept($x, $z - 1)) || !($inNave($x, $z + 1) || $inTransept($x, $z + 1));
                yield [$x, $g, $z, $edge ? $cut : $floor($x, $z)];
                for ($y = $g + 1; $y <= $g + 12; $y++) {
                    if ($edge) {
                        $win = $y >= $g + 6 && $y <= $g + 9 && (($z === -98 || $z === -90) ? $x % 3 === 0 : (($x === -12 || $x === -6) && $z % 3 === 0));
                        yield [$x, $y, $z, $win ? self::stainedGlass($y, $x + $z) : ($y === $g + 1 ? $cut : $stone)];
                    } else {
                        yield [$x, $y, $z, $y === $g + 12 ? V::SMOOTH_QUARTZ() : V::AIR()];
                    }
                }
            }
        }
        // techo a dos aguas sobre la nave
        for ($k = 0; $k <= 4; $k++) {
            for ($x = $k === 4 ? 99 : -18; $x <= 0; $x++) {
                foreach ([-98 + $k, -90 - $k] as $i => $z) {
                    yield [$x, $g + 13 + $k, $z, BaKit::stair(V::RED_NETHER_BRICK_STAIRS(), $i === 0 ? Facing::SOUTH : Facing::NORTH)];
                }
                for ($z = -97 + $k; $z <= -91 - $k; $z++) {
                    yield [$x, $g + 13 + $k, $z, V::RED_NETHER_BRICKS()];
                }
            }
            for ($z = $k >= 3 ? 99 : -103; $z <= -85; $z++) {
                foreach ([-12 + $k, -6 - $k] as $i => $x) {
                    yield [$x, $g + 13 + $k, $z, BaKit::stair(V::RED_NETHER_BRICK_STAIRS(), $i === 0 ? Facing::EAST : Facing::WEST)];
                }
                for ($x = -11 + $k; $x <= -7 - $k; $x++) {
                    yield [$x, $g + 13 + $k, $z, V::RED_NETHER_BRICKS()];
                }
            }
        }
        yield from self::dome(-9, -94, $g);

        // fachada: dos torres y el pórtico de tres arcos entre ellas (mira a la plaza, al este)
        foreach ([-104, -88] as $tz) {
            yield from self::tower(0, $tz, $g);
        }
        for ($z = -99; $z <= -89; $z++) {
            for ($x = 1; $x <= 4; $x++) {
                yield [$x, $g, $z, V::POLISHED_ANDESITE()];
                for ($y = $g + 1; $y <= $g + 8; $y++) {
                    yield [$x, $y, $z, V::AIR()];
                }
                yield [$x, $g + 9, $z, $stone];
            }
            $col = in_array($z, [-99, -96, -92, -89], true);
            for ($y = $g + 1; $y <= $g + 8; $y++) {
                if ($col) {
                    yield [4, $y, $z, $y === $g + 1 || $y === $g + 8 ? $cut : V::SANDSTONE_WALL()];
                    yield [1, $y, $z, $y === $g + 1 || $y === $g + 8 ? $cut : V::SANDSTONE_WALL()];
                } elseif ($y >= $g + 7) {
                    yield [4, $y, $z, BaKit::stair(V::SMOOTH_SANDSTONE_STAIRS(), in_array($z, [-98, -95, -91], true) ? Facing::SOUTH : Facing::NORTH, true)];
                }
            }
            if ($z === -94) {
                yield [4, $g + 8, $z, $cut];
            }
            // frontón con rosetón
            $top = $g + 16 - (int) floor(abs($z + 94) * 0.7);
            for ($y = $g + 10; $y <= $top; $y++) {
                $rose = abs($z + 94) <= 1 && $y >= $g + 11 && $y <= $g + 13;
                yield [4, $y, $z, $rose ? ($z === -94 && $y === $g + 12 ? V::GLASS() : self::stainedGlass($y, $z)) : ($y === $top ? $cut : $stone)];
            }
        }
        yield [4, $g + 17, -94, V::END_ROD()];
        // puertas de la nave
        yield from BaKit::air(0, $g + 1, -95, 0, $g + 5, -93);
        foreach ([-97, -91] as $z) {
            yield from BaKit::air(0, $g + 1, $z, 0, $g + 3, $z);
        }
        foreach ([-95, -93] as $z) {
            yield [1, $g + 6, $z, BaKit::hanging()];
        }

        // adentro: bancos, alfombra, altar mayor dorado, púlpito y arañas
        for ($x = -1; $x >= -14; $x--) {
            yield [$x, $g + 1, -94, BaKit::carpet(DyeColor::RED)];
        }
        foreach ([-2, -4, -13] as $x) {
            foreach ([-97, -96, -95, -93, -92, -91] as $z) {
                yield [$x, $g + 1, $z, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::WEST)];
            }
        }
        yield from BaKit::box(-17, $g + 1, -97, -15, $g + 1, -91, BaKit::topSlab(V::SMOOTH_QUARTZ_SLAB()));
        yield from BaKit::box(-17, $g + 2, -95, -17, $g + 2, -93, V::GOLD());
        yield [-16, $g + 2, -94, V::CANDLE()->setLit(true)];
        // retablo dorado en la pared del fondo
        for ($y = $g + 2; $y <= $g + 10; $y++) {
            for ($z = -97; $z <= -91; $z++) {
                $c = abs($z + 94);
                $b = match (true) {
                    $c === 0 && $y >= $g + 6 && $y <= $g + 8 => V::SHROOMLIGHT(),
                    $c === 3 || $y === $g + 10 => V::GOLD(),
                    ($y + $c) % 3 === 0 => V::GOLD(),
                    default => V::DARK_OAK_PLANKS(),
                };
                if ($y > $g + 10 - max(0, $c - 1)) {
                    continue;
                }
                yield [-18, $y, $z, $b];
            }
        }
        yield [-8, $g + 1, -101, V::DARK_OAK_PLANKS()];
        yield [-8, $g + 2, -101, V::LECTERN()->setFacing(Facing::SOUTH)];
        foreach ([[-3, -94], [-15, -94], [-9, -100], [-9, -88]] as [$x, $z]) {
            for ($y = $g + 9; $y <= $g + 11; $y++) {
                yield [$x, $y, $z, V::CHAIN()];
            }
            yield [$x, $g + 8, $z, BaKit::hanging()];
        }
        // capillas laterales del crucero
        foreach ([-102, -86] as $z) {
            yield [-9, $g + 1, $z, V::GOLD()];
            yield [-9, $g + 2, $z, V::CANDLE()->setLit(true)];
            yield [-10, $g + 1, $z, V::FLOWER_POT()];
        }
    }

    private static function stainedGlass(int $y, int $k): Block {
        return BaKit::pane(match (abs($y + $k) % 4) {
            0 => DyeColor::YELLOW, 1 => DyeColor::ORANGE, 2 => DyeColor::BLUE, default => DyeColor::RED,
        });
    }

    /** Cúpula del crucero: tambor con ventanas, media esfera y linterna. Adentro se ve desde abajo. */
    private static function dome(int $cx, int $cz, int $g): \Generator {
        for ($dx = -4; $dx <= 4; $dx++) {
            for ($dz = -4; $dz <= 4; $dz++) {
                $d2 = $dx * $dx + $dz * $dz;
                if ($d2 > 17) {
                    continue;
                }
                $x = $cx + $dx;
                $z = $cz + $dz;
                $rim = $d2 > 9;
                // abrir el cielorraso del crucero
                if (!$rim) {
                    yield [$x, $g + 12, $z, V::AIR()];
                }
                for ($y = $g + 13; $y <= $g + 16; $y++) {
                    $win = $rim && $y >= $g + 14 && $y <= $g + 15 && ($dx === 0 || $dz === 0);
                    yield [$x, $y, $z, $rim ? ($win ? V::GLASS_PANE() : V::SMOOTH_SANDSTONE()) : V::AIR()];
                }
                for ($k = 0; $k <= 4; $k++) {
                    $r2 = 17 - $k * $k * 1.0;
                    $y = $g + 17 + $k;
                    if ($d2 <= $r2) {
                        $shell = $d2 > $r2 - 7 || $k === 4;
                        yield [$x, $y, $z, $shell ? ($k >= 3 ? V::CUT_COPPER()->setOxidation(CopperOxidation::WEATHERED) : V::SMOOTH_SANDSTONE()) : V::AIR()];
                    }
                }
            }
        }
        yield [$cx, $g + 21, $cz, V::SEA_LANTERN()];
        foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$a, $b]) {
            yield [$cx + $a, $g + 22, $cz + $b, V::SANDSTONE_WALL()];
        }
        yield [$cx, $g + 22, $cz, V::SMOOTH_SANDSTONE()];
        yield [$cx, $g + 23, $cz, V::CUT_COPPER()->setOxidation(CopperOxidation::WEATHERED)];
        yield [$cx, $g + 24, $cz, V::END_ROD()];
        // la cúpula iluminada por dentro
        for ($y = $g + 15; $y <= $g + 19; $y++) {
            yield [$cx, $y, $cz, V::CHAIN()];
        }
        yield [$cx, $g + 14, $cz, BaKit::hanging()];
    }

    /** Torre-campanario de 5x5 con campanas, cupulín y cruz. */
    private static function tower(int $x1, int $z1, int $g): \Generator {
        $stone = V::SMOOTH_SANDSTONE();
        $cut = V::CUT_SANDSTONE();
        for ($x = $x1; $x <= $x1 + 4; $x++) {
            for ($z = $z1; $z <= $z1 + 4; $z++) {
                $edge = $x === $x1 || $x === $x1 + 4 || $z === $z1 || $z === $z1 + 4;
                $corner = ($x === $x1 || $x === $x1 + 4) && ($z === $z1 || $z === $z1 + 4);
                yield [$x, $g, $z, $cut];
                for ($y = $g + 1; $y <= $g + 16; $y++) {
                    $band = $y === $g + 9 || $y === $g + 16;
                    yield [$x, $y, $z, $edge ? ($band ? $cut : $stone) : V::AIR()];
                }
                // campanario abierto con arcos
                for ($y = $g + 17; $y <= $g + 20; $y++) {
                    $open = $edge && !$corner && $y <= $g + 19 && ($x === $x1 + 2 || $z === $z1 + 2 || $y <= $g + 18);
                    yield [$x, $y, $z, $corner || ($edge && !$open) || $y === $g + 20 ? ($y === $g + 20 ? $cut : $stone) : V::AIR()];
                }
            }
        }
        yield [$x1 + 2, $g + 16, $z1 + 2, $cut];
        yield [$x1 + 2, $g + 17, $z1 + 2, V::BELL()];
        // cupulín escalonado
        yield from BaKit::box($x1 + 1, $g + 21, $z1 + 1, $x1 + 3, $g + 21, $z1 + 3, $stone);
        yield from BaKit::box($x1 + 1, $g + 22, $z1 + 1, $x1 + 3, $g + 22, $z1 + 3, V::CUT_COPPER_SLAB()->setOxidation(CopperOxidation::WEATHERED));
        yield [$x1 + 2, $g + 22, $z1 + 2, V::CUT_COPPER()->setOxidation(CopperOxidation::WEATHERED)];
        yield [$x1 + 2, $g + 23, $z1 + 2, $cut];
        yield [$x1 + 2, $g + 24, $z1 + 2, V::IRON_BARS()];
        yield [$x1 + 2, $g + 25, $z1 + 2, V::IRON_BARS()];
        foreach ([[1, 0], [-1, 0]] as [$a]) {
            yield [$x1 + 2, $g + 25, $z1 + 2 + $a, V::IRON_BARS()];
        }
        yield [$x1 + 2, $g + 26, $z1 + 2, V::IRON_BARS()];
        // reloj en la cara de la plaza
        yield [$x1 + 4, $g + 13, $z1 + 2, V::DAYLIGHT_SENSOR()];
        foreach ([[12, 1], [14, 1], [13, 0], [13, 2]] as [$dy, $dz]) {
            yield [$x1 + 4, $g + $dy, $z1 + 1 + $dz, V::SMOOTH_QUARTZ()];
        }
    }

    // ------------------------------------------------------------------ Compañía de Jesús

    private static function compania(int $g): \Generator {
        $stone = V::STONE_BRICKS();
        $cut = V::POLISHED_ANDESITE();
        $vault = [15 => 8, 16 => 10, 17 => 11, 18 => 11, 19 => 11, 20 => 10, 21 => 8];
        yield from self::pave(12, -19, 25, -14, $g, true);
        for ($x = 14; $x <= 22; $x++) {
            for ($z = -44; $z <= -20; $z++) {
                $edge = $x === 14 || $x === 22 || $z === -44 || $z === -20;
                yield [$x, $g, $z, $edge ? $cut : (($x + $z) % 2 === 0 ? V::POLISHED_DEEPSLATE() : V::POLISHED_ANDESITE())];
                $ceil = $vault[$x] ?? 11;
                for ($y = $g + 1; $y <= $g + 12; $y++) {
                    if ($edge) {
                        $win = ($x === 14 || $x === 22) && $y >= $g + 5 && $y <= $g + 6 && ($z + 44) % 4 === 2;
                        yield [$x, $y, $z, $win ? V::GLASS_PANE() : ($y === $g + 1 ? $cut : $stone)];
                    } elseif ($y >= $g + $ceil) {
                        $rib = ($z + 44) % 3 === 0;
                        yield [$x, $y, $z, $y === $g + $ceil ? ($rib ? V::DARK_OAK_PLANKS() : V::SPRUCE_PLANKS()) : V::SPRUCE_PLANKS()];
                    } else {
                        yield [$x, $y, $z, V::AIR()];
                    }
                }
                // transición curva de la bóveda (casco de barco invertido)
                if (!$edge && isset($vault[$x]) && $vault[$x] < 11) {
                    $facing = $x < 18 ? Facing::EAST : Facing::WEST;
                    yield [$x, $g + $vault[$x] - 1, $z, BaKit::stair(($z + 44) % 3 === 0 ? V::DARK_OAK_STAIRS() : V::SPRUCE_STAIRS(), $facing, true)];
                }
            }
        }
        // techo a dos aguas
        for ($k = 0; $k <= 5; $k++) {
            for ($z = -44; $z <= -20; $z++) {
                foreach ([13 + $k, 23 - $k] as $i => $x) {
                    yield [$x, $g + 13 + $k, $z, BaKit::stair(V::BRICK_STAIRS(), $i === 0 ? Facing::EAST : Facing::WEST)];
                }
                for ($x = 14 + $k; $x <= 22 - $k; $x++) {
                    yield [$x, $g + 13 + $k, $z, $k === 5 ? V::BRICKS() : V::AIR()];
                }
            }
        }
        // torres a los costados de la fachada (sur)
        foreach ([12, 22] as $tx) {
            for ($x = $tx; $x <= $tx + 2; $x++) {
                for ($z = -22; $z <= -20; $z++) {
                    yield [$x, $g, $z, $cut];
                    for ($y = $g + 1; $y <= $g + 15; $y++) {
                        $belfry = $y >= $g + 13 && $y <= $g + 14 && $x === $tx + 1 && $z !== -21;
                        $inside = $x === $tx + 1 && $z === -21;
                        yield [$x, $y, $z, $belfry || ($inside && $y < $g + 15) ? V::AIR() : ($y % 4 === 0 ? $cut : $stone)];
                    }
                }
            }
            yield [$tx + 1, $g + 13, -21, V::BELL()];
            yield from BaKit::box($tx, $g + 16, -22, $tx + 2, $g + 16, -20, V::STONE_BRICK_SLAB());
            yield [$tx + 1, $g + 16, -21, V::POLISHED_ANDESITE()];
            yield [$tx + 1, $g + 17, -21, V::STONE_BRICK_WALL()];
            yield [$tx + 1, $g + 18, -21, V::LANTERN()];
        }
        // fachada: portal con arco y frontón
        for ($x = 15; $x <= 21; $x++) {
            $c = abs($x - 18);
            for ($y = $g + 13; $y <= $g + 17 - $c; $y++) {
                yield [$x, $y, -20, $stone];
            }
            yield [$x, $g + 17 - $c, -19, BaKit::stair(V::STONE_BRICK_STAIRS(), Facing::SOUTH)];
        }
        yield from BaKit::air(17, $g + 1, -20, 19, $g + 5, -20);
        yield [17, $g + 5, -20, BaKit::stair(V::STONE_BRICK_STAIRS(), Facing::EAST, true)];
        yield [19, $g + 5, -20, BaKit::stair(V::STONE_BRICK_STAIRS(), Facing::WEST, true)];
        foreach ([16, 20] as $x) {
            for ($y = $g + 1; $y <= $g + 6; $y++) {
                yield [$x, $y, -19, V::STONE_BRICK_WALL()];
            }
        }
        yield [18, $g + 8, -20, V::GLASS()];
        yield [18, $g + 10, -20, V::CHISELED_STONE_BRICKS()];
        yield [18, $g + 11, -19, V::IRON_BARS()];
        yield [18, $g + 12, -19, V::IRON_BARS()];
        // adentro: bancos mirando al altar (norte), altar y retablo de madera dorada
        for ($z = -24; $z >= -38; $z -= 2) {
            foreach ([15, 16, 17, 19, 20, 21] as $x) {
                yield [$x, $g + 1, $z, BaKit::stair(V::SPRUCE_STAIRS(), Facing::NORTH)];
            }
        }
        for ($z = -21; $z >= -40; $z--) {
            yield [18, $g + 1, $z, BaKit::carpet(DyeColor::RED)];
        }
        yield from BaKit::box(16, $g + 1, -43, 20, $g + 1, -41, BaKit::topSlab(V::SPRUCE_SLAB()));
        yield from BaKit::box(17, $g + 2, -43, 19, $g + 2, -43, V::GOLD());
        foreach ([17, 19] as $x) {
            yield [$x, $g + 3, -43, V::CANDLE()->setLit(true)];
        }
        for ($y = $g + 2; $y <= $g + 9; $y++) {
            for ($x = 15; $x <= 21; $x++) {
                $c = abs($x - 18);
                if ($y > $g + 9 - $c) {
                    continue;
                }
                yield [$x, $y, -44, $c === 0 && $y >= $g + 5 && $y <= $g + 7 ? V::SHROOMLIGHT() : (($y + $c) % 2 === 0 ? V::GOLD() : V::DARK_OAK_PLANKS())];
            }
        }
        foreach ([-26, -32, -38] as $z) {
            yield [18, $g + 10, $z, V::CHAIN()];
            yield [18, $g + 9, $z, BaKit::hanging()];
        }
        // plazoleta frente a la iglesia, que llega hasta Obispo Trejo
        foreach ([[13, -15], [24, -15]] as [$x, $z]) {
            yield from BaKit::streetLamp($x, $g + 1, $z);
        }
        yield from BaKit::bench(14, $g + 1, -17, false, Facing::EAST);
        yield from BaKit::bench(23, $g + 1, -17, false, Facing::WEST);
        // por el oeste se une con la vieja Manzana Jesuítica
        yield from self::pave(9, -19, 11, -16, $g, true);
    }

    // ------------------------------------------------------------------ La Cañada

    private static function canada(int $g): \Generator {
        $bridges = [[-102, -98], [-82, -78], [-62, -57]];
        $onBridge = static function (int $z) use ($bridges): bool {
            foreach ($bridges as [$a, $b]) {
                if ($z >= $a && $z <= $b) {
                    return true;
                }
            }
            return false;
        };
        for ($z = -122; $z <= -40; $z++) {
            $bridge = $onBridge($z);
            for ($x = 42; $x <= 52; $x++) {
                $water = $x >= 46 && $x <= 48;
                $wall = $x === 45 || $x === 49;
                $walk = $x === 43 || $x === 44 || $x === 50 || $x === 51;
                if ($water) {
                    yield [$x, $g - 2, $z, V::STONE()];
                    yield [$x, $g - 1, $z, V::WATER()];
                    yield [$x, $g, $z, V::WATER()];
                } elseif ($wall) {
                    // calicanto: piedra bola con argamasa
                    $r = self::h($x, 1, $z);
                    yield [$x, $g - 1, $z, $r < 400 ? V::COBBLESTONE() : ($r < 700 ? V::MOSSY_COBBLESTONE() : V::GRANITE())];
                    yield [$x, $g, $z, $r < 500 ? V::COBBLESTONE() : V::POLISHED_GRANITE()];
                } elseif ($walk) {
                    yield [$x, $g, $z, ($z % 2 === 0) ? V::SMOOTH_STONE() : V::POLISHED_ANDESITE()];
                } else {
                    yield [$x, $g, $z, V::GRASS()];
                }
                for ($y = $g + 1; $y <= $g + 3; $y++) {
                    yield [$x, $y, $z, V::AIR()];
                }
                if ($bridge && $x >= 44 && $x <= 50) {
                    yield [$x, $g + 1, $z, $x === 44 || $x === 50 ? V::STONE_BRICK_SLAB() : V::STONE_BRICKS()];
                } elseif ($wall) {
                    yield [$x, $g + 1, $z, V::COBBLESTONE_WALL()];
                }
            }
            if ($z % 7 === 0 && !$bridge) {
                yield from ($z % 14 === 0 ? self::tipa(42, $g + 1, $z) : BaKit::jacaranda(52, $g + 1, $z));
            }
            if (abs($z) % 10 === 5 && !$bridge) {
                yield from BaKit::streetLamp(abs($z) % 20 === 5 ? 43 : 51, $g + 1, $z);
            }
        }
        // barandas de los puentes
        foreach ($bridges as [$a, $b]) {
            foreach ([$a, $b] as $z) {
                for ($x = 45; $x <= 49; $x++) {
                    yield [$x, $g + 2, $z, V::STONE_BRICK_WALL()];
                }
                yield [45, $g + 3, $z, V::LANTERN()];
                yield [49, $g + 3, $z, V::LANTERN()];
            }
        }
    }
}
