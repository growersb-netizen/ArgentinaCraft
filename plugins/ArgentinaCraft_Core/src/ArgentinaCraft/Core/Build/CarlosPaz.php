<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\math\Axis;
use pocketmine\math\Facing;

/**
 * Villa Carlos Paz y el lago San Roque: la costanera con puestos de alfajores y helados,
 * el famoso Reloj Cucú (con agujas que marcan la hora argentina y un pájaro que sale cada 5 minutos)
 * y el dique San Roque con el río Suquía que sale de él.
 *
 * El lago (ya existente) es un disco de radio 20 en (60, 60). x crece al este, z al sur.
 */
final class CarlosPaz {

    /** Centro de la esfera del reloj (en la pared oeste del chalet, mirando a la costanera). */
    public const CLOCK = [92, 9, 45];
    public const CLOCK_R = 4;
    public const BIRD = [92, 15, 45];

    public static function ops(int $g): \Generator {
        yield from self::costanera($g);
        yield from self::chalet($g);
        yield from self::hands($g, 10, 10);
        yield from self::bird($g, false);
        yield from self::dique($g);
    }

    // ------------------------------------------------------------------ costanera

    private static function costanera(int $g): \Generator {
        for ($x = 83; $x <= 91; $x++) {
            for ($z = 34; $z <= 86; $z++) {
                $b = match (true) {
                    $x === 83 => V::SMOOTH_STONE_SLAB(),
                    $x <= 89 => (($x + $z) % 3 === 0 ? V::SMOOTH_STONE() : V::POLISHED_DIORITE()),
                    default => V::GRASS(),
                };
                yield [$x, $g, $z, $x === 83 ? V::SMOOTH_STONE() : $b];
                for ($y = $g + 1; $y <= $g + 3; $y++) {
                    yield [$x, $y, $z, V::AIR()];
                }
            }
        }
        // baranda baja mirando al lago, con huecos para bajar a la playa
        for ($z = 34; $z <= 86; $z++) {
            if ($z % 12 >= 2) {
                yield [83, $g + 1, $z, V::BIRCH_FENCE()];
            }
        }
        for ($z = 38; $z <= 84; $z += 8) {
            yield from BaKit::streetLamp(84, $g + 1, $z);
        }
        foreach ([42, 58, 74] as $z) {
            yield from BaKit::bench(85, $g + 1, $z, false, Facing::WEST);
        }
        for ($z = 36; $z <= 86; $z += 7) {
            if ($z >= 39 && $z <= 51) {
                continue;
            }
            yield from BaKit::roundTree(91, $g + 1, $z, 4, V::BIRCH_LOG(), V::BIRCH_LEAVES()->setNoDecay(true), 2);
        }
        // puestos: alfajores y helados, con toldos a rayas
        yield from self::stall(87, 52, $g, DyeColor::BROWN, DyeColor::WHITE, V::CAKE());
        yield from self::stall(87, 64, $g, DyeColor::PINK, DyeColor::WHITE, V::QUARTZ());
        // muelle con botes a pedal (cisnes)
        for ($x = 78; $x <= 82; $x++) {
            foreach ([67, 68, 69] as $z) {
                yield [$x, $g, $z, V::SPRUCE_PLANKS()];
                yield [$x, $g + 1, $z, V::AIR()];
            }
            if ($x % 2 === 0) {
                yield [$x, $g + 1, 66, V::SPRUCE_FENCE()];
                yield [$x, $g + 1, 70, V::SPRUCE_FENCE()];
            }
        }
        foreach ([[79, 64], [76, 68]] as [$x, $z]) {
            yield [$x, $g, $z, V::QUARTZ()];
            yield [$x - 1, $g + 1, $z, V::WOOL()->setColor(DyeColor::WHITE)];
            yield [$x - 1, $g + 2, $z, V::WOOL()->setColor(DyeColor::WHITE)];
            yield [$x - 2, $g + 2, $z, V::WOOL()->setColor(DyeColor::ORANGE)];
        }
    }

    private static function stall(int $x, int $z, int $g, DyeColor $a, DyeColor $b, Block $goods): \Generator {
        // mostrador mirando a la costanera (al oeste); el puestero se para atrás, en x+1
        for ($dz = -1; $dz <= 1; $dz++) {
            yield [$x, $g + 1, $z + $dz, $dz === 0 ? V::BARREL() : V::SPRUCE_PLANKS()];
            yield [$x, $g + 2, $z + $dz, $dz === 0 ? $goods : V::SPRUCE_SLAB()];
        }
        foreach ([-2, 2] as $dz) {
            for ($y = $g + 1; $y <= $g + 3; $y++) {
                yield [$x, $y, $z + $dz, V::SPRUCE_FENCE()];
                yield [$x + 2, $y, $z + $dz, V::SPRUCE_FENCE()];
            }
        }
        for ($dx = -1; $dx <= 2; $dx++) {
            for ($dz = -2; $dz <= 2; $dz++) {
                yield [$x + $dx, $g + 4, $z + $dz, V::WOOL()->setColor((($dz + 2) % 2 === 0) ? $a : $b)];
            }
        }
    }

    // ------------------------------------------------------------------ Reloj Cucú

    /** El chalet: zócalo de piedra, paredes blancas con madera oscura y techo a dos aguas muy empinado. */
    private static function chalet(int $g): \Generator {
        $x1 = 92;
        $x2 = 102;
        $z1 = 40;
        $z2 = 50;
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                $edge = $x === $x1 || $x === $x2 || $z === $z1 || $z === $z2;
                yield [$x, $g, $z, V::SPRUCE_PLANKS()];
                for ($y = $g + 1; $y <= $g + 12; $y++) {
                    if (!$edge) {
                        yield [$x, $y, $z, V::AIR()];
                        continue;
                    }
                    $corner = ($x === $x1 || $x === $x2) && ($z === $z1 || $z === $z2);
                    $beam = $corner || $y === $g + 6 || $y === $g + 12 || ($x === $x1 || $x === $x2 ? ($z - $z1) % 5 === 0 : ($x - $x1) % 5 === 0);
                    $b = match (true) {
                        $y <= $g + 2 => (($x + $z + $y) % 3 === 0 ? V::MOSSY_COBBLESTONE() : V::COBBLESTONE()),
                        $beam => V::DARK_OAK_LOG()->setAxis($y === $g + 6 || $y === $g + 12 ? ($x === $x1 || $x === $x2 ? Axis::Z : Axis::X) : Axis::Y),
                        default => BaKit::concrete(DyeColor::WHITE),
                    };
                    yield [$x, $y, $z, $b];
                }
            }
        }
        // techo a dos aguas (cumbrera de este a oeste), con alero
        for ($k = 0; $k <= 6; $k++) {
            for ($x = $x1 - 1; $x <= $x2 + 1; $x++) {
                foreach ([$z1 - 1 + $k, $z2 + 1 - $k] as $i => $z) {
                    yield [$x, $g + 13 + $k, $z, BaKit::stair(V::DARK_OAK_STAIRS(), $i === 0 ? Facing::SOUTH : Facing::NORTH)];
                }
                if ($k === 6) {
                    yield [$x, $g + 19, 45, V::DARK_OAK_SLAB()];
                }
            }
            // hastiales (las paredes triangulares de los lados este y oeste)
            for ($z = $z1 + $k; $z <= $z2 - $k; $z++) {
                foreach ([$x1, $x2] as $x) {
                    yield [$x, $g + 13 + $k, $z, BaKit::concrete(DyeColor::WHITE)];
                }
                for ($x = $x1 + 1; $x < $x2; $x++) {
                    yield [$x, $g + 13 + $k, $z, V::AIR()];
                }
            }
        }
        // esfera del reloj
        [$cx, $cy, $cz] = self::CLOCK;
        $r = self::CLOCK_R;
        for ($dz = -$r - 1; $dz <= $r + 1; $dz++) {
            for ($dy = -$r - 1; $dy <= $r + 1; $dy++) {
                $d2 = $dz * $dz + $dy * $dy;
                if ($d2 > ($r + 1) * ($r + 1)) {
                    continue;
                }
                $rim = $d2 > $r * $r;
                yield [$cx, $g + $cy + $dy, $cz + $dz, $rim ? V::DARK_OAK_PLANKS() : V::SMOOTH_QUARTZ()];
            }
        }
        // marcas de las horas 12, 3, 6 y 9
        foreach ([[0, $r], [$r, 0], [0, -$r], [-$r, 0]] as [$dz, $dy]) {
            yield [$cx, $g + $cy + $dy, $cz - $dz, V::POLISHED_BLACKSTONE()];
        }
        // puertita del cucú, con techito
        [$bx, $by, $bz] = self::BIRD;
        yield [$bx, $g + $by + 1, $bz, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::EAST)];
        foreach ([-1, 1] as $dz) {
            yield [$bx, $g + $by, $bz + $dz, V::DARK_OAK_LOG()];
            yield [$bx - 1, $g + $by + 1, $bz + $dz, BaKit::stair(V::DARK_OAK_STAIRS(), $dz < 0 ? Facing::SOUTH : Facing::NORTH)];
        }
        // las pesas con forma de piña, colgando de cadenas
        foreach ([43, 47] as $z) {
            for ($y = $g + 3; $y <= $g + 4; $y++) {
                yield [91, $y, $z, V::CHAIN()];
            }
            yield [91, $g + 2, $z, V::SPRUCE_LOG()];
            yield [91, $g + 1, $z, V::AIR()];
        }
        // puerta, ventanas con postigos y macetas
        yield from BaKit::air($x1, $g + 1, 44, $x1, $g + 3, 46);
        foreach ([41, 49] as $z) {
            yield [$x1 - 1, $g + 1, $z, V::SPRUCE_SLAB()];
            yield [$x1 - 1, $g + 2, $z, V::FLOWERING_AZALEA()];
        }
        foreach ([[$x1 + 2, $z1], [$x1 + 7, $z1], [$x1 + 2, $z2], [$x1 + 7, $z2]] as [$x, $z]) {
            yield [$x, $g + 4, $z, V::GLASS_PANE()];
            yield [$x, $g + 9, $z, V::GLASS_PANE()];
        }
        // adentro: tienda de relojes y recuerdos
        yield from BaKit::box($x1 + 1, $g + 1, $z1 + 1, $x1 + 1, $g + 1, $z1 + 3, V::BOOKSHELF());
        yield from BaKit::box($x2 - 1, $g + 1, $z1 + 2, $x2 - 1, $g + 1, $z2 - 2, V::SPRUCE_PLANKS());
        for ($z = $z1 + 2; $z <= $z2 - 2; $z += 2) {
            yield [$x2 - 1, $g + 2, $z, V::DAYLIGHT_SENSOR()];
        }
        for ($y = $g + 9; $y <= $g + 11; $y++) {
            yield [97, $y, 45, V::CHAIN()];
        }
        yield [97, $g + 8, 45, BaKit::hanging()];
    }

    /**
     * Las agujas a las $h:$m. Borra las viejas (círculo interior) y dibuja horario (2) y minutero (3).
     * La esfera está en un plano vertical: z va de izquierda (sur) a derecha (norte) mirándola desde el oeste.
     */
    public static function hands(int $g, int $h, int $m): \Generator {
        [$cx, $cy, $cz] = self::CLOCK;
        $x = $cx - 1;
        for ($dz = -3; $dz <= 3; $dz++) {
            for ($dy = -3; $dy <= 3; $dy++) {
                yield [$x, $g + $cy + $dy, $cz + $dz, V::AIR()];
            }
        }
        $cells = [];
        foreach ([[(($h % 12) + $m / 60) / 12, 2, V::POLISHED_BLACKSTONE_WALL()], [$m / 60, 3, V::POLISHED_BLACKSTONE()]] as [$frac, $len, $b]) {
            $a = $frac * 2 * M_PI;
            for ($i = 1; $i <= $len; $i++) {
                // mirando desde el oeste, las agujas giran: arriba (12), hacia el norte (-z) = las 3
                $dz = (int) round(-sin($a) * $i);
                $dy = (int) round(cos($a) * $i);
                $cells[$dz . "," . $dy] = [$x, $g + $cy + $dy, $cz + $dz, $b];
            }
        }
        foreach ($cells as $c) {
            yield $c;
        }
        yield [$x, $g + $cy, $cz, V::GOLD()];
    }

    /** El pájaro: afuera (asomado) o adentro (puertita cerrada). */
    public static function bird(int $g, bool $out): \Generator {
        [$bx, $by, $bz] = self::BIRD;
        if ($out) {
            yield [$bx, $g + $by, $bz, V::AIR()];
            yield [$bx - 1, $g + $by, $bz, V::WOOL()->setColor(DyeColor::YELLOW)];
            yield [$bx - 2, $g + $by, $bz, V::WOOL()->setColor(DyeColor::ORANGE)];
        } else {
            yield [$bx, $g + $by, $bz, V::DARK_OAK_PLANKS()];
            yield [$bx - 1, $g + $by, $bz, V::AIR()];
            yield [$bx - 2, $g + $by, $bz, V::AIR()];
        }
    }

    // ------------------------------------------------------------------ dique San Roque

    private static function dique(int $g): \Generator {
        // el murallón: 3 de ancho, con paseo arriba (z = 85) y barandas a los dos lados
        for ($x = 46; $x <= 74; $x++) {
            foreach ([84, 85, 86] as $z) {
                for ($y = $g - 1; $y <= $g + 5; $y++) {
                    yield [$x, $y, $z, ($y + $x) % 4 === 0 ? V::STONE_BRICKS() : V::SMOOTH_STONE()];
                }
                yield [$x, $g + 6, $z, V::POLISHED_ANDESITE()];
                yield [$x, $g + 7, $z, $z === 85 ? V::AIR() : V::IRON_BARS()];
                yield [$x, $g + 8, $z, V::AIR()];
            }
            // agua embalsada contra el murallón
            if ($x >= 48 && $x <= 72) {
                foreach ([81, 82, 83] as $z) {
                    yield [$x, $g, $z, V::WATER()];
                }
            }
        }
        // en los dos extremos, una escalera para subir al paseo de arriba
        foreach ([45, 75] as $sx) {
            for ($k = 0; $k < 6; $k++) {
                $z = 92 - $k;
                for ($u = 0; $u < $k; $u++) {
                    yield [$sx, $g + 1 + $u, $z, V::STONE_BRICKS()];
                }
                yield [$sx, $g + 1 + $k, $z, BaKit::stair(V::STONE_BRICK_STAIRS(), Facing::NORTH)];
                for ($u = 1; $u <= 3; $u++) {
                    yield [$sx, $g + 1 + $k + $u, $z, V::AIR()];
                }
            }
            foreach ([84, 85, 86] as $z) {
                for ($y = $g + 1; $y <= $g + 5; $y++) {
                    yield [$sx, $y, $z, V::STONE_BRICKS()];
                }
                yield [$sx, $g + 6, $z, V::POLISHED_ANDESITE()];
                for ($y = $g + 7; $y <= $g + 9; $y++) {
                    yield [$sx, $y, $z, V::AIR()];
                }
            }
            yield [$sx, $g + 7, 84, V::IRON_BARS()];
        }
        foreach ([[47, 86], [73, 86], [60, 84]] as [$x, $z]) {
            yield [$x, $g + 7, $z, V::ANDESITE_WALL()];
            yield [$x, $g + 8, $z, V::LANTERN()];
        }
        // el río Suquía saliendo del dique, con barrancas y un puentecito
        for ($z = 87; $z <= 100; $z++) {
            for ($x = 57; $x <= 63; $x++) {
                if ($x >= 59 && $x <= 61) {
                    yield [$x, $g - 1, $z, V::GRAVEL()];
                    yield [$x, $g, $z, V::WATER()];
                } else {
                    yield [$x, $g, $z, ($x + $z) % 3 === 0 ? V::MOSSY_COBBLESTONE() : V::GRASS()];
                    if (($x + $z) % 5 === 0) {
                        yield [$x, $g + 1, $z, V::FERN()];
                    }
                }
            }
        }
        foreach ([58, 59, 60, 61, 62] as $x) {
            yield [$x, $g + 1, 95, V::SPRUCE_SLAB()];
        }
    }
}
