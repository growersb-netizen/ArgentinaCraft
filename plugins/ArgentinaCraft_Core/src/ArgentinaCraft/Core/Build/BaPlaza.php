<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\math\Facing;

/**
 * Plaza de Mayo completa: plaza con canteros, palmeras, fuentes y la Pirámide de Mayo;
 * Casa Rosada de tres pisos con Patio de las Palmeras, Escalera de Honor, Salón Blanco,
 * despacho, balcón y helipuerto; Cabildo con recova, torre del reloj y campana;
 * Catedral con columnas, cúpula y mausoleo; y el Café Tortoni por dentro.
 * x crece al este, z al sur. $g = altura del suelo (el piso de la calle).
 */
final class BaPlaza {

    public static function ops(int $g): \Generator {
        yield from self::streets($g);
        yield from self::plaza($g);
        yield from self::piramide($g);
        yield from self::casaRosada($g);
        yield from self::cabildo($g);
        yield from self::catedral($g);
        yield from self::tortoni($g);
        yield from self::canchitaSinTrampas($g);
    }

    // ───────────────────────────── calles alrededor de la plaza ─────────────────────────────

    private static function streets(int $g): \Generator {
        $asphalt = BaKit::concrete(DyeColor::GRAY);
        $line = BaKit::concrete(DyeColor::WHITE);
        $curb = V::SMOOTH_STONE();
        // Balcarce (frente a la Casa Rosada), y las dos calles laterales de la plaza.
        for ($x = -25; $x <= 25; $x++) {
            for ($z = -15; $z <= -13; $z++) {
                $zebra = abs($x) <= 2 && $x % 2 === 0;
                yield [$x, $g, $z, $zebra ? $line : $asphalt];
            }
        }
        foreach ([-1, 1] as $s) {
            // la calle oeste termina antes de la granja (corral en -25,18)
            for ($z = -15; $z <= ($s < 0 ? 12 : 20); $z++) {
                for ($k = 21; $k <= 24; $k++) {
                    $x = $s * $k;
                    $cross = ($z >= -3 && $z <= 3) && $z % 2 === 0;
                    yield [$x, $g, $z, $cross ? $line : $asphalt];
                }
                yield [$s * 25, $g, $z, $curb];
            }
        }
    }

    // ───────────────────────────── Plaza de Mayo ─────────────────────────────

    /** El centro (spawn, arco de vuelta y estación del guía) no se toca: lo filtra BuenosAiresCity. */
    private static function plaza(int $g): \Generator {
        $light = V::POLISHED_DIORITE();
        $dark = V::POLISHED_ANDESITE();
        $edge = V::POLISHED_GRANITE();
        yield from BaKit::air(-20, $g + 1, -12, 20, $g + 20, 20);
        for ($x = -20; $x <= 20; $x++) {
            for ($z = -12; $z <= 20; $z++) {
                $ax = abs($x);
                $border = $ax >= 18 || $z <= -10 || $z >= 19;
                $axis = $ax <= 2 || abs($z) <= 2;
                $diag = abs($ax - abs($z - 4)) <= 1;
                $ring = abs(sqrt($x * $x + $z * $z) - 6.5) <= 1.2;
                if ($border) {
                    $b = ($x + $z) % 2 === 0 ? $edge : $dark;
                } elseif ($axis || $diag || $ring) {
                    $b = ($x + $z) % 2 === 0 ? $light : $dark;
                } else {
                    // cantero de pasto con borde de piedra
                    $nearPath = false;
                    foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dz]) {
                        $nx = $x + $dx; $nz = $z + $dz;
                        $nax = abs($nx);
                        if ($nax <= 2 || abs($nz) <= 2 || abs($nax - abs($nz - 4)) <= 1 || $nax >= 18 || $nz <= -10 || $nz >= 19) {
                            $nearPath = true;
                        }
                    }
                    $b = $nearPath ? V::SMOOTH_STONE() : V::GRASS();
                    if (!$nearPath) {
                        $r = BaKit::h($x, $g, $z);
                        if ($r < 60) {
                            yield [$x, $g + 1, $z, [V::POPPY(), V::DANDELION(), V::CORNFLOWER(), V::OXEYE_DAISY()][$r % 4]];
                        } elseif ($r < 160) {
                            yield [$x, $g + 1, $z, V::TALL_GRASS()];
                        }
                    }
                }
                yield [$x, $g, $z, $b];
            }
        }
        // Palmeras y lapachos en los canteros
        foreach ([[-12, -7], [12, -7], [-13, 9], [13, 9], [-10, 15], [10, 15]] as [$x, $z]) {
            yield [$x, $g, $z, V::GRASS()];
            yield from BaKit::palm($x, $g + 1, $z, 7);
        }
        foreach ([[-15, -2 + 7], [15, 5], [-6, -9], [6, -9]] as $i => [$x, $z]) {
            yield [$x, $g, $z, V::GRASS()];
            yield from ($i % 2 === 0 ? BaKit::lapacho($x, $g + 1, $z) : BaKit::jacaranda($x, $g + 1, $z));
        }
        // Dos fuentes elevadas (el agua queda al nivel del borde: nadie se traba)
        foreach ([-12, 12] as $fx) {
            yield from self::fuente($fx, 1, $g);
        }
        // Bancos y faroles a lo largo de los caminos
        foreach ([-16, -8, 8, 16] as $x) {
            yield from BaKit::bench($x, $g + 1, -11, true, Facing::NORTH);
            yield from BaKit::bench($x, $g + 1, 18, true, Facing::SOUTH);
        }
        foreach ([[-19, -11], [19, -11], [-19, 19], [19, 19], [-19, 4], [19, 4], [-3, -11], [3, -11]] as [$x, $z]) {
            yield from BaKit::streetLamp($x, $g + 1, $z);
        }
        // Monumento ecuestre a Belgrano, mirando a la Casa Rosada
        yield from self::belgrano(0, -8, $g);
    }

    private static function fuente(int $cx, int $cz, int $g): \Generator {
        $rim = V::POLISHED_DIORITE();
        for ($dx = -3; $dx <= 3; $dx++) {
            for ($dz = -3; $dz <= 3; $dz++) {
                $d = sqrt($dx * $dx + $dz * $dz);
                if ($d > 3.4) {
                    continue;
                }
                yield [$cx + $dx, $g, $cz + $dz, V::POLISHED_ANDESITE()];
                if ($d > 2.4) {
                    yield [$cx + $dx, $g + 1, $cz + $dz, $rim];
                } else {
                    yield [$cx + $dx, $g + 1, $cz + $dz, V::WATER()];
                }
            }
        }
        yield [$cx, $g + 1, $cz, V::POLISHED_DIORITE()];
        yield [$cx, $g + 2, $cz, V::QUARTZ_PILLAR()];
        yield [$cx, $g + 3, $cz, V::SMOOTH_QUARTZ()];
        foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dz]) {
            yield [$cx + $dx, $g + 3, $cz + $dz, BaKit::topSlab(V::SMOOTH_QUARTZ_SLAB())];
        }
        yield [$cx, $g + 4, $cz, V::SEA_LANTERN()];
    }

    private static function belgrano(int $x, int $z, int $g): \Generator {
        $bronze = V::CUT_COPPER();
        yield from BaKit::box($x - 2, $g + 1, $z - 1, $x + 2, $g + 2, $z + 1, V::POLISHED_GRANITE());
        yield from BaKit::box($x - 2, $g + 3, $z, $x + 1, $g + 3, $z, $bronze);         // cuerpo del caballo
        yield [$x - 2, $g + 4, $z, $bronze];                                               // cabeza
        yield [$x - 2, $g + 5, $z, $bronze];
        yield [$x + 1, $g + 4, $z, V::CUT_COPPER_SLAB()];                                   // cola
        yield [$x, $g + 4, $z, $bronze];                                                   // jinete
        yield [$x, $g + 5, $z, $bronze];
        yield [$x - 1, $g + 6, $z, V::IRON_BARS()];
        yield from BaKit::flag(static fn(int $dx, int $dy): array => [$x - 1 - $dx, $g + 7 + $dy, $z], 3);
    }

    // ───────────────────────────── Pirámide de Mayo ─────────────────────────────

    private static function piramide(int $g): \Generator {
        $q = V::SMOOTH_QUARTZ();
        // reja baja con cuatro entradas
        for ($x = -5; $x <= 5; $x++) {
            for ($z = -5; $z <= 5; $z++) {
                if (max(abs($x), abs($z)) === 5 && abs($x) > 1 && abs($z) > 1) {
                    yield [$x, $g + 1, $z, V::IRON_BARS()];
                }
                if (max(abs($x), abs($z)) <= 4) {
                    yield [$x, $g, $z, ($x + $z) % 2 === 0 ? V::POLISHED_DIORITE() : V::SMOOTH_STONE()];
                }
            }
        }
        foreach ([[-5, -5], [5, -5], [-5, 5], [5, 5]] as [$x, $z]) {
            yield [$x, $g + 1, $z, V::POLISHED_BLACKSTONE_WALL()];
            yield [$x, $g + 2, $z, V::GOLD()];
        }
        // escalón, pedestal, fuste y obelisco
        yield from BaKit::box(-3, $g + 1, -3, 3, $g + 1, 3, V::POLISHED_DIORITE());
        yield from BaKit::box(-2, $g + 2, -2, 2, $g + 3, 2, $q);
        foreach ([[-2, -2], [2, -2], [-2, 2], [2, 2]] as [$x, $z]) {
            yield [$x, $g + 2, $z, V::CHISELED_QUARTZ()];
            yield [$x, $g + 3, $z, V::CHISELED_QUARTZ()];
        }
        foreach ([[0, -3], [0, 3], [-3, 0], [3, 0]] as [$x, $z]) {
            yield [$x, $g + 2, $z, V::GOLD()];   // placas doradas
        }
        yield from BaKit::box(-1, $g + 4, -1, 1, $g + 7, 1, V::QUARTZ_BRICKS());
        yield from BaKit::box(-1, $g + 8, -1, 1, $g + 8, 1, V::CHISELED_QUARTZ());
        for ($y = $g + 9; $y <= $g + 13; $y++) {
            yield [0, $y, 0, V::QUARTZ_PILLAR()];
        }
        // la estatua de la Libertad arriba
        yield [0, $g + 14, 0, V::CHISELED_QUARTZ()];
        yield [0, $g + 15, 0, BaKit::concrete(DyeColor::WHITE)];
        yield [0, $g + 16, 0, BaKit::concrete(DyeColor::WHITE)];
        yield [0, $g + 17, 0, V::SMOOTH_QUARTZ()];
        yield [1, $g + 16, 0, V::END_ROD()];
        yield [1, $g + 17, 0, V::END_ROD()];
    }

    // ───────────────────────────── Casa Rosada ─────────────────────────────

    public const CR = [-22, -30, 22, -18];
    /** Bahías de ventanas del frente (x inicial de cada par). */
    private const CR_BAYS = [-20, -16, -12, -8, 7, 11, 15, 19];

    private static function crWall(int $x, int $y, int $z, int $g): \pocketmine\block\Block {
        $r = $y - $g;
        return match (true) {
            $r === 1 => V::POLISHED_GRANITE(),
            $r >= 2 && $r <= 5 => $r % 2 === 0 ? BaKit::clay(DyeColor::PINK) : BaKit::concrete(DyeColor::PINK),
            $r === 6, $r === 11, $r === 16 => V::SMOOTH_QUARTZ(),
            default => BaKit::concrete(DyeColor::PINK),
        };
    }

    private static function casaRosada(int $g): \Generator {
        [$x1, $z1, $x2, $z2] = self::CR;
        $f0 = $g + 1; $f1 = $g + 6; $f2 = $g + 11; $roof = $g + 16;
        // limpiar lo viejo (incluidas las columnas sueltas del frente)
        yield from BaKit::air($x1 - 1, $g + 1, $z1 - 2, $x2 + 1, $g + 32, $z2 + 3);
        yield from BaKit::box($x1 - 1, $g, $z2 + 1, $x2 + 1, $g, $z2 + 2, V::POLISHED_GRANITE());
        $inPatio = static fn(int $x, int $z): bool => abs($x) <= 4 && $z >= -29 && $z <= -23;

        // paredes exteriores
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                $outer = $x === $x1 || $x === $x2 || $z === $z1 || $z === $z2;
                for ($y = $g + 1; $y <= $roof; $y++) {
                    if ($outer) {
                        yield [$x, $y, $z, self::crWall($x, $y, $z, $g)];
                    }
                }
                if ($outer) {
                    continue;
                }
                // pisos
                yield [$x, $f0, $z, ($x + $z) % 2 === 0 ? V::POLISHED_DIORITE() : V::POLISHED_ANDESITE()];
                if (!$inPatio($x, $z)) {
                    yield [$x, $f1, $z, V::DARK_OAK_PLANKS()];
                    yield [$x, $f2, $z, V::OAK_PLANKS()];
                    yield [$x, $roof, $z, V::SMOOTH_STONE()];
                }
            }
        }
        // ventanas del frente, laterales y fondo
        foreach (self::CR_BAYS as $bx) {
            foreach ([$bx, $bx + 1] as $x) {
                yield from self::crWindow($x, $z2, $z2 + 1, $g);
                yield from self::crWindow($x, $z1, $z1 - 1, $g);
            }
            foreach ([$bx - 1, $bx + 2] as $px) {
                for ($y = $g + 7; $y <= $g + 9; $y++) {
                    yield [$px, $y, $z2 + 1, V::QUARTZ_PILLAR()];
                }
                yield [$px, $g + 10, $z2 + 1, V::CHISELED_QUARTZ()];
            }
        }
        foreach ([$x1, $x2] as $sx) {
            foreach ([-28, -27, -24, -23, -20] as $z) {
                foreach ([[$g + 3, $g + 4], [$g + 7, $g + 9], [$g + 12, $g + 14]] as [$ya, $yb]) {
                    for ($y = $ya; $y <= $yb; $y++) {
                        yield [$sx, $y, $z, V::GLASS_PANE()];
                    }
                }
            }
        }

        // entrada principal: arco, escalinata y pórtico con el balcón encima
        yield from BaKit::air(-2, $g + 2, $z2, 2, $g + 4, $z2);
        yield [-2, $g + 5, $z2, V::CHISELED_QUARTZ()];
        yield [2, $g + 5, $z2, V::CHISELED_QUARTZ()];
        yield from BaKit::air(-1, $g + 5, $z2, 1, $g + 5, $z2);
        yield [0, $g + 5, $z2, V::CHISELED_QUARTZ()];
        yield [-1, $g + 5, $z2, BaKit::stair(V::QUARTZ_STAIRS(), Facing::WEST, true)];
        yield [1, $g + 5, $z2, BaKit::stair(V::QUARTZ_STAIRS(), Facing::EAST, true)];
        yield from BaKit::box(-2, $g + 1, $z2 + 1, 2, $g + 1, $z2 + 2, V::POLISHED_GRANITE());
        for ($x = -2; $x <= 2; $x++) {
            yield [$x, $g + 1, $z2 + 3, BaKit::stair(V::POLISHED_GRANITE_STAIRS(), Facing::NORTH)];
        }
        foreach ([-3, 3] as $x) {
            for ($y = $g + 1; $y <= $g + 5; $y++) {
                yield [$x, $y, $z2 + 3, V::QUARTZ_PILLAR()];
            }
        }
        // balcón histórico
        yield from BaKit::box(-3, $f1, $z2 + 1, 3, $f1, $z2 + 3, V::SMOOTH_QUARTZ());
        for ($x = -3; $x <= 3; $x++) {
            yield [$x, $f1 + 1, $z2 + 3, V::IRON_BARS()];
        }
        foreach ([-3, 3] as $x) {
            yield [$x, $f1 + 1, $z2 + 1, V::IRON_BARS()];
            yield [$x, $f1 + 1, $z2 + 2, V::IRON_BARS()];
        }
        yield from BaKit::air(-1, $f1 + 1, $z2, 1, $f1 + 3, $z2);    // puerta-ventana al balcón
        // granaderos de guardia
        foreach ([-5, 5] as $x) {
            yield [$x, $g + 1, $z2 + 2, BaKit::wool(DyeColor::BLUE)];
            yield [$x, $g + 2, $z2 + 2, BaKit::wool(DyeColor::BLUE)];
            yield [$x, $g + 3, $z2 + 2, BaKit::concrete(DyeColor::WHITE)];
            yield [$x, $g + 4, $z2 + 2, BaKit::wool(DyeColor::BLACK)];
        }
        // óculo central y frontón con el escudo
        yield [0, $g + 13, $z2, BaKit::pane(DyeColor::LIGHT_BLUE)];
        foreach ([[-1, 12], [1, 12], [-1, 14], [1, 14], [0, 12], [0, 14], [-1, 13], [1, 13]] as [$dx, $dy]) {
            if (!($dx === 0 && $dy === 13)) {
                yield [$dx, $g + $dy, $z2, V::CHISELED_QUARTZ()];
            }
        }
        for ($k = 0; $k <= 4; $k++) {
            $half = 6 - $k;
            for ($x = -$half; $x <= $half; $x++) {
                yield [$x, $roof + 1 + $k, $z2, abs($x) === $half ? V::CHISELED_QUARTZ() : V::SMOOTH_QUARTZ()];
            }
        }
        yield [0, $roof + 2, $z2 + 1, BaKit::wool(DyeColor::LIGHT_BLUE)];
        yield [0, $roof + 3, $z2 + 1, BaKit::wool(DyeColor::WHITE)];
        yield [-1, $roof + 2, $z2 + 1, BaKit::wool(DyeColor::WHITE)];
        yield [1, $roof + 2, $z2 + 1, BaKit::wool(DyeColor::WHITE)];
        yield [0, $roof + 4, $z2 + 1, V::GOLD()];

        // pabellones de las esquinas con techo a la francesa (mansarda)
        foreach ([[$x1, $x1 + 4], [$x2 - 4, $x2]] as [$px1, $px2]) {
            foreach ([[$z1, $z1 + 4], [$z2 - 4, $z2]] as [$pz1, $pz2]) {
                for ($k = 0; $k <= 3; $k++) {
                    for ($x = $px1 + $k; $x <= $px2 - $k; $x++) {
                        for ($z = $pz1 + $k; $z <= $pz2 - $k; $z++) {
                            $edge = $x === $px1 + $k || $x === $px2 - $k || $z === $pz1 + $k || $z === $pz2 - $k;
                            if ($edge || $k === 3) {
                                yield [$x, $roof + 1 + $k, $z, $k === 3 ? V::POLISHED_DEEPSLATE_SLAB() : V::DEEPSLATE_TILES()];
                            }
                        }
                    }
                }
                yield [intdiv($px1 + $px2, 2), $roof + 4, intdiv($pz1 + $pz2, 2), V::LIGHTNING_ROD()];
            }
        }
        // baranda del techo
        $rail = static fn(int $x, int $z): array => [$x, $roof + 1, $z, V::DIORITE_WALL()];
        for ($x = $x1 + 5; $x <= $x2 - 5; $x++) {
            yield $rail($x, $z1);
            if (abs($x) > 6) {
                yield $rail($x, $z2);
            }
        }
        for ($z = $z1 + 5; $z <= $z2 - 5; $z++) {
            yield $rail($x1, $z);
            yield $rail($x2, $z);
        }
        for ($z = -29; $z <= -22; $z++) {
            yield [-5, $roof + 1, $z, V::DIORITE_WALL()];
            yield [5, $roof + 1, $z, V::DIORITE_WALL()];
        }
        for ($x = -4; $x <= 4; $x++) {
            yield [$x, $roof + 1, -22, V::DIORITE_WALL()];
        }

        // ── planta baja: vestíbulo, Patio de las Palmeras, galería oeste, Sala de Mayo al este
        // paredes del patio con arcadas
        for ($z = -29; $z <= -22; $z++) {
            foreach ([-5, 5] as $x) {
                for ($y = $g + 2; $y <= $roof - 1; $y++) {
                    yield [$x, $y, $z, $y === $f1 || $y === $f2 ? V::SMOOTH_QUARTZ() : BaKit::concrete(DyeColor::PINK)];
                }
            }
        }
        for ($x = -5; $x <= 5; $x++) {
            for ($y = $g + 2; $y <= $roof - 1; $y++) {
                yield [$x, $y, -22, $y === $f1 || $y === $f2 ? V::SMOOTH_QUARTZ() : BaKit::concrete(DyeColor::PINK)];
            }
        }
        foreach ([-27, -25, -23] as $z) {
            foreach ([-5, 5] as $x) {
                yield from BaKit::air($x, $g + 2, $z, $x, $g + 4, $z);
                yield [$x, $g + 9, $z, V::GLASS_PANE()];
                yield [$x, $g + 8, $z, V::GLASS_PANE()];
                yield [$x, $g + 13, $z, V::GLASS_PANE()];
                yield [$x, $g + 14, $z, V::GLASS_PANE()];
            }
        }
        yield from BaKit::air(-1, $g + 2, -22, 1, $g + 4, -22);
        foreach ([-3, 3] as $x) {
            yield [$x, $g + 8, -22, V::GLASS_PANE()];
            yield [$x, $g + 9, -22, V::GLASS_PANE()];
        }
        // el patio: piso de baldosas, palmeras y una fuente baja
        for ($x = -4; $x <= 4; $x++) {
            for ($z = -29; $z <= -23; $z++) {
                yield [$x, $f0, $z, ($x + $z) % 2 === 0 ? BaKit::clay(DyeColor::WHITE) : BaKit::clay(DyeColor::ORANGE)];
            }
        }
        foreach ([[-3, -28], [3, -28], [-3, -24], [3, -24]] as [$x, $z]) {
            yield [$x, $f0, $z, V::GRASS()];
            yield from BaKit::palm($x, $f0 + 1, $z, 9);
        }
        yield [0, $f0 + 1, -26, V::POLISHED_DIORITE()];
        yield [0, $f0 + 2, -26, V::FLOWER_POT()];
        // vestíbulo con alfombra roja y puertas a las dos alas
        yield from BaKit::box(-1, $f0 + 1, -21, 1, $f0 + 1, -19, BaKit::carpet(DyeColor::RED));
        for ($z = -21; $z <= -19; $z++) {
            foreach ([-5, 5] as $x) {
                for ($y = $g + 2; $y <= $roof - 1; $y++) {
                    yield [$x, $y, $z, $y === $f1 || $y === $f2 ? V::SMOOTH_QUARTZ() : BaKit::concrete(DyeColor::PINK)];
                }
            }
        }
        yield from BaKit::air(-5, $g + 2, -20, -5, $g + 4, -19);
        yield from BaKit::air(5, $g + 2, -20, 5, $g + 4, -19);
        yield from BaKit::air(-5, $f2 + 1, -20, -5, $f2 + 3, -19);
        yield from BaKit::air(5, $f2 + 1, -20, 5, $f2 + 3, -19);
        yield [0, $g + 5, -20, BaKit::hanging()];
        // galería oeste (planta baja): cuadros de próceres y bustos
        $colors = [[DyeColor::LIGHT_BLUE, DyeColor::WHITE], [DyeColor::RED, DyeColor::BROWN], [DyeColor::GREEN, DyeColor::YELLOW], [DyeColor::BLUE, DyeColor::ORANGE]];
        foreach ([-20, -16] as $i => $px) {
            yield from BaKit::painting(static fn(int $dx, int $dy): array => [$px + $dx, $g + 3 + $dy, -29], $colors[$i][0], $colors[$i][1], 3, 3);
        }
        foreach ([-20, -17, -14] as $x) {
            yield [$x, $f0 + 1, -24, V::QUARTZ_PILLAR()];
            yield [$x, $f0 + 2, -24, V::CHISELED_QUARTZ()];
            yield [$x, $f0 + 3, -24, BaKit::concrete(DyeColor::LIGHT_GRAY)];
        }
        yield [-13, $g + 5, -26, BaKit::hanging()];
        yield [-19, $g + 5, -21, BaKit::hanging()];
        // Escalera de Honor (planta baja → primer piso) con baranda
        yield from BaKit::flight(-8, $g + 2, -21, -1, 0, 5, 3, 0, 1, V::QUARTZ_STAIRS(), V::SMOOTH_QUARTZ());
        for ($x = -12; $x <= -8; $x++) {
            yield [$x, $g + 2 + (-8 - $x) + 1, -22, V::IRON_BARS()];
        }
        // Sala de Mayo (este): vitrinas, la campana y la bandera de Belgrano
        foreach ([[12, -27], [15, -27], [18, -27], [12, -21], [15, -21], [18, -21]] as $i => [$x, $z]) {
            yield [$x, $f0 + 1, $z, V::CHISELED_QUARTZ()];
            yield [$x, $f0 + 2, $z, V::GLASS()];
            yield [$x, $f0 + 3, $z, V::SMOOTH_QUARTZ_SLAB()];
        }
        yield [16, $f0 + 1, -24, V::POLISHED_GRANITE()];
        yield [16, $f0 + 2, -24, V::BELL()];
        yield [12, $f0 + 1, -24, V::LECTERN()];
        yield from BaKit::flag(static fn(int $dx, int $dy): array => [20, $g + 3 + $dy, -27 + $dx], 5);
        yield [14, $g + 5, -24, BaKit::hanging()];
        yield [19, $g + 5, -20, BaKit::hanging()];

        // ── primer piso: hall del balcón, Salón Blanco (este), despacho y salón de los bustos (oeste)
        yield from BaKit::box(-4, $f1 + 1, -21, 4, $f1 + 1, -19, BaKit::carpet(DyeColor::RED));
        yield from BaKit::air(-5, $f1 + 1, -20, -5, $f1 + 3, -19);
        yield from BaKit::air(5, $f1 + 1, -20, 5, $f1 + 3, -19);
        yield [0, $f1 + 4, -20, BaKit::hanging()];
        // Salón Blanco
        for ($x = 6; $x <= 21; $x++) {
            for ($z = -29; $z <= -19; $z++) {
                $wall = $x === 21 || $z === -29 || $z === -19;
                if ($wall) {
                    for ($y = $f1 + 1; $y <= $f2 - 1; $y++) {
                        yield [$x, $y, $z, $y === $f1 + 1 ? V::CHISELED_QUARTZ() : V::SMOOTH_QUARTZ()];
                    }
                } else {
                    yield [$x, $f1, $z, ($x + $z) % 2 === 0 ? V::SMOOTH_QUARTZ() : V::QUARTZ_BRICKS()];
                }
                if (!$wall && $z === -24) {
                    yield [$x, $f1 + 1, $z, BaKit::carpet(DyeColor::RED)];
                }
            }
        }
        foreach ([-28, -27, -21, -20] as $z) {
            yield [21, $g + 8, $z, V::GLASS_PANE()];
            yield [21, $g + 9, $z, V::GLASS_PANE()];
        }
        for ($x = 8; $x <= 17; $x += 2) {
            foreach ([-27, -26, -22, -21] as $z) {
                yield [$x, $f1 + 1, $z, BaKit::stair(V::QUARTZ_STAIRS(), Facing::WEST)];
            }
        }
        yield from BaKit::box(19, $f1 + 1, -26, 20, $f1 + 1, -22, V::DARK_OAK_PLANKS());
        yield [19, $f1 + 2, -24, V::LECTERN()];
        yield from BaKit::flagpole(19, $f1 + 1, -28, 4, 1);
        // araña de cristal
        yield [13, $f2 - 1, -24, V::CHAIN()];
        yield [13, $f2 - 2, -24, V::GLOWSTONE()];
        foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dz]) {
            yield [13 + $dx, $f2 - 2, -24 + $dz, V::GOLD()];
            yield [13 + $dx * 2, $f2 - 1, -24 + $dz * 2, BaKit::hanging()];
        }
        // despacho presidencial
        yield from BaKit::box(-21, $f1 + 1, -29, -21, $f1 + 3, -24, V::BOOKSHELF());
        yield from BaKit::box(-18, $f1 + 1, -27, -16, $f1 + 1, -27, V::DARK_OAK_PLANKS());
        yield [-17, $f1 + 2, -27, V::FLOWER_POT()];
        yield [-17, $f1 + 1, -26, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::SOUTH)];
        yield [-17, $f1 + 1, -28, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::NORTH)];
        yield from BaKit::flagpole(-19, $f1 + 1, -29, 3, 2);
        yield from BaKit::box(-20, $f1 + 1, -25, -14, $f1 + 1, -25, BaKit::carpet(DyeColor::BLUE));
        yield [-17, $f2 - 1, -26, BaKit::hanging()];
        // salón de los bustos
        foreach ([-20, -17, -14] as $x) {
            yield [$x, $f1 + 1, -22, V::QUARTZ_PILLAR()];
            yield [$x, $f1 + 2, -22, BaKit::concrete(DyeColor::LIGHT_GRAY)];
        }
        yield from BaKit::painting(static fn(int $dx, int $dy): array => [-20 + $dx, $f1 + 2 + $dy, -19], DyeColor::LIGHT_BLUE, DyeColor::WHITE, 3, 3);
        // escalera al segundo piso (oeste, al fondo)
        yield from BaKit::flight(-8, $f1 + 1, -29, -1, 0, 5, 3, 0, 1, V::DARK_OAK_STAIRS(), V::DARK_OAK_PLANKS());

        // ── segundo piso: oficinas
        foreach ([-19, -15, 9, 13, 17] as $x) {
            foreach ([-27, -21] as $z) {
                yield from BaKit::box($x, $f2 + 1, $z, $x + 1, $f2 + 1, $z, V::SPRUCE_PLANKS());
                yield [$x, $f2 + 1, $z + ($z < -24 ? 1 : -1), BaKit::stair(V::SPRUCE_STAIRS(), $z < -24 ? Facing::SOUTH : Facing::NORTH)];
                yield [$x + 1, $f2 + 2, $z, V::FLOWER_POT()];
            }
            yield [$x, $roof - 1, -24, BaKit::hanging()];
        }
        yield from BaKit::box(21, $f2 + 1, -29, 21, $f2 + 2, -19, V::BOOKSHELF());
        // escalera a la terraza
        yield from BaKit::flight(-8, $f2 + 1, -21, -1, 0, 5, 3, 0, 1, V::OAK_STAIRS(), V::OAK_PLANKS());

        // ── terraza: helipuerto y mástil con la bandera
        for ($x = 8; $x <= 18; $x++) {
            for ($z = -29; $z <= -19; $z++) {
                $d = sqrt(($x - 13) ** 2 + ($z + 24) ** 2);
                $h = (($x === 11 || $x === 15) && abs($z + 24) <= 2) || ($z === -24 && $x >= 11 && $x <= 15);
                $b = $h ? BaKit::concrete(DyeColor::YELLOW) : (abs($d - 4.5) < 0.6 ? BaKit::concrete(DyeColor::WHITE) : BaKit::concrete(DyeColor::GRAY));
                if ($d <= 5.5) {
                    yield [$x, $roof, $z, $b];
                }
            }
        }
        yield from BaKit::flagpole(0, $roof + 1, -20, 10, 5);
    }

    private static function crWindow(int $x, int $wallZ, int $outZ, int $g): \Generator {
        yield [$x, $g + 2, $wallZ, V::SMOOTH_QUARTZ()];
        yield [$x, $g + 3, $wallZ, V::GLASS_PANE()];
        yield [$x, $g + 4, $wallZ, V::GLASS_PANE()];
        yield [$x, $g + 5, $wallZ, V::CHISELED_QUARTZ()];
        for ($y = $g + 7; $y <= $g + 9; $y++) {
            yield [$x, $y, $wallZ, V::GLASS_PANE()];
        }
        yield [$x, $g + 10, $wallZ, V::CHISELED_QUARTZ()];
        yield [$x, $g + 6, $outZ, V::SMOOTH_QUARTZ_SLAB()];
        yield [$x, $g + 7, $outZ, V::IRON_BARS()];
        for ($y = $g + 12; $y <= $g + 14; $y++) {
            yield [$x, $y, $wallZ, V::GLASS_PANE()];
        }
        yield [$x, $g + 15, $wallZ, V::SMOOTH_QUARTZ()];
    }

    // ───────────────────────────── Cabildo ─────────────────────────────

    private static function cabildo(int $g): \Generator {
        $white = BaKit::concrete(DyeColor::WHITE);
        $f0 = $g + 1; $f1 = $g + 6; $top = $g + 11;
        $x1 = -40; $x2 = -29; $z1 = -26; $z2 = -8;
        yield from BaKit::air(-49, $g + 1, -28, -26, $g + 24, -6);
        // vereda de la recova
        yield from BaKit::box(-28, $g, -27, -26, $g, -7, V::POLISHED_GRANITE());
        // cuerpo
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                $outer = $x === $x1 || $x === $x2 || $z === $z1 || $z === $z2;
                if ($outer) {
                    for ($y = $g + 1; $y <= $top; $y++) {
                        yield [$x, $y, $z, $y === $g + 1 ? V::POLISHED_DIORITE() : ($y === $f1 || $y === $top ? V::SMOOTH_QUARTZ() : $white)];
                    }
                } else {
                    yield [$x, $f0, $z, ($x + $z) % 2 === 0 ? BaKit::clay(DyeColor::ORANGE) : BaKit::clay(DyeColor::WHITE)];
                    yield [$x, $f1, $z, V::SPRUCE_PLANKS()];
                    yield [$x, $top, $z, $white];
                }
            }
        }
        // ventanas con marco de madera (planta baja y alta), al frente y atrás
        foreach ([-24, -21, -13, -10] as $z) {
            foreach ([$x1, $x2] as $x) {
                foreach ([[$g + 3, $g + 4], [$g + 8, $g + 9]] as [$ya, $yb]) {
                    for ($y = $ya; $y <= $yb; $y++) {
                        yield [$x, $y, $z, V::GLASS_PANE()];
                    }
                    yield [$x, $yb + 1, $z, V::DARK_OAK_PLANKS()];
                }
            }
        }
        // puerta central bajo la torre
        yield from BaKit::air($x2, $g + 2, -18, $x2, $g + 4, -16);
        yield [$x2, $g + 5, -17, V::DARK_OAK_PLANKS()];
        // puertas al balcón de la recova (planta alta)
        foreach ([-22, -12] as $z) {
            yield from BaKit::air($x2, $f1 + 1, $z, $x2, $f1 + 2, $z);
        }
        // recova: dos pisos de arcos al frente
        for ($z = $z1; $z <= $z2; $z++) {
            $pillar = ($z - $z1) % 3 === 0;
            yield [-28, $f1, $z, V::SPRUCE_PLANKS()];
            yield [-27, $f1, $z, V::SPRUCE_PLANKS()];
            yield [-28, $top, $z, $white];
            yield [-27, $top, $z, $white];
            if ($pillar) {
                for ($y = $g + 1; $y <= $top - 1; $y++) {
                    yield [-27, $y, $z, $y === $f1 ? V::SMOOTH_QUARTZ() : $white];
                }
            } else {
                yield [-27, $g + 5, $z, $white];
                yield [-27, $g + 10, $z, $white];
                yield [-27, $f1 + 1, $z, V::IRON_BARS()];
                $next = ($z - $z1) % 3 === 1;
                yield [-27, $g + 4, $z, BaKit::stair(V::QUARTZ_STAIRS(), $next ? Facing::NORTH : Facing::SOUTH, true)];
                yield [-27, $g + 9, $z, BaKit::stair(V::QUARTZ_STAIRS(), $next ? Facing::NORTH : Facing::SOUTH, true)];
            }
        }
        yield from BaKit::box(-28, $f1, -7, -27, $f1, -7, V::SPRUCE_PLANKS());
        foreach ([-25, -19, -13] as $z) {
            yield [-28, $g + 5, $z, BaKit::hanging()];
        }
        // techo de tejas a dos aguas
        for ($z = $z1 - 1; $z <= $z2 + 1; $z++) {
            for ($k = 0; $k <= 9; $k++) {
                $y = $top + 1 + $k;
                $xw = $x1 - 1 + $k; $xe = -26 - $k;
                if ($xw > $xe) {
                    break;
                }
                if ($xw >= $xe - 1) {
                    for ($x = $xw; $x <= $xe; $x++) {
                        yield [$x, $y, $z, V::BRICK_SLAB()];
                    }
                    break;
                }
                yield [$xw, $y, $z, BaKit::stair(V::BRICK_STAIRS(), Facing::EAST)];
                yield [$xe, $y, $z, BaKit::stair(V::BRICK_STAIRS(), Facing::WEST)];
            }
        }
        // torre del reloj con campanario
        $tx1 = -33; $tx2 = -29; $tz1 = -19; $tz2 = -15;
        for ($x = $tx1; $x <= $tx2; $x++) {
            for ($z = $tz1; $z <= $tz2; $z++) {
                $outer = $x === $tx1 || $x === $tx2 || $z === $tz1 || $z === $tz2;
                for ($y = $top + 1; $y <= $g + 22; $y++) {
                    $belfry = $y >= $g + 18 && $y <= $g + 20;
                    if ($y === $g + 21) {
                        yield [$x, $y, $z, V::SMOOTH_QUARTZ()];
                    } elseif ($y === $g + 22) {
                        if (!$outer) {
                            yield [$x, $y, $z, V::CUT_COPPER()];
                        }
                    } elseif ($outer) {
                        $corner = ($x === $tx1 || $x === $tx2) && ($z === $tz1 || $z === $tz2);
                        $open = $belfry && !$corner;
                        yield [$x, $y, $z, $open ? ($y <= $g + 19 ? V::IRON_BARS() : V::AIR()) : ($y === $g + 17 ? V::SMOOTH_QUARTZ() : $white)];
                    } else {
                        yield [$x, $y, $z, $y === $g + 17 ? V::SPRUCE_PLANKS() : V::AIR()];
                    }
                }
            }
        }
        yield [-31, $g + 23, -17, V::CUT_COPPER()];
        yield [-31, $g + 24, -17, V::LIGHTNING_ROD()];
        yield [-31, $g + 18, -17, V::BELL()];
        // reloj en la cara que mira a la plaza
        for ($dz = -1; $dz <= 1; $dz++) {
            for ($dy = -1; $dy <= 1; $dy++) {
                yield [-28, $g + 14 + $dy, -17 + $dz, ($dz === 0 && $dy === 0) ? BaKit::concrete(DyeColor::BLACK)
                    : (($dz === 0 && $dy === 1) || ($dz === 1 && $dy === 0) ? BaKit::concrete(DyeColor::BLACK) : BaKit::concrete(DyeColor::WHITE))];
            }
        }
        foreach ([[-2, 0], [2, 0], [0, -2], [0, 2]] as [$dz, $dy]) {
            yield [-28, $g + 14 + $dy, -17 + $dz, V::GOLD()];
        }

        // ── interior planta baja: museo y calabozo
        yield from BaKit::box($x1 + 1, $f0 + 1, -17, $x2 - 1, $top - 1, -17, $white);    // pared divisoria
        yield from BaKit::air(-35, $f0 + 1, -17, -33, $f0 + 3, -17);
        yield from BaKit::air(-35, $f1 + 1, -17, -34, $f1 + 3, -17);
        foreach ([[-38, -24], [-35, -24], [-38, -20], [-35, -20]] as [$x, $z]) {
            yield [$x, $f0 + 1, $z, V::CHISELED_QUARTZ()];
            yield [$x, $f0 + 2, $z, V::GLASS()];
        }
        yield [-31, $f0 + 1, -24, V::LECTERN()];
        yield from BaKit::painting(static fn(int $dx, int $dy): array => [-37 + $dx, $g + 3 + $dy, -25], DyeColor::WHITE, DyeColor::LIGHT_BLUE, 3, 3);
        yield [-35, $f1 - 1, -21, BaKit::hanging()];
        // calabozo: dos celdas con reja y la puerta siempre abierta
        foreach ([-15, -11] as $cz) {
            yield from BaKit::box(-39, $f0 + 1, $cz + 2, -35, $f0 + 3, $cz + 2, BaKit::concrete(DyeColor::LIGHT_GRAY));
            for ($z = $cz - 1; $z <= $cz + 1; $z++) {
                yield [-35, $f0 + 1, $z, $z === $cz ? V::AIR() : V::IRON_BARS()];
                yield [-35, $f0 + 2, $z, $z === $cz ? V::AIR() : V::IRON_BARS()];
                yield [-35, $f0 + 3, $z, V::IRON_BARS()];
            }
            yield [-39, $f0 + 1, $cz, V::HAY_BALE()];
            yield [-38, $f0 + 3, $cz + 1, V::SOUL_LANTERN()->setHanging(false)];
        }
        // escalera a la planta alta
        yield from BaKit::flight(-31, $f0 + 1, -15, 0, 1, 5, 2, -1, 0, V::SPRUCE_STAIRS(), V::SPRUCE_PLANKS());
        // escalera de mano desde el primer piso hasta el campanario
        yield from BaKit::air(-32, $f1 + 1, -17, -32, $g + 18, -17);
        for ($y = $f1 + 1; $y <= $g + 17; $y++) {
            yield [-32, $y, -17, V::LADDER()->setFacing(Facing::EAST)];
        }
        yield [-33, $f1 + 1, -17, $white];
        yield from BaKit::box(-33, $f1 + 1, -18, -33, $top, -16, $white);
        // ── planta alta: Sala Capitular
        yield from BaKit::box(-38, $f1 + 1, -24, -38, $f1 + 1, -20, V::DARK_OAK_PLANKS());
        yield from BaKit::box(-37, $f1 + 1, -24, -36, $f1 + 1, -20, V::DARK_OAK_PLANKS());
        for ($z = -24; $z <= -20; $z++) {
            yield [-39, $f1 + 1, $z, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::WEST)];
            yield [-35, $f1 + 1, $z, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::EAST)];
            if ($z % 2 === 0) {
                yield [-37, $f1 + 2, $z, V::CANDLE()->setLit(true)->setCount(3)];
            }
        }
        yield from BaKit::flagpole(-39, $f1 + 1, -25, 3, 2);
        yield [-37, $top - 1, -22, BaKit::hanging()];
        yield [-34, $top - 1, -12, BaKit::hanging()];

        // ── patio de atrás con aljibe (con reja: nadie se cae) y naranjos
        for ($x = -48; $x <= -41; $x++) {
            for ($z = -26; $z <= -8; $z++) {
                yield [$x, $g, $z, ($x + $z) % 3 === 0 ? V::GRASS() : V::MOSSY_COBBLESTONE()];
                if ($x === -48 || $z === -26 || $z === -8) {
                    $gap = $z === -8 && ($x === -44 || $x === -45);
                    if (!$gap) {
                        yield [$x, $g + 1, $z, $white];
                        yield [$x, $g + 2, $z, V::SMOOTH_QUARTZ_SLAB()];
                    }
                }
            }
        }
        yield from BaKit::air($x1, $g + 2, -21, $x1, $g + 4, -20);     // puerta al patio
        foreach ([[-45, -17]] as [$cx, $cz]) {
            for ($dx = -1; $dx <= 1; $dx++) {
                for ($dz = -1; $dz <= 1; $dz++) {
                    yield [$cx + $dx, $g, $cz + $dz, V::WATER()];
                    yield [$cx + $dx, $g + 1, $cz + $dz, ($dx === 0 && $dz === 0) ? V::IRON_BARS() : V::IRON_BARS()];
                }
            }
            foreach ([-2, 2] as $d) {
                for ($k = -2; $k <= 2; $k++) {
                    yield [$cx + $d, $g + 1, $cz + $k, $white];
                    yield [$cx + $k, $g + 1, $cz + $d, $white];
                }
            }
            yield [$cx - 2, $g + 2, $cz, V::DARK_OAK_FENCE()];
            yield [$cx + 2, $g + 2, $cz, V::DARK_OAK_FENCE()];
            yield [$cx - 2, $g + 3, $cz, V::DARK_OAK_FENCE()];
            yield [$cx + 2, $g + 3, $cz, V::DARK_OAK_FENCE()];
            yield from BaKit::box($cx - 2, $g + 4, $cz, $cx + 2, $g + 4, $cz, V::DARK_OAK_SLAB());
            yield [$cx, $g + 3, $cz, V::CHAIN()];
        }
        foreach ([[-46, -23], [-43, -12], [-46, -11]] as [$x, $z]) {
            yield from BaKit::roundTree($x, $g + 1, $z, 3, V::OAK_LOG(), V::AZALEA_LEAVES()->setNoDecay(true), 1);
        }
    }

    // ───────────────────────────── Catedral Metropolitana ─────────────────────────────

    private static function catedral(int $g): \Generator {
        $cream = V::SMOOTH_SANDSTONE();
        $trim = V::CUT_SANDSTONE();
        $x1 = 29; $x2 = 46; $z1 = -28; $z2 = -8;
        $floor = $g + 2; $ceil = $g + 15;
        yield from BaKit::air(23, $g + 1, -30, 48, $g + 32, -6);
        // escalinata y pórtico de doce columnas
        for ($z = $z1; $z <= $z2; $z++) {
            yield [24, $g + 1, $z, BaKit::stair(V::SANDSTONE_STAIRS(), Facing::EAST)];
            yield [25, $g + 1, $z, $cream];
            yield [25, $g + 2, $z, BaKit::stair(V::SANDSTONE_STAIRS(), Facing::EAST)];
            for ($x = 26; $x <= 28; $x++) {
                yield [$x, $g + 1, $z, $cream];
                yield [$x, $floor, $z, ($x + $z) % 2 === 0 ? V::POLISHED_DIORITE() : $cream];
            }
            if (($z - $z1) % 2 === 0) {
                for ($y = $floor + 1; $y <= $g + 12; $y++) {
                    yield [26, $y, $z, V::QUARTZ_PILLAR()];
                }
                yield [26, $g + 13, $z, V::CHISELED_QUARTZ()];
            }
            for ($x = 26; $x <= 28; $x++) {
                yield [$x, $g + 14, $z, $trim];
                yield [$x, $g + 15, $z, V::SMOOTH_QUARTZ()];
            }
        }
        // frontón triangular
        $mid = intdiv($z1 + $z2, 2);
        for ($k = 0; $k <= 6; $k++) {
            $half = 10 - $k * 2 + ($k === 0 ? 0 : 1);
            for ($z = $mid - $half; $z <= $mid + $half; $z++) {
                $edge = abs($z - $mid) >= $half - 1;
                yield [26, $g + 16 + $k, $z, $edge ? V::SMOOTH_QUARTZ() : ($k <= 2 && abs($z - $mid) <= 4 ? V::CHISELED_SANDSTONE() : $cream)];
                yield [27, $g + 16 + $k, $z, $cream];
            }
            if ($half <= 1) {
                break;
            }
        }
        // cuerpo de la nave
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                $outer = $x === $x1 || $x === $x2 || $z === $z1 || $z === $z2;
                if ($outer) {
                    for ($y = $g + 1; $y <= $ceil + 1; $y++) {
                        $pil = ($z - $z1) % 3 === 0 || ($x - $x1) % 3 === 0;
                        yield [$x, $y, $z, $y === $ceil + 1 ? V::SMOOTH_QUARTZ() : ($pil ? $trim : $cream)];
                    }
                } else {
                    yield [$x, $g + 1, $z, $cream];
                    yield [$x, $floor, $z, ($x + $z) % 2 === 0 ? V::POLISHED_DIORITE() : V::POLISHED_ANDESITE()];
                    yield [$x, $ceil + 1, $z, V::SMOOTH_STONE()];
                    yield [$x, $ceil, $z, ($x + $z) % 4 === 0 ? V::SEA_LANTERN() : V::SMOOTH_QUARTZ()];
                }
            }
        }
        // vitrales en los costados
        $vit = [DyeColor::BLUE, DyeColor::RED, DyeColor::YELLOW, DyeColor::PURPLE, DyeColor::GREEN, DyeColor::LIGHT_BLUE];
        for ($x = $x1 + 2; $x <= $x2 - 2; $x += 3) {
            foreach ([$z1, $z2] as $z) {
                for ($y = $g + 6; $y <= $g + 12; $y++) {
                    yield [$x, $y, $z, BaKit::pane($vit[($x + $y) % count($vit)])];
                }
            }
        }
        // tres puertas
        foreach ([-23, -18, -13] as $dz) {
            $w = $dz === -18 ? 2 : 1;
            yield from BaKit::air($x1, $floor + 1, $dz - $w, $x1, $floor + ($w === 2 ? 5 : 3), $dz + $w);
        }
        // dos filas de columnas que separan las naves laterales
        foreach ([-23, -13] as $z) {
            for ($x = $x1 + 2; $x <= $x2 - 4; $x += 3) {
                for ($y = $floor + 1; $y < $ceil; $y++) {
                    yield [$x, $y, $z, V::QUARTZ_PILLAR()];
                }
            }
        }
        // bancos mirando al altar
        for ($x = 32; $x <= 40; $x += 2) {
            foreach ([-21, -20, -19, -17, -16, -15] as $z) {
                yield [$x, $floor + 1, $z, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::WEST)];
            }
        }
        yield from BaKit::box($x1 + 1, $floor + 1, -18, 41, $floor + 1, -18, BaKit::carpet(DyeColor::RED));
        // presbiterio, altar y retablo dorado
        yield from BaKit::box(42, $floor + 1, -22, 45, $floor + 1, -14, V::POLISHED_DIORITE());
        yield from BaKit::box(43, $floor + 2, -19, 43, $floor + 2, -17, V::SMOOTH_QUARTZ());
        yield [43, $floor + 3, -19, V::CANDLE()->setLit(true)->setCount(2)];
        yield [43, $floor + 3, -17, V::CANDLE()->setLit(true)->setCount(2)];
        for ($z = -21; $z <= -15; $z++) {
            for ($y = $floor + 2; $y <= $g + 13; $y++) {
                $r = ($z + $y) % 3;
                yield [45, $y, $z, $r === 0 ? V::GOLD() : ($r === 1 ? BaKit::clay(DyeColor::YELLOW) : V::CHISELED_SANDSTONE())];
            }
        }
        yield [44, $g + 9, -18, V::SEA_LANTERN()];
        // Mausoleo del General San Martín (capilla lateral)
        yield from BaKit::box(33, $floor + 1, -27, 37, $floor + 1, -25, V::POLISHED_GRANITE());
        yield from BaKit::box(34, $floor + 2, -26, 36, $floor + 2, -26, V::POLISHED_BLACKSTONE());
        yield from BaKit::box(34, $floor + 3, -26, 36, $floor + 3, -26, V::POLISHED_BLACKSTONE_SLAB());
        yield from BaKit::flag(static fn(int $dx, int $dy): array => [33 + $dx, $floor + 3 + $dy, -27], 5);
        yield [32, $floor + 1, -25, V::SOUL_LANTERN()];
        yield [38, $floor + 1, -25, V::SOUL_LANTERN()];
        yield [35, $floor + 1, -24, BaKit::carpet(DyeColor::RED)];
        // cúpula verde con linterna y cruz
        $cx = 38; $cz = -18;
        for ($y = $ceil + 2; $y <= $ceil + 11; $y++) {
            $k = $y - $ceil - 2;
            for ($dx = -6; $dx <= 6; $dx++) {
                for ($dz = -6; $dz <= 6; $dz++) {
                    $d = sqrt($dx * $dx + $dz * $dz);
                    if ($k <= 3) {   // tambor con ventanas
                        if ($d <= 5.5 && $d > 4.5) {
                            $win = $k >= 1 && $k <= 2 && ($dx + $dz) % 2 === 0;
                            yield [$cx + $dx, $y, $cz + $dz, $win ? V::GLASS_PANE() : $cream];
                        }
                    } else {         // casquete
                        $hh = $k - 4;
                        $rr = sqrt(max(0, 30.25 - $hh * $hh));
                        if ($d <= $rr && ($d > $rr - 1.3 || $hh >= 4)) {
                            yield [$cx + $dx, $y, $cz + $dz, ($dx + $dz) % 4 === 0 ? V::DARK_PRISMARINE() : V::PRISMARINE_BRICKS()];
                        }
                    }
                }
            }
        }
        yield [$cx, $ceil + 12, $cz, V::LANTERN()];
        yield [$cx, $ceil + 13, $cz, V::QUARTZ_PILLAR()];
        yield [$cx, $ceil + 14, $cz, V::QUARTZ_PILLAR()];
        yield [$cx, $ceil + 15, $cz, V::QUARTZ_PILLAR()];
        yield [$cx, $ceil + 14, $cz - 1, V::QUARTZ_PILLAR()];
        yield [$cx, $ceil + 14, $cz + 1, V::QUARTZ_PILLAR()];
        // araña central
        yield [$cx, $ceil - 1, $cz, V::CHAIN()];
        yield [$cx, $ceil - 2, $cz, V::GLOWSTONE()];
    }

    // ───────────────────────────── Café Tortoni ─────────────────────────────

    private static function tortoni(int $g): \Generator {
        $x1 = 27; $x2 = 44; $z1 = 7; $z2 = 19;
        $floor = $g + 1; $ceil = $g + 7;
        yield from BaKit::air($x1 - 1, $g + 1, $z1 - 1, $x2 + 1, $g + 22, $z2 + 1);
        yield from BaKit::box($x1, $g, $z1 - 2, $x2, $g, $z1 - 1, V::POLISHED_GRANITE());
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                $outer = $x === $x1 || $x === $x2 || $z === $z1 || $z === $z2;
                if ($outer) {
                    for ($y = $g + 1; $y <= $g + 17; $y++) {
                        if ($y <= $ceil) {
                            $b = $z === $z1 ? (($x - $x1) % 3 === 0 ? V::DARK_OAK_LOG() : ($y === $g + 1 ? V::DARK_OAK_PLANKS() : ($y <= $g + 5 ? V::GLASS_PANE() : V::DARK_OAK_PLANKS()))) : V::SMOOTH_SANDSTONE();
                        } else {
                            $b = ($y - $ceil) % 4 === 0 ? V::CUT_SANDSTONE() : ((($y - $ceil) % 4 >= 2) && ($x + $z) % 3 === 0 && $x !== $x1 && $x !== $x2 ? V::GLASS_PANE() : V::SMOOTH_SANDSTONE());
                        }
                        yield [$x, $y, $z, $b];
                    }
                } else {
                    yield [$x, $floor, $z, ($x + $z) % 2 === 0 ? V::POLISHED_BLACKSTONE() : V::POLISHED_DIORITE()];
                    $sky = $x >= 32 && $x <= 39 && $z >= 10 && $z <= 16;
                    yield [$x, $ceil, $z, $sky ? BaKit::glass([DyeColor::YELLOW, DyeColor::ORANGE, DyeColor::LIGHT_BLUE, DyeColor::GREEN][($x + $z) % 4]) : V::DARK_OAK_PLANKS()];
                    if ($sky) {
                        yield [$x, $ceil + 1, $z, V::GLOWSTONE()];
                    }
                    yield [$x, $g + 11, $z, V::SPRUCE_PLANKS()];
                    yield [$x, $g + 15, $z, V::SPRUCE_PLANKS()];
                    yield [$x, $g + 17, $z, V::DEEPSLATE_TILES()];
                }
            }
        }
        // marquesina con letrero y puerta doble
        yield from BaKit::air(35, $g + 2, $z1, 36, $g + 4, $z1);
        yield from BaKit::box($x1, $g + 6, $z1 - 1, $x2, $g + 6, $z1 - 1, BaKit::concrete(DyeColor::BLACK));
        for ($x = $x1 + 1; $x < $x2; $x += 2) {
            yield [$x, $g + 6, $z1 - 1, V::GOLD()];
        }
        yield [35, $g + 5, $z1 - 1, BaKit::hanging()];
        yield [36, $g + 5, $z1 - 1, BaKit::hanging()];
        // balcones de hierro en los pisos de arriba
        foreach ([$g + 8, $g + 12] as $by) {
            for ($x = $x1 + 2; $x <= $x2 - 2; $x += 4) {
                yield from BaKit::box($x, $by, $z1 - 1, $x + 1, $by, $z1 - 1, V::SMOOTH_SANDSTONE_SLAB());
                yield from BaKit::box($x, $by + 1, $z1 - 1, $x + 1, $by + 1, $z1 - 1, V::IRON_BARS());
            }
        }
        // mansarda
        for ($x = $x1; $x <= $x2; $x++) {
            yield [$x, $g + 18, $z1, BaKit::stair(V::DEEPSLATE_TILE_STAIRS(), Facing::SOUTH)];
            yield [$x, $g + 18, $z2, BaKit::stair(V::DEEPSLATE_TILE_STAIRS(), Facing::NORTH)];
        }
        // mesas con dos sillas
        for ($x = 29; $x <= 38; $x += 3) {
            for ($z = 10; $z <= 16; $z += 3) {
                yield from BaKit::table($x, $floor + 1, $z);
                yield [$x - 1, $floor + 1, $z, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::WEST)];
                yield [$x + 1, $floor + 1, $z, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::EAST)];
            }
        }
        // barra con cafeteras y tortas
        for ($z = 9; $z <= 17; $z++) {
            yield [41, $floor + 1, $z, V::POLISHED_ANDESITE()];
            yield [43, $floor + 1, $z, $z % 2 === 0 ? V::BARREL() : V::BOOKSHELF()];
            yield [43, $floor + 2, $z, $z % 3 === 0 ? V::BREWING_STAND() : V::FLOWER_POT()];
        }
        yield [41, $floor + 2, 11, V::BREWING_STAND()];
        yield [41, $floor + 2, 13, V::CAKE()];
        yield [41, $floor + 2, 15, V::CAKE()];
        // mesa de billar al fondo
        yield from BaKit::box(29, $floor + 1, 17, 32, $floor + 1, 18, BaKit::wool(DyeColor::GREEN));
        yield [33, $floor + 1, 18, V::DARK_OAK_FENCE()];
        // escenario de tango con piano
        yield from BaKit::box(28, $floor + 1, 8, 30, $floor + 1, 9, V::DARK_OAK_SLAB());
        yield [28, $floor + 2, 8, V::NOTE_BLOCK()];
        yield [29, $floor + 2, 8, BaKit::concrete(DyeColor::BLACK)];
        yield [30, $floor + 2, 8, V::JUKEBOX()];
        yield [33, $ceil - 1, 9, BaKit::hanging()];
        yield [40, $ceil - 1, 17, BaKit::hanging()];
        yield [30, $ceil - 1, 15, BaKit::hanging()];
    }

    // ───────────────────────────── arreglos de la canchita vieja ─────────────────────────────

    /** Tres huecos de la canchita de penales donde uno quedaba trabado: se rellenan. */
    private static function canchitaSinTrampas(int $g): \Generator {
        $blue = BaKit::concrete(DyeColor::BLUE);
        foreach ([74, 96] as $x) {
            yield from BaKit::box($x, $g + 1, 55, $x, $g + 3, 55, $blue);
        }
        yield from BaKit::box(81, $g + 1, 65, 89, $g + 3, 65, $blue);
        yield from BaKit::box(85, $g + 1, 66, 85, $g + 4, 66, $blue);   // pozo angosto en la tribuna
    }
}
