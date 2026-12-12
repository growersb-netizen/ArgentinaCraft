<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\math\Facing;

/**
 * Los bosques de Palermo al final de Corrientes: el Planetario (esfera sobre tres patas, con la sala de
 * estrellas por dentro y el proyector en el medio), el meteorito, el lago con su puente, el Rosedal
 * con la pérgola blanca, caminos de polvo de ladrillo, jacarandás y palos borrachos.
 */
final class BaPlanetario {

    public const X1 = 203;
    public const X2 = 300;
    public const Z1 = 92;
    public const Z2 = 197;
    public const CX = 250;
    public const CZ = 145;
    public const R = 11;
    /** Altura del centro de la esfera sobre el piso. */
    public const CY = 17;
    /** Piso de la sala de estrellas (sobre el piso del parque). */
    public const FLOOR = 12;

    public static function ops(int $g): \Generator {
        yield from BaKit::air(self::X1, $g + 1, self::Z1, self::X2, $g + 32, self::Z2);
        yield from BaKit::box(self::X1, $g, self::Z1, self::X2, $g, self::Z2, V::GRASS());
        yield from self::paths($g);
        yield from self::lake($g);
        yield from self::rosedal($g);
        yield from self::plaza($g);
        yield from self::planetarium($g);
        yield from self::meteorite(232, $g, 132);
        yield from self::trees($g);
    }

    /** Carteles [x, z, título, detalle]. */
    public static function signs(): array {
        return [
            [204, 104, "Bosques de Palermo", "Planetario y Rosedal"],
            [233, 148, "Planetario", "Subí por la escalera"],
            [236, 132, "Meteorito", "Cayó en el Chaco"],
            [262, 168, "Rosedal", "Pasá por la pérgola"],
            [224, 168, "Lago de Palermo", "Cruzá el puente"],
        ];
    }

    /** Guía del Planetario, al pie de la escalera: [x, y, z]. */
    public static function guideSpot(int $g): array {
        return [233, $g + 1, 142];
    }

    // ───────────────────────────── caminos ─────────────────────────────

    private static function brick(int $x, int $z): Block {
        return BaKit::h($x, 0, $z) % 5 === 0 ? BaKit::clay(DyeColor::RED) : BaKit::clay(DyeColor::ORANGE);
    }

    private static function paths(int $g): \Generator {
        // la avenida sigue como camino de polvo de ladrillo hasta la plaza del Planetario
        for ($x = self::X1; $x <= self::CX + 2; $x++) {
            for ($z = 105; $z <= 109; $z++) {
                yield [$x, $g, $z, ($z === 105 || $z === 109) ? V::SMOOTH_STONE() : self::brick($x, $z)];
            }
        }
        for ($z = 110; $z <= 126; $z++) {
            for ($x = self::CX - 2; $x <= self::CX + 2; $x++) {
                yield [$x, $g, $z, ($x === self::CX - 2 || $x === self::CX + 2) ? V::SMOOTH_STONE() : self::brick($x, $z)];
            }
        }
        // anillo alrededor de la plaza que lleva al lago y al Rosedal
        for ($z = 165; $z <= 167; $z++) {
            for ($x = 212; $x <= 296; $x++) {
                yield [$x, $g, $z, self::brick($x, $z)];
            }
        }
        for ($z = 156; $z <= 164; $z++) {
            for ($x = self::CX - 1; $x <= self::CX + 1; $x++) {
                yield [$x, $g, $z, self::brick($x, $z)];
            }
        }
        // faroles y bancos a lo largo de los caminos
        for ($x = self::X1 + 4; $x <= self::CX - 6; $x += 10) {
            yield from BaKit::streetLamp($x, $g + 1, 104);
            yield from BaKit::bench($x + 4, $g + 1, 110, true, Facing::SOUTH);
        }
        for ($z = 112; $z <= 124; $z += 6) {
            yield from BaKit::streetLamp(self::CX - 3, $g + 1, $z);
            yield from BaKit::streetLamp(self::CX + 3, $g + 1, $z);
        }
        for ($x = 216; $x <= 292; $x += 12) {
            yield from BaKit::streetLamp($x, $g + 1, 164);
            yield from BaKit::bench($x + 5, $g + 1, 168, true, Facing::SOUTH);
        }
    }

    // ───────────────────────────── plaza y Planetario ─────────────────────────────

    private static function plaza(int $g): \Generator {
        // plaza redonda con rayos de baldosas blancas y grises
        for ($x = self::CX - 21; $x <= self::CX + 21; $x++) {
            for ($z = self::CZ - 21; $z <= self::CZ + 21; $z++) {
                $d = sqrt(($x - self::CX) ** 2 + ($z - self::CZ) ** 2);
                if ($d > 20.5) {
                    continue;
                }
                $ang = atan2($z - self::CZ, $x - self::CX);
                $ray = (int) floor(($ang + M_PI) / (M_PI / 8)) % 2 === 0;
                $b = $d > 19.5 ? V::SMOOTH_STONE() : ($ray ? BaKit::concrete(DyeColor::WHITE) : V::POLISHED_ANDESITE());
                yield [$x, $g, $z, $b];
            }
        }
        // espejo de agua en media luna del lado este
        for ($x = self::CX + 13; $x <= self::CX + 19; $x++) {
            for ($z = self::CZ - 9; $z <= self::CZ + 9; $z++) {
                $d = sqrt(($x - self::CX) ** 2 + ($z - self::CZ) ** 2);
                if ($d >= 14.5 && $d <= 18.5) {
                    $edge = $d < 15.3 || $d > 17.7;
                    yield [$x, $g, $z, $edge ? V::SMOOTH_STONE() : V::WATER()];
                    if (!$edge) {
                        yield [$x, $g - 1, $z, V::PRISMARINE_BRICKS()];
                    }
                }
            }
        }
        // bancos mirando al Planetario
        foreach ([[self::CX - 14, self::CZ - 10], [self::CX - 14, self::CZ + 10], [self::CX + 6, self::CZ - 16], [self::CX + 6, self::CZ + 16]] as [$x, $z]) {
            yield from BaKit::bench($x, $g + 1, $z, true, $z < self::CZ ? Facing::NORTH : Facing::SOUTH);
        }
        foreach ([[-17, -6], [-17, 6], [0, -18], [0, 18], [12, -13], [12, 13]] as [$dx, $dz]) {
            yield from BaKit::streetLamp(self::CX + $dx, $g + 1, self::CZ + $dz);
        }
    }

    private static function dist(float $dx, float $dy, float $dz): float {
        return sqrt($dx * $dx + $dy * $dy + $dz * $dz);
    }

    private static function planetarium(int $g): \Generator {
        $cx = self::CX;
        $cz = self::CZ;
        $cy = $g + self::CY;
        $r = self::R;
        $floor = $g + self::FLOOR;
        // tres patas inclinadas y un anillo que sostiene la esfera
        foreach ([0, 120, 240] as $deg) {
            $a = deg2rad($deg);
            $x0 = $cx + 16 * cos($a);
            $z0 = $cz + 16 * sin($a);
            $x1 = $cx + 6 * cos($a);
            $z1 = $cz + 6 * sin($a);
            $steps = 40;
            for ($i = 0; $i <= $steps; $i++) {
                $t = $i / $steps;
                $x = (int) round($x0 + ($x1 - $x0) * $t);
                $z = (int) round($z0 + ($z1 - $z0) * $t);
                $y = (int) round($g + 1 + 8 * $t);
                foreach ([[0, 0], [1, 0], [0, 1], [1, 1]] as [$ox, $oz]) {
                    yield [$x + $ox, $y, $z + $oz, BaKit::concrete(DyeColor::LIGHT_GRAY)];
                }
            }
            yield from BaKit::box((int) round($x0) - 1, $g, (int) round($z0) - 1, (int) round($x0) + 2, $g, (int) round($z0) + 2, V::POLISHED_ANDESITE());
        }
        for ($deg = 0; $deg < 360; $deg += 4) {
            $a = deg2rad($deg);
            for ($rr = 5.5; $rr <= 7.0; $rr += 0.5) {
                yield [(int) round($cx + $rr * cos($a)), $g + 8, (int) round($cz + $rr * sin($a)), BaKit::concrete(DyeColor::GRAY)];
            }
        }
        // esfera: cáscara de afuera plateada, de adentro negra con estrellas; la parte de abajo, maciza
        for ($x = $cx - $r - 1; $x <= $cx + $r + 1; $x++) {
            for ($z = $cz - $r - 1; $z <= $cz + $r + 1; $z++) {
                for ($y = $cy - $r - 1; $y <= $cy + $r + 1; $y++) {
                    $d = self::dist($x - $cx, $y - $cy, $z - $cz);
                    if ($d > $r) {
                        continue;
                    }
                    $outer = self::dist($x - $cx + 1, $y - $cy, $z - $cz) > $r || self::dist($x - $cx - 1, $y - $cy, $z - $cz) > $r
                        || self::dist($x - $cx, $y - $cy + 1, $z - $cz) > $r || self::dist($x - $cx, $y - $cy - 1, $z - $cz) > $r
                        || self::dist($x - $cx, $y - $cy, $z - $cz + 1) > $r || self::dist($x - $cx, $y - $cy, $z - $cz - 1) > $r;
                    if ($outer) {
                        // franjas de paneles, como la chapa del Planetario
                        $band = ($y - $cy) % 4 === 0;
                        yield [$x, $y, $z, $band ? V::IRON() : BaKit::concrete(DyeColor::WHITE)];
                    } elseif ($y <= $floor) {
                        yield [$x, $y, $z, $y === $floor ? BaKit::concrete(DyeColor::BLACK) : BaKit::concrete(DyeColor::LIGHT_GRAY)];
                    } elseif ($d > $r - 1.6) {
                        $star = BaKit::h($x, $y, $z) % 9 === 0 && $y > $floor + 3;
                        yield [$x, $y, $z, $star ? V::SEA_LANTERN() : BaKit::concrete(DyeColor::BLACK)];
                    }
                }
            }
        }
        // Cruz del Sur (al sur) y las Tres Marías (al norte), más brillantes
        $sky = [[0.0, 0.62, 0.78], [0.0, 0.82, 0.57], [-0.16, 0.71, 0.69], [0.16, 0.70, 0.70], [0.05, 0.76, 0.65],
            [-0.12, 0.6, -0.79], [0.0, 0.6, -0.8], [0.12, 0.6, -0.79]];
        foreach ($sky as [$ux, $uy, $uz]) {
            $n = sqrt($ux * $ux + $uy * $uy + $uz * $uz);
            yield [(int) round($cx + ($r - 1.2) * $ux / $n), (int) round($cy + ($r - 1.2) * $uy / $n), (int) round($cz + ($r - 1.2) * $uz / $n), V::GLOWSTONE()];
        }
        // butacas en anillos mirando al proyector, con pasillo hacia la escalera (oeste)
        foreach ([4, 6, 8] as $ring) {
            for ($deg = 0; $deg < 360; $deg += 360 / ($ring * 6)) {
                $a = deg2rad($deg);
                $dx = (int) round($ring * cos($a));
                $dz = (int) round($ring * sin($a));
                if ($dx < 0 && abs($dz) <= 2) {
                    continue;
                }
                $facing = abs($dx) >= abs($dz) ? ($dx > 0 ? Facing::EAST : Facing::WEST) : ($dz > 0 ? Facing::SOUTH : Facing::NORTH);
                yield [$cx + $dx, $floor + 1, $cz + $dz, BaKit::stair(V::CRIMSON_STAIRS(), $facing)];
            }
        }
        // luces bajas en el piso, para no tropezar en la oscuridad
        for ($deg = 0; $deg < 360; $deg += 30) {
            $a = deg2rad($deg);
            yield [(int) round($cx + 9 * cos($a)), $floor, (int) round($cz + 9 * sin($a)), V::SEA_LANTERN()];
        }
        // proyector de estrellas: columna, brazo y dos bochas
        yield [$cx, $floor + 1, $cz, V::POLISHED_BLACKSTONE_WALL()];
        yield [$cx, $floor + 2, $cz, V::POLISHED_BLACKSTONE_WALL()];
        yield [$cx, $floor + 3, $cz, V::POLISHED_BLACKSTONE()];
        yield [$cx - 1, $floor + 3, $cz, V::IRON_BARS()];
        yield [$cx + 1, $floor + 3, $cz, V::IRON_BARS()];
        foreach ([-2, 2] as $o) {
            yield [$cx + $o, $floor + 3, $cz, BaKit::concrete(DyeColor::BLACK)];
            yield [$cx + $o, $floor + 4, $cz, V::SEA_LANTERN()];
        }
        // escalera de entrada desde la plaza (sube hacia el este y entra por abajo)
        for ($k = 0; $k < self::FLOOR; $k++) {
            $x = $cx - 14 + $k;
            for ($z = $cz - 1; $z <= $cz + 1; $z++) {
                for ($q = 0; $q < $k; $q++) {
                    yield [$x, $g + 1 + $q, $z, V::POLISHED_ANDESITE()];
                }
                yield [$x, $g + 1 + $k, $z, BaKit::stair(V::POLISHED_ANDESITE_STAIRS(), Facing::EAST)];
                for ($q = 1; $q <= 3; $q++) {
                    yield [$x, $g + 1 + $k + $q, $z, V::AIR()];
                }
            }
            foreach ([$cz - 2, $cz + 2] as $z) {
                if ($k < 6) {
                    yield [$x, $g + 2 + $k, $z, V::IRON_BARS()];       // baranda afuera
                }
            }
        }
        // baranda alrededor del hueco de la escalera, dentro de la sala
        for ($x = $cx - 6; $x <= $cx - 3; $x++) {
            foreach ([$cz - 2, $cz + 2] as $z) {
                yield [$x, $floor + 1, $z, V::DARK_OAK_FENCE()];
            }
        }
        // marquesina de entrada
        yield from BaKit::box($cx - 16, $g + 8, $cz - 2, $cx - 14, $g + 8, $cz + 2, V::SMOOTH_QUARTZ_SLAB());
    }

    private static function meteorite(int $x, int $g, int $z): \Generator {
        yield from BaKit::box($x - 2, $g + 1, $z - 2, $x + 2, $g + 1, $z + 2, V::POLISHED_ANDESITE());
        foreach ([[0, 2, 0], [1, 2, 0], [0, 2, 1], [-1, 2, 0], [0, 3, 0], [1, 3, 1], [0, 2, -1], [1, 2, 1]] as $i => [$dx, $dy, $dz]) {
            yield [$x + $dx, $g + $dy, $z + $dz, $i % 3 === 0 ? V::IRON_ORE() : V::BLACKSTONE()];
        }
    }

    // ───────────────────────────── lago y Rosedal ─────────────────────────────

    private static function lake(int $g): \Generator {
        // lago irregular al suroeste, con orilla de piedra y un puente de madera
        $lx = 236;
        $lz = 182;
        for ($x = 206; $x <= 268; $x++) {
            for ($z = 170; $z <= 196; $z++) {
                $e = (($x - $lx) / 28) ** 2 + (($z - $lz) / 11) ** 2 + (BaKit::h($x, 1, $z) % 7) / 100;
                if ($e > 1.06) {
                    continue;
                }
                if ($e > 0.9) {
                    yield [$x, $g, $z, V::STONE_BRICKS()];
                    continue;
                }
                yield [$x, $g, $z, V::WATER()];
                yield [$x, $g - 1, $z, $e > 0.6 ? V::WATER() : V::SAND()];
                yield [$x, $g - 2, $z, V::SAND()];
            }
        }
        // puente blanco con barandas
        for ($z = 168; $z <= 196; $z++) {
            for ($x = 228; $x <= 230; $x++) {
                yield [$x, $g + 1, $z, $x === 229 ? V::BIRCH_PLANKS() : V::BIRCH_PLANKS()];
                yield [$x, $g + 2, $z, V::AIR()];
            }
            yield [227, $g + 2, $z, V::BIRCH_FENCE()];
            yield [231, $g + 2, $z, V::BIRCH_FENCE()];
        }
        yield from BaKit::air(227, $g + 2, 168, 231, $g + 2, 168);
        yield from BaKit::air(227, $g + 2, 196, 231, $g + 2, 196);
        // botes de pedal en el lago
        foreach ([[218, 178], [248, 186], [256, 178]] as [$x, $z]) {
            yield [$x, $g + 1, $z, BaKit::concrete(DyeColor::RED)];
            yield [$x + 1, $g + 1, $z, BaKit::concrete(DyeColor::WHITE)];
        }
        // muelle
        yield from BaKit::box(240, $g + 1, 168, 243, $g + 1, 173, V::SPRUCE_PLANKS());
    }

    private static function rosedal(int $g): \Generator {
        // canteros de rosas en cuadrícula, senderos, pérgola blanca y glorieta
        $flowers = [V::POPPY(), V::RED_TULIP(), V::PINK_TULIP(), V::WHITE_TULIP(), V::ORANGE_TULIP(), V::PEONY()];
        for ($x = 272; $x <= 298; $x++) {
            for ($z = 170; $z <= 196; $z++) {
                $path = ($x - 272) % 6 < 2 || ($z - 170) % 6 < 2;
                if ($path) {
                    yield [$x, $g, $z, self::brick($x, $z)];
                    continue;
                }
                yield [$x, $g, $z, V::GRASS()];
                $f = $flowers[BaKit::h($x, 2, $z) % 5];
                yield [$x, $g + 1, $z, $f];
            }
        }
        // borde de cerco bajo
        for ($x = 271; $x <= 299; $x++) {
            foreach ([169, 197] as $z) {
                if ($x < 283 || $x > 287) {
                    yield [$x, $g + 1, $z, V::OAK_LEAVES()->setNoDecay(true)];
                }
            }
        }
        // pérgola blanca sobre el sendero de entrada (x 284..285)
        for ($z = 170; $z <= 194; $z += 2) {
            foreach ([283, 286] as $x) {
                for ($y = $g + 1; $y <= $g + 3; $y++) {
                    yield [$x, $y, $z, V::BIRCH_FENCE()];
                }
            }
            for ($x = 283; $x <= 286; $x++) {
                yield [$x, $g + 4, $z, V::BIRCH_PLANKS()];
            }
        }
        for ($z = 170; $z <= 194; $z++) {
            yield [283, $g + 4, $z, V::BIRCH_SLAB()];
            yield [286, $g + 4, $z, V::BIRCH_SLAB()];
            if ($z % 2 === 1) {
                yield [284, $g + 4, $z, V::FLOWERING_AZALEA_LEAVES()->setNoDecay(true)];
            }
        }
        // glorieta en el centro
        $gx = 291;
        $gz = 183;
        foreach ([[-2, -2], [2, -2], [-2, 2], [2, 2]] as [$dx, $dz]) {
            for ($y = $g + 1; $y <= $g + 3; $y++) {
                yield [$gx + $dx, $y, $gz + $dz, V::QUARTZ_PILLAR()];
            }
        }
        yield from BaKit::box($gx - 2, $g, $gz - 2, $gx + 2, $g, $gz + 2, V::SMOOTH_QUARTZ());
        yield from BaKit::air($gx - 1, $g + 1, $gz - 1, $gx + 1, $g + 3, $gz + 1);
        yield from BaKit::box($gx - 2, $g + 4, $gz - 2, $gx + 2, $g + 4, $gz + 2, V::SMOOTH_QUARTZ_SLAB());
        yield [$gx, $g + 5, $gz, V::SMOOTH_QUARTZ()];
        yield [$gx, $g + 3, $gz, BaKit::hanging()];
        yield [$gx, $g + 4, $gz, V::CHAIN()];
    }

    private static function trees(int $g): \Generator {
        // jacarandás violetas y palos borrachos rosados a lo largo de los caminos y alrededor de la plaza
        $spots = [[210, 100], [222, 100], [234, 100], [214, 114], [226, 116], [238, 114], [262, 104], [274, 100],
            [286, 108], [296, 98], [268, 120], [284, 124], [296, 136], [210, 130], [214, 146], [212, 158],
            [286, 150], [296, 160], [262, 128], [238, 160], [262, 160], [208, 176], [268, 192], [204, 194]];
        foreach ($spots as $i => [$x, $z]) {
            yield from match ($i % 3) {
                0 => BaKit::jacaranda($x, $g + 1, $z),
                1 => BaKit::lapacho($x, $g + 1, $z),
                default => BaKit::platano($x, $g + 1, $z),
            };
        }
    }
}
