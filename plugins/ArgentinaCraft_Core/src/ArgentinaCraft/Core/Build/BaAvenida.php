<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\math\Facing;

/**
 * Avenida 9 de Julio completa: carriles, sendas peatonales, semáforos, cantero central con
 * jacarandás y lapachos, paradas del Metrobus, el Obelisco por dentro con mirador, y los
 * catorce edificios de la avenida con local temático en planta baja, pisos amueblados,
 * escalera hasta una terraza con barandas, tanque de agua y antena.
 * Las veredas x 17..20 no se tocan (circuito y luces de noche) y tampoco la calle Corrientes (z 105..109).
 */
final class BaAvenida {

    public const Z1 = 21;
    public const Z2 = 140;
    public const CROSSWALKS = [38, 55, 72, 123];
    public const SHELTERS = [47, 81, 116];
    public const OBELISCO_Z = 96;

    /** Nombres de los locales de planta baja, en el orden de los edificios. */
    public const SHOPS = [
        "Café de la Avenida", "Librería del Ateneo", "Pizzería del Centro", "Heladería Cadore",
        "Farmacia La Estrella", "Juguetería El Trencito", "Confitería del Obelisco", "Disquería Tango",
        "Parrilla El Ombú", "Banco Nación", "Museo del Fútbol", "Cine Gaumont",
        "Florería Las Violetas", "Kiosco 24 horas",
    ];

    public static function ops(int $g): \Generator {
        yield from self::median($g);
        yield from self::road($g);
        yield from self::obelisco($g);
        $i = 0;
        for ($z = 24; $z <= 128; $z += 17) {
            foreach ([-1, 1] as $side) {
                yield from self::building($i, $side, $z, $g);
                $i++;
            }
        }
    }

    private static function inCorrientes(int $z): bool {
        return $z >= 105 && $z <= 109;
    }

    // ───────────────────────────── calzada ─────────────────────────────

    private static function road(int $g): \Generator {
        $asphalt = BaKit::concrete(DyeColor::GRAY);
        $white = BaKit::concrete(DyeColor::WHITE);
        $yellow = BaKit::concrete(DyeColor::YELLOW);
        for ($z = self::Z1; $z <= self::Z2; $z++) {
            if (self::inCorrientes($z)) {
                continue;
            }
            $cross = false;
            foreach (self::CROSSWALKS as $c) {
                if ($z >= $c && $z <= $c + 2) {
                    $cross = true;
                }
            }
            foreach ([-1, 1] as $s) {
                for ($k = 3; $k <= 16; $k++) {
                    $x = $s * $k;
                    if ($cross) {
                        $b = $k % 2 === 0 ? $white : $asphalt;
                    } elseif ($k === 3) {
                        $b = $yellow;                                    // borde junto al cantero
                    } elseif (($k === 7 || $k === 12) && $z % 4 < 2) {
                        $b = $white;                                     // líneas de carril
                    } elseif ($k === 16) {
                        $b = V::SMOOTH_STONE();                          // cordón
                    } else {
                        $b = $asphalt;
                    }
                    yield [$x, $g, $z, $b];
                }
            }
        }
        // franja entre la vereda y los edificios (x = ±21), y limpiar los escalones viejos
        for ($z = self::Z1; $z <= self::Z2; $z++) {
            if (self::inCorrientes($z)) {
                continue;
            }
            foreach ([-21, 21] as $x) {
                yield [$x, $g, $z, V::STONE_BRICKS()];
            }
        }
        for ($z = 24; $z <= 128; $z += 17) {
            foreach ([-1, 1] as $s) {
                yield from BaKit::air($s * 20, $g + 1, $z + 5, $s * 20, $g + 1, $z + 8);
            }
        }
        // semáforos en las esquinas de cada senda (sobre el borde de la vereda, sin tapar el paso)
        foreach (self::CROSSWALKS as $c) {
            foreach ([-17, 17] as $x) {
                yield from BaKit::trafficLight($x, $g + 1, $c + 3);
            }
            foreach ([-2, 2] as $x) {
                yield from BaKit::trafficLight($x, $g + 1, $c - 1);
            }
        }
    }

    // ───────────────────────────── cantero central y Metrobus ─────────────────────────────

    private static function median(int $g): \Generator {
        for ($z = self::Z1; $z <= self::Z2; $z++) {
            if (self::inCorrientes($z) || abs($z - self::OBELISCO_Z) <= 10) {
                continue;
            }
            $cross = false;
            foreach (self::CROSSWALKS as $c) {
                if ($z >= $c && $z <= $c + 2) {
                    $cross = true;
                }
            }
            $shelter = false;
            foreach (self::SHELTERS as $s) {
                if (abs($z - $s) <= 3) {
                    $shelter = true;
                }
            }
            yield from BaKit::air(-4, $g + 1, $z, 4, $g + 10, $z);
            for ($x = -2; $x <= 2; $x++) {
                if ($cross) {
                    yield [$x, $g, $z, abs($x) % 2 === 0 ? BaKit::concrete(DyeColor::WHITE) : V::POLISHED_ANDESITE()];
                } elseif ($shelter) {
                    yield [$x, $g, $z, abs($x) === 2 ? BaKit::concrete(DyeColor::YELLOW) : V::POLISHED_ANDESITE()];
                } else {
                    yield [$x, $g, $z, abs($x) === 2 ? V::SMOOTH_STONE() : V::GRASS()];
                    if (abs($x) <= 1 && BaKit::h($x, $g, $z) < 120) {
                        yield [$x, $g + 1, $z, [V::POPPY(), V::DANDELION(), V::TALL_GRASS()][BaKit::h($x, $g + 1, $z) % 3]];
                    }
                }
            }
        }
        // árboles alternados: jacarandá violeta y lapacho rosa, y faroles
        $n = 0;
        for ($z = 26; $z <= 136; $z += 6) {
            if (self::inCorrientes($z) || self::inCorrientes($z - 2) || self::inCorrientes($z + 2) || abs($z - self::OBELISCO_Z) <= 12) {
                continue;
            }
            $skip = false;
            foreach (self::CROSSWALKS as $c) {
                if ($z >= $c - 4 && $z <= $c + 5) {
                    $skip = true;
                }
            }
            foreach (self::SHELTERS as $s) {
                if (abs($z - $s) <= 6) {
                    $skip = true;
                }
            }
            if ($skip) {
                continue;
            }
            yield [0, $g + 1, $z, V::AIR()];
            yield from ($n % 2 === 0 ? BaKit::jacaranda(0, $g + 1, $z) : BaKit::lapacho(0, $g + 1, $z));
            yield from BaKit::streetLamp(-2, $g + 1, $z + 3);
            yield from BaKit::streetLamp(2, $g + 1, $z + 3);
            $n++;
        }
        foreach (self::SHELTERS as $s) {
            yield from self::shelter($s, $g);
        }
    }

    private static function shelter(int $cz, int $g): \Generator {
        // dos refugios, uno para cada mano, con techo, vidrio atrás, banco y cartel
        foreach ([[-1, Facing::EAST], [1, Facing::WEST]] as [$s, $face]) {
            for ($z = $cz - 3; $z <= $cz + 3; $z++) {
                yield [$s * 1, $g + 1, $z, V::GLASS_PANE()];
                yield [$s * 1, $g + 2, $z, V::GLASS_PANE()];
                if ($z === $cz - 3 || $z === $cz + 3) {
                    yield [$s * 2, $g + 1, $z, V::POLISHED_BLACKSTONE_WALL()];
                    yield [$s * 2, $g + 2, $z, V::POLISHED_BLACKSTONE_WALL()];
                    yield [$s * 2, $g + 3, $z, V::POLISHED_BLACKSTONE_WALL()];
                }
                yield [$s * 1, $g + 4, $z, V::SMOOTH_QUARTZ_SLAB()];
                yield [$s * 2, $g + 4, $z, V::SMOOTH_QUARTZ_SLAB()];
                yield [$s * 1, $g + 3, $z, $z === $cz ? V::SEA_LANTERN() : V::GLASS_PANE()];
            }
            yield [$s * 2, $g + 1, $cz - 1, BaKit::stair(V::DARK_OAK_STAIRS(), $s < 0 ? Facing::WEST : Facing::EAST)];
            yield [$s * 2, $g + 1, $cz, BaKit::stair(V::DARK_OAK_STAIRS(), $s < 0 ? Facing::WEST : Facing::EAST)];
            yield [$s * 2, $g + 1, $cz + 1, BaKit::stair(V::DARK_OAK_STAIRS(), $s < 0 ? Facing::WEST : Facing::EAST)];
        }
        // cartel del Metrobus
        yield [0, $g + 1, $cz - 3, V::POLISHED_BLACKSTONE_WALL()];
        yield [0, $g + 2, $cz - 3, V::POLISHED_BLACKSTONE_WALL()];
        yield [0, $g + 3, $cz - 3, BaKit::concrete(DyeColor::RED)];
        yield [0, $g + 4, $cz - 3, BaKit::concrete(DyeColor::YELLOW)];
        yield [0, $g + 4, $cz, V::SMOOTH_QUARTZ_SLAB()];
    }

    // ───────────────────────────── Obelisco ─────────────────────────────

    private static function obelisco(int $g): \Generator {
        $cz = self::OBELISCO_Z;
        $white = V::SMOOTH_QUARTZ();
        yield from BaKit::air(-8, $g + 1, $cz - 10, 8, $g + 50, $cz + 8);
        // plazoleta oval con pasto, canteros de flores y luces en el piso
        for ($x = -8; $x <= 8; $x++) {
            for ($z = $cz - 10; $z <= $cz + 8; $z++) {
                $e = ($x / 8.5) ** 2 + (($z - $cz + 1) / 9.5) ** 2;
                if ($e > 1.0) {
                    continue;
                }
                if ($e > 0.78) {
                    $b = V::POLISHED_DIORITE();
                } elseif ($e > 0.45) {
                    $b = V::GRASS();
                    $r = BaKit::h($x, $g, $z);
                    if ($r < 90) {
                        yield [$x, $g + 1, $z, [V::POPPY(), V::CORNFLOWER(), V::OXEYE_DAISY()][$r % 3]];
                    }
                } else {
                    $b = ($x + $z) % 2 === 0 ? V::POLISHED_ANDESITE() : V::POLISHED_DIORITE();
                }
                yield [$x, $g, $z, $b];
            }
        }
        foreach ([[-4, $cz - 4], [4, $cz - 4], [-4, $cz + 4], [4, $cz + 4]] as [$x, $z]) {
            yield [$x, $g, $z, V::SEA_LANTERN()];
        }
        yield [2, $g, $cz - 6, V::POLISHED_DIORITE()];           // apoyo del cartel del cantero
        // fuste de 5x5 hasta g+30, luego 3x3 hasta g+44, y la punta
        for ($y = $g + 1; $y <= $g + 44; $y++) {
            $half = $y <= $g + 30 ? 2 : 1;
            for ($x = -$half; $x <= $half; $x++) {
                for ($z = $cz - $half; $z <= $cz + $half; $z++) {
                    $seam = ($y - $g) % 8 === 0 && $half === 2;
                    yield [$x, $y, $z, $seam ? V::QUARTZ_BRICKS() : $white];
                }
            }
        }
        foreach ([[-1, 0], [1, 0], [0, -1], [0, 1]] as [$dx, $dz]) {
            yield [$dx, $g + 45, $cz + $dz, V::SMOOTH_QUARTZ_SLAB()];
        }
        yield [0, $g + 45, $cz, $white];
        yield [0, $g + 46, $cz, V::QUARTZ_SLAB()];
        // por dentro: puerta al sur, pozo con escalera de mano hasta el mirador
        yield from BaKit::air(0, $g + 1, $cz + 1, 0, $g + 2, $cz + 2);
        yield [0, $g + 3, $cz + 2, V::QUARTZ_PILLAR()];
        for ($y = $g + 1; $y <= $g + 43; $y++) {
            yield [0, $y, $cz, V::LADDER()->setFacing(Facing::SOUTH)];
        }
        yield [0, $g + 44, $cz, V::AIR()];
        // mirador: ventanitas a los costados y al sur (al norte está apoyada la escalera)
        foreach ([[-1, 0], [1, 0], [0, 1]] as [$dx, $dz]) {
            yield [$dx, $g + 43, $cz + $dz, V::GLASS_PANE()];
            yield [$dx, $g + 44, $cz + $dz, V::GLASS_PANE()];
        }
        // bancos alrededor
        foreach ([[-6, $cz - 1, Facing::WEST], [6, $cz - 1, Facing::EAST]] as [$x, $z, $f]) {
            yield from BaKit::bench($x, $g + 1, $z, false, $f);
        }
        foreach ([[-5, $cz - 7], [5, $cz - 7], [-5, $cz + 6], [5, $cz + 6]] as [$x, $z]) {
            yield from BaKit::streetLamp($x, $g + 1, $z);
        }
    }

    // ───────────────────────────── edificios ─────────────────────────────

    /**
     * Un edificio entre la línea de la avenida (x = ±22) y el fondo (±(22+w)), de z0 a z0+13.
     * $at(d, y, o) da las coordenadas: d hacia el fondo, o a lo largo de z.
     */
    private static function building(int $i, int $s, int $z0, int $g): \Generator {
        $h = 14 + (Structures::hash($i * 7 + 3) % 8) * 4;
        $w = 12 + (Structures::hash($i * 13 + 5) % 4) * 2;
        $n = max(3, intdiv($h, 5));
        $roof = $g + 5 * $n;
        $style = $i % 4;
        $X = static fn(int $d): int => $s * (22 + $d);
        $pal = self::palette($style, $i);
        [$wall, $trim, $win, $floorMat] = $pal;

        // limpiar todo lo viejo
        yield from BaKit::air(min($X(0), $X($w)), $g + 1, $z0, max($X(0), $X($w)), $g + 60, $z0 + 13);
        yield from BaKit::air($X(-1), $g + 1, $z0 - 1, $X(-1), $g + 12, $z0 + 14);

        for ($d = 0; $d <= $w; $d++) {
            for ($o = 0; $o <= 13; $o++) {
                $x = $X($d);
                $z = $z0 + $o;
                $front = $d === 0; $back = $d === $w; $sideW = $o === 0 || $o === 13;
                $outer = $front || $back || $sideW;
                $corner = ($front || $back) && $sideW;
                for ($k = 0; $k <= $n; $k++) {
                    $f = $g + 5 * $k;
                    yield [$x, $f, $z, $outer ? $trim : ($k === 0 ? V::POLISHED_ANDESITE() : ($k === $n ? V::SMOOTH_STONE() : $floorMat))];
                }
                if (!$outer) {
                    continue;
                }
                for ($k = 0; $k < $n; $k++) {
                    $f = $g + 5 * $k;
                    for ($y = $f + 1; $y <= $f + 4; $y++) {
                        $r = $y - $f;
                        $b = $wall;
                        if ($corner) {
                            $b = $trim;
                        } elseif ($k > 0 && ($r === 2 || $r === 3)) {
                            $isWin = ($front && $o % 3 !== 0) || ($sideW && $d % 3 !== 0 && $d < $w - 1)
                                || ($back && $o % 4 === 2);
                            if ($isWin) {
                                $b = $win;
                            } elseif ($front && $style === 1) {
                                $b = $trim;   // art decó: pilastras verticales
                            }
                        } elseif ($k > 0 && $r === 1 && $front && $o % 3 !== 0) {
                            $b = $style === 2 ? $win : $trim;      // antepecho
                        } elseif ($style === 2 && $front) {
                            $b = $o % 3 === 0 ? $trim : $win;      // torre vidriada: todo vidrio entre columnas
                        }
                        yield [$x, $y, $z, $b];
                    }
                }
                // parapeto de la terraza: muro + reja, dos de alto para que nadie se caiga
                yield [$x, $roof + 1, $z, $trim];
                yield [$x, $roof + 2, $z, V::IRON_BARS()];
            }
        }

        // planta baja: puerta ancha, vidrieras, toldo y vereda
        $awning = BaKit::wool([DyeColor::RED, DyeColor::GREEN, DyeColor::BLUE, DyeColor::ORANGE, DyeColor::BLACK, DyeColor::PURPLE, DyeColor::CYAN][$i % 7]);
        for ($o = 1; $o <= 12; $o++) {
            $z = $z0 + $o;
            if ($o >= 5 && $o <= 8) {
                yield from BaKit::air($X(0), $g + 1, $z, $X(0), $g + 3, $z);
                yield [$X(0), $g + 4, $z, $trim];
            } else {
                yield [$X(0), $g + 1, $z, $trim];
                yield [$X(0), $g + 2, $z, V::GLASS_PANE()];
                yield [$X(0), $g + 3, $z, V::GLASS_PANE()];
            }
            yield [$X(-1), $g + 4, $z, $o % 2 === 0 ? $awning : BaKit::wool(DyeColor::WHITE)];
        }
        foreach ([3, 10] as $o) {
            yield [$X(-1), $g + 3, $z0 + $o, BaKit::hanging()];
        }
        // balcones de hierro en los edificios de estilo francés y de ladrillo
        if ($style === 0 || $style === 3) {
            for ($k = 1; $k < $n; $k++) {
                $f = $g + 5 * $k;
                foreach ([[1, 2], [4, 5], [7, 8], [10, 11]] as [$oa, $ob]) {
                    foreach ([$oa, $ob] as $o) {
                        yield [$X(-1), $f + 1, $z0 + $o, $style === 0 ? V::SMOOTH_SANDSTONE_SLAB() : V::SMOOTH_STONE_SLAB()];
                        yield [$X(-1), $f + 2, $z0 + $o, V::IRON_BARS()];
                    }
                }
            }
        }

        // escalera de cada piso, en zigzag por el fondo, hasta la terraza
        $laneX = $s > 0 ? $X($w - 2) : $X($w - 1);
        for ($k = 0; $k < $n; $k++) {
            $f = $g + 5 * $k;
            if ($k % 2 === 0) {
                yield from BaKit::flight($laneX, $f + 1, $z0 + 2, 0, 1, 5, 2, 1, 0, V::OAK_STAIRS(), V::OAK_PLANKS());
            } else {
                yield from BaKit::flight($laneX, $f + 1, $z0 + 11, 0, -1, 5, 2, 1, 0, V::OAK_STAIRS(), V::OAK_PLANKS());
            }
        }
        // si la última escalera sale cerca del borde de la terraza, la baranda la rodea igual (parapeto)

        // pisos de arriba amueblados
        for ($k = 1; $k < $n; $k++) {
            $f = $g + 5 * $k;
            yield from self::upperFloor($X, $s, $z0, $f, $w, $k + $i);
        }
        // local temático de planta baja
        yield from self::shop($i, $X, $s, $z0, $g, $w);

        // terraza: tanque de agua, antena y plantas
        $tx = $X($w - 4);
        yield from self::waterTank($X(3), $roof + 1, $z0 + 3);
        for ($y = $roof + 1; $y <= $roof + 6; $y++) {
            yield [$X(2), $y, $z0 + 10, V::IRON_BARS()];
        }
        yield [$X(2), $roof + 7, $z0 + 10, V::LIGHTNING_ROD()];
        yield [$X(2), $roof + 5, $z0 + 11, V::IRON_BARS()];
        yield [$X(2), $roof + 5, $z0 + 9, V::IRON_BARS()];
        yield from BaKit::planter($tx, $roof + 1, $z0 + 12, $i);
        yield from BaKit::planter($X(5), $roof + 1, $z0 + 12, $i + 1);
        yield from BaKit::bench($X(6), $roof + 1, $z0 + 7, false, $s > 0 ? Facing::EAST : Facing::WEST);

        // remate según el estilo
        yield from self::crown($style, $X, $s, $z0, $roof);
    }

    /** @return array{Block, Block, Block, Block} pared, molduras, ventana, piso */
    private static function palette(int $style, int $i): array {
        return match ($style) {
            0 => [V::SMOOTH_SANDSTONE(), V::CUT_SANDSTONE(), V::GLASS_PANE(), V::DARK_OAK_PLANKS()],
            1 => [BaKit::concrete([DyeColor::WHITE, DyeColor::LIGHT_GRAY, DyeColor::PINK][$i % 3]), V::SMOOTH_QUARTZ(), V::GLASS_PANE(), V::BIRCH_PLANKS()],
            2 => [BaKit::pane([DyeColor::LIGHT_BLUE, DyeColor::CYAN, DyeColor::BLUE][$i % 3]), BaKit::concrete(DyeColor::GRAY), BaKit::pane([DyeColor::LIGHT_BLUE, DyeColor::CYAN, DyeColor::BLUE][$i % 3]), V::SMOOTH_STONE()],
            default => [V::BRICKS(), V::SMOOTH_QUARTZ(), V::GLASS_PANE(), V::SPRUCE_PLANKS()],
        };
    }

    private static function crown(int $style, \Closure $X, int $s, int $z0, int $roof): \Generator {
        if ($style === 0) {
            // cúpula de esquina, típica de Buenos Aires
            $cx = $X(1); $cz = $z0 + 1;
            for ($y = $roof + 1; $y <= $roof + 3; $y++) {
                foreach ([[-1, 0], [1, 0], [0, -1], [0, 1], [0, 0]] as [$dx, $dz]) {
                    yield [$cx + $dx, $y, $cz + $dz, $y === $roof + 2 && ($dx !== 0 || $dz !== 0) ? V::GLASS_PANE() : V::CUT_SANDSTONE()];
                }
            }
            foreach ([[-1, 0], [1, 0], [0, -1], [0, 1]] as [$dx, $dz]) {
                yield [$cx + $dx, $roof + 4, $cz + $dz, V::CUT_COPPER_SLAB()];
            }
            yield [$cx, $roof + 4, $cz, V::CUT_COPPER()];
            yield [$cx, $roof + 5, $cz, V::CUT_COPPER()];
            yield [$cx, $roof + 6, $cz, V::LIGHTNING_ROD()];
        } elseif ($style === 1) {
            // remate escalonado art decó con luz arriba
            for ($o = 4; $o <= 9; $o++) {
                $top = $roof + 3 + (($o === 6 || $o === 7) ? 2 : 0);
                for ($y = $roof + 1; $y <= $top; $y++) {
                    yield [$X(0), $y, $z0 + $o, V::SMOOTH_QUARTZ()];
                }
            }
            yield [$X(0), $roof + 6, $z0 + 6, V::SEA_LANTERN()];
            yield [$X(0), $roof + 6, $z0 + 7, V::SEA_LANTERN()];
        } elseif ($style === 2) {
            // torre vidriada: antena alta con luz roja
            for ($y = $roof + 1; $y <= $roof + 9; $y++) {
                yield [$X(6), $y, $z0 + 6, V::IRON_BARS()];
            }
            yield [$X(6), $roof + 10, $z0 + 6, V::REDSTONE_LAMP()->setPowered(true)];
        } else {
            // ladrillo: chimenea
            for ($y = $roof + 1; $y <= $roof + 4; $y++) {
                yield [$X(8), $y, $z0 + 12, V::BRICKS()];
            }
            yield [$X(8), $roof + 5, $z0 + 12, V::CAMPFIRE()];
        }
    }

    private static function waterTank(int $x, int $y, int $z): \Generator {
        foreach ([[0, 0], [1, 0], [0, 1], [1, 1]] as [$dx, $dz]) {
            yield [$x + $dx, $y, $z + $dz, V::SPRUCE_FENCE()];
            yield [$x + $dx, $y + 1, $z + $dz, V::SPRUCE_FENCE()];
            yield [$x + $dx, $y + 2, $z + $dz, V::SPRUCE_PLANKS()];
            yield [$x + $dx, $y + 3, $z + $dz, V::SPRUCE_PLANKS()];
            yield [$x + $dx, $y + 4, $z + $dz, V::SPRUCE_SLAB()];
        }
    }

    /** Departamento u oficina: mesa con sillas junto a la ventana, biblioteca, plantas y lámparas. */
    private static function upperFloor(\Closure $X, int $s, int $z0, int $f, int $w, int $seed): \Generator {
        $y = $f + 1;
        $office = $seed % 2 === 0;
        $rug = BaKit::carpet([DyeColor::RED, DyeColor::BLUE, DyeColor::GREEN, DyeColor::BROWN, DyeColor::PURPLE][$seed % 5]);
        for ($d = 3; $d <= 6; $d++) {
            for ($o = 4; $o <= 9; $o++) {
                yield [$X($d), $y, $z0 + $o, $rug];
            }
        }
        if ($office) {
            foreach ([3, 9] as $o) {
                yield from BaKit::box(min($X(2), $X(3)), $y, $z0 + $o, max($X(2), $X(3)), $y, $z0 + $o + 1, V::SPRUCE_PLANKS());
                yield [$X(4), $y, $z0 + $o, BaKit::stair(V::SPRUCE_STAIRS(), $s > 0 ? Facing::EAST : Facing::WEST)];
                yield [$X(2), $y + 1, $z0 + $o, V::FLOWER_POT()];
            }
            yield from BaKit::box(min($X(5), $X(7)), $y, $z0 + 1, max($X(5), $X(7)), $y + 1, $z0 + 1, V::BOOKSHELF());
        } else {
            yield from BaKit::table($X(4), $y, $z0 + 6);
            yield [$X(4), $y, $z0 + 5, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::NORTH)];
            yield [$X(4), $y, $z0 + 7, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::SOUTH)];
            yield from BaKit::box(min($X(5), $X(8)), $y, $z0 + 12, max($X(5), $X(8)), $y, $z0 + 12, V::DARK_OAK_PLANKS());
            yield [$X(6), $y + 1, $z0 + 12, V::FLOWER_POT()];
            yield [$X(2), $y, $z0 + 1, V::BARREL()];
            yield from BaKit::box(min($X(6), $X(7)), $y, $z0 + 1, max($X(6), $X(7)), $y, $z0 + 1, BaKit::wool(DyeColor::LIGHT_BLUE));
        }
        yield [$X(1), $y, $z0 + 12, V::FLOWERING_AZALEA()];
        yield [$X(4), $f + 4, $z0 + 6, BaKit::hanging()];
        if ($w >= 14) {
            yield [$X(8), $f + 4, $z0 + 9, BaKit::hanging()];
        }
    }

    /** Local de planta baja según el rubro. El mostrador deja libre el paso a la escalera del fondo. */
    private static function shop(int $i, \Closure $X, int $s, int $z0, int $g, int $w): \Generator {
        $y = $g + 1;
        $counterD = $w - 4;
        $counter = static function (Block $top) use ($X, $counterD, $z0, $y): \Generator {
            for ($o = 4; $o <= 10; $o++) {
                yield [$X($counterD), $y, $z0 + $o, V::POLISHED_ANDESITE()];
            }
        };
        yield [$X(3), $g + 4, $z0 + 4, BaKit::hanging()];
        yield [$X(3), $g + 4, $z0 + 9, BaKit::hanging()];
        switch ($i) {
            case 0: // café
                yield from $counter(V::POLISHED_ANDESITE());
                yield [$X($counterD), $y + 1, $z0 + 5, V::BREWING_STAND()];
                yield [$X($counterD), $y + 1, $z0 + 8, V::CAKE()];
                foreach ([3, 10] as $o) {
                    yield from BaKit::table($X(3), $y, $z0 + $o);
                    yield [$X(3), $y, $z0 + $o - 1, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::NORTH)];
                    yield [$X(3), $y, $z0 + $o + 1, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::SOUTH)];
                }
                break;
            case 1: // librería
                for ($d = 2; $d <= $counterD - 1; $d++) {
                    yield [$X($d), $y, $z0 + 1, V::BOOKSHELF()];
                    yield [$X($d), $y + 1, $z0 + 1, V::BOOKSHELF()];
                    yield [$X($d), $y + 2, $z0 + 1, V::BOOKSHELF()];
                    yield [$X($d), $y, $z0 + 12, V::BOOKSHELF()];
                    yield [$X($d), $y + 1, $z0 + 12, V::BOOKSHELF()];
                }
                yield [$X(4), $y, $z0 + 6, V::LECTERN()];
                yield [$X(4), $y, $z0 + 8, V::LECTERN()];
                break;
            case 2: // pizzería: horno de barro y mesas
                yield from $counter(V::POLISHED_ANDESITE());
                yield [$X($counterD + 1), $y, $z0 + 12, V::FURNACE()];
                yield [$X($counterD), $y, $z0 + 12, V::BRICKS()];
                yield [$X($counterD), $y + 1, $z0 + 12, V::BRICKS()];
                foreach ([3, 10] as $o) {
                    yield from BaKit::table($X(4), $y, $z0 + $o);
                    yield [$X(3), $y, $z0 + $o, BaKit::stair(V::OAK_STAIRS(), $s > 0 ? Facing::WEST : Facing::EAST)];
                }
                break;
            case 3: // heladería: baldes de colores en la vitrina
                foreach ([DyeColor::PINK, DyeColor::WHITE, DyeColor::BROWN, DyeColor::YELLOW, DyeColor::LIME, DyeColor::ORANGE, DyeColor::MAGENTA] as $k => $c) {
                    yield [$X($counterD), $y, $z0 + 4 + $k, V::PACKED_ICE()];
                    yield [$X($counterD), $y + 1, $z0 + 4 + $k, BaKit::carpet($c)];
                }
                yield from BaKit::table($X(3), $y, $z0 + 3);
                yield from BaKit::table($X(3), $y, $z0 + 10);
                break;
            case 4: // farmacia: cruz verde y estantes blancos
                yield from $counter(V::SMOOTH_QUARTZ());
                for ($d = 2; $d <= $counterD - 1; $d++) {
                    yield [$X($d), $y, $z0 + 12, V::SMOOTH_QUARTZ()];
                    yield [$X($d), $y + 1, $z0 + 12, V::BREWING_STAND()];
                }
                yield [$X(0), $g + 4, $z0 + 2, BaKit::concrete(DyeColor::GREEN)];
                yield [$X(0), $g + 4, $z0 + 1, BaKit::concrete(DyeColor::GREEN)];
                break;
            case 5: // juguetería
                foreach ([DyeColor::RED, DyeColor::YELLOW, DyeColor::BLUE, DyeColor::LIME, DyeColor::ORANGE] as $k => $c) {
                    yield [$X(2 + $k), $y, $z0 + 1, BaKit::wool($c)];
                    yield [$X(2 + $k), $y + 1, $z0 + 1, BaKit::wool($c === DyeColor::RED ? DyeColor::YELLOW : DyeColor::RED)];
                    yield [$X(2 + $k), $y, $z0 + 12, BaKit::concrete($c)];
                }
                yield [$X(4), $y, $z0 + 6, V::NOTE_BLOCK()];
                yield [$X(4), $y, $z0 + 8, V::JUKEBOX()];
                break;
            case 6: // confitería: tortas en el mostrador
                yield from $counter(V::POLISHED_ANDESITE());
                foreach ([5, 7, 9] as $o) {
                    yield [$X($counterD), $y + 1, $z0 + $o, V::CAKE()];
                }
                foreach ([3, 10] as $o) {
                    yield from BaKit::table($X(3), $y, $z0 + $o);
                }
                yield [$X(2), $g + 4, $z0 + 6, BaKit::hanging()];
                break;
            case 7: // disquería
                for ($d = 2; $d <= $counterD - 1; $d += 2) {
                    yield [$X($d), $y, $z0 + 1, V::JUKEBOX()];
                    yield [$X($d), $y, $z0 + 12, V::NOTE_BLOCK()];
                }
                yield from $counter(V::POLISHED_ANDESITE());
                break;
            case 8: // parrilla: parrilla de hierro y mesas largas
                yield [$X($counterD), $y, $z0 + 12, V::CAMPFIRE()];
                yield [$X($counterD), $y + 1, $z0 + 12, V::IRON_BARS()];
                yield [$X($counterD - 1), $y, $z0 + 12, V::BRICKS()];
                yield [$X($counterD + 1), $y, $z0 + 12, V::BRICKS()];
                foreach ([4, 9] as $o) {
                    yield from BaKit::box(min($X(2), $X(5)), $y, $z0 + $o, max($X(2), $X(5)), $y, $z0 + $o, V::SPRUCE_SLAB());
                }
                break;
            case 9: // banco: mostrador con rejas y bóveda
                for ($o = 3; $o <= 10; $o++) {
                    yield [$X($counterD), $y, $z0 + $o, V::POLISHED_ANDESITE()];
                    yield [$X($counterD), $y + 1, $z0 + $o, $o % 2 === 0 ? V::IRON_BARS() : V::AIR()];
                }
                yield [$X(2), $y, $z0 + 12, V::GOLD()];
                yield [$X(3), $y, $z0 + 12, V::IRON()];
                yield [$X(2), $y, $z0 + 1, V::LECTERN()];
                break;
            case 10: // museo del fútbol: camisetas y copas
                foreach ([[DyeColor::BLUE, DyeColor::YELLOW], [DyeColor::LIGHT_BLUE, DyeColor::WHITE], [DyeColor::RED, DyeColor::WHITE]] as $k => [$a, $b]) {
                    yield [$X(2 + $k * 2), $y + 1, $z0 + 1, BaKit::wool($a)];
                    yield [$X(2 + $k * 2), $y, $z0 + 1, BaKit::wool($b)];
                }
                foreach ([4, 7, 10] as $o) {
                    yield [$X(4), $y, $z0 + $o, V::QUARTZ_PILLAR()];
                    yield [$X(4), $y + 1, $z0 + $o, V::GOLD()];
                }
                break;
            case 11: // cine: butacas mirando a la pantalla blanca del costado
                for ($d = 2; $d <= $w - 4; $d++) {
                    for ($y2 = $y; $y2 <= $y + 2; $y2++) {
                        yield [$X($d), $y2, $z0 + 12, BaKit::concrete(DyeColor::WHITE)];
                    }
                }
                for ($o = 4; $o <= 10; $o += 2) {
                    for ($d = 2; $d <= $w - 5; $d++) {
                        if ($d !== 5) {
                            yield [$X($d), $y, $z0 + $o, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::NORTH)];
                        }
                    }
                }
                break;
            case 12: // florería
                for ($d = 2; $d <= 6; $d++) {
                    yield from BaKit::planter($X($d), $y, $z0 + 1, $d);
                    yield from BaKit::planter($X($d), $y, $z0 + 12, $d + 1);
                }
                yield from $counter(V::POLISHED_ANDESITE());
                break;
            default: // kiosco
                yield from $counter(V::POLISHED_ANDESITE());
                for ($o = 5; $o <= 9; $o++) {
                    yield [$X($counterD), $y + 1, $z0 + $o, $o % 2 === 0 ? V::FLOWER_POT() : V::BARREL()];
                }
                yield [$X(2), $y, $z0 + 12, V::BARREL()];
                yield [$X(3), $y, $z0 + 12, V::BARREL()];
                break;
        }
    }
}
