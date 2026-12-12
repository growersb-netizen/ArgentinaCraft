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
 * El Parque General San Martín: los Portones de hierro sobre la avenida, el lago, el rosedal, el Teatro Griego
 * (donde se hace la Fiesta de la Vendimia) y el Cerro de la Gloria, con el monumento al Ejército de los Andes arriba.
 * Coordenadas: x crece al este, z al sur. El piso es el nivel del pasto ($g).
 */
final class MendozaParque {

    public const HILL_X = 2;
    public const HILL_Z = -104;
    public const HILL_R = 16;
    public const HILL_H = 16;
    private const PLATEAU = 7;
    /** Centro del Teatro Griego: el escenario queda al sur y las gradas al norte, subiendo hacia el cerro. */
    public const STAGE_X = 2;
    public const STAGE_Z = -70;

    private static ?array $pathCache = null;

    private static function h(int $x, int $y, int $z): int {
        return crc32("par" . "que" . $x . "," . $y . "," . $z) % 1000;
    }

    public static function ops(int $g): \Generator {
        yield from self::grounds($g);
        yield from self::portones($g);
        yield from self::lago($g);
        yield from self::rosedal($g);
        yield from self::teatroGriego($g);
        yield from self::cerro($g);
        yield from self::monumento($g);
    }

    private static function walkway(int $x, int $z): Block {
        return self::h($x, 2, $z) < 300 ? V::GRANITE() : BaKit::clay(DyeColor::ORANGE);
    }

    /** Caminos de polvo de ladrillo, árboles y faroles. */
    private static function grounds(int $g): \Generator {
        // camino principal: de los portones hasta el lago
        for ($x = -12; $x <= 26; $x++) {
            for ($z = -58; $z <= -56; $z++) {
                yield [$x, $g, $z, self::walkway($x, $z)];
            }
        }
        // del camino principal al teatro, y por el este hasta el pie del cerro
        for ($z = -63; $z <= -59; $z++) {
            for ($x = 1; $x <= 3; $x++) {
                yield [$x, $g, $z, self::walkway($x, $z)];
            }
        }
        for ($z = -102; $z <= -59; $z++) {
            for ($x = 19; $x <= 21; $x++) {
                yield [$x, $g, $z, self::walkway($x, $z)];
            }
        }
        // plátanos al costado del camino y eucaliptos altos
        foreach ([[-8, -60], [8, -60], [16, -60], [-10, -64], [14, -64]] as [$x, $z]) {
            yield from BaKit::platano($x, $g + 1, $z);
        }
        foreach ([[24, -70], [24, -86], [16, -80], [-12, -66], [-12, -80], [24, -98]] as [$x, $z]) {
            yield from BaKit::roundTree($x, $g + 1, $z, 9, V::BIRCH_LOG(), V::OAK_LEAVES()->setNoDecay(true), 2);
        }
        foreach ([-4, 4, 12, 18] as $x) {
            yield from BaKit::streetLamp($x, $g + 1, -59);
        }
        foreach ([-66, -78, -90] as $z) {
            yield from BaKit::streetLamp(22, $g + 1, $z);
        }
        foreach ([[10, -59, true, Facing::SOUTH], [-2, -55, true, Facing::SOUTH], [18, -55, true, Facing::SOUTH]] as [$x, $z, $alongX, $face]) {
            yield from BaKit::bench($x, $g + 1, $z, $alongX, $face);
        }
    }

    /** Los Portones del Parque: dos pilares de piedra y rejas de hierro con dorados, abiertas hacia adentro. */
    private static function portones(int $g): \Generator {
        foreach ([-61, -53] as $z0) {
            for ($x = 25; $x <= 26; $x++) {
                for ($z = $z0; $z <= $z0 + 1; $z++) {
                    for ($y = $g + 1; $y <= $g + 8; $y++) {
                        yield [$x, $y, $z, $y === $g + 1 || $y === $g + 8 ? V::POLISHED_ANDESITE() : V::STONE_BRICKS()];
                    }
                }
            }
            yield [25, $g + 9, $z0, V::STONE_BRICK_WALL()];
            yield [26, $g + 9, $z0 + 1, V::STONE_BRICK_WALL()];
            yield [25, $g + 10, $z0, V::LANTERN()];
            yield [26, $g + 10, $z0 + 1, V::LANTERN()];
            yield [26, $g + 9, $z0, V::GOLD()];
        }
        // el arco de hierro de arriba con su escudo dorado
        for ($z = -59; $z <= -54; $z++) {
            $arch = $z === -59 || $z === -54 ? 7 : ($z === -58 || $z === -55 ? 8 : 9);
            for ($y = $g + 7; $y <= $g + $arch; $y++) {
                yield [26, $y, $z, V::IRON_BARS()];
            }
        }
        yield [26, $g + 9, -57, V::GOLD()];
        yield [26, $g + 9, -56, V::GOLD()];
        yield [26, $g + 10, -57, V::END_ROD()];
        // las dos hojas de la reja, abiertas contra los pilares
        foreach ([-59, -54] as $z) {
            for ($x = 22; $x <= 24; $x++) {
                for ($y = $g + 1; $y <= $g + 5; $y++) {
                    yield [$x, $y, $z, $y === $g + 5 && $x === 23 ? V::GOLD() : V::IRON_BARS()];
                }
            }
        }
        // puentecito sobre la acequia de la avenida
        for ($z = -58; $z <= -56; $z++) {
            yield [27, $g, $z, self::walkway(27, $z)];
            yield [28, $g, $z, self::walkway(28, $z)];
            yield [29, $g, $z, self::walkway(29, $z)];
            yield [30, $g, $z, V::STONE_BRICK_SLAB()];
        }
    }

    /** El lago del parque, con un puente de madera y una isla con un sauce. */
    private static function lago(int $g): \Generator {
        for ($x = -12; $x <= 12; $x++) {
            for ($z = -54; $z <= -47; $z++) {
                $edge = $x === -12 || $x === 12 || $z === -54 || $z === -47;
                $island = $x >= 6 && $x <= 8 && $z >= -51 && $z <= -50;
                if ($island) {
                    yield [$x, $g, $z, V::GRASS()];
                    continue;
                }
                yield [$x, $g - 1, $z, V::DIRT()];
                yield [$x, $g, $z, $edge ? V::STONE_BRICKS() : V::WATER()];
                if (!$edge && self::h($x, 5, $z) < 40) {
                    yield [$x, $g + 1, $z, V::LILY_PAD()];
                }
            }
        }
        // sauce llorón en la isla
        for ($y = $g + 1; $y <= $g + 4; $y++) {
            yield [7, $y, -51, V::DARK_OAK_LOG()];
        }
        for ($dx = -2; $dx <= 2; $dx++) {
            for ($dz = -2; $dz <= 2; $dz++) {
                if (abs($dx) + abs($dz) > 3) {
                    continue;
                }
                yield [7 + $dx, $g + 5, -51 + $dz, V::OAK_LEAVES()->setNoDecay(true)];
                if (abs($dx) === 2 || abs($dz) === 2) {
                    yield [7 + $dx, $g + 4, -51 + $dz, V::OAK_LEAVES()->setNoDecay(true)];
                }
            }
        }
        // puente de madera que cruza el lago (de norte a sur)
        for ($z = -55; $z <= -46; $z++) {
            yield [0, $g, $z, V::SPRUCE_PLANKS()];
            yield [1, $g, $z, V::SPRUCE_PLANKS()];
            if ($z > -55 && $z < -46) {
                yield [-1, $g + 1, $z, V::SPRUCE_FENCE()];
                yield [2, $g + 1, $z, V::SPRUCE_FENCE()];
            }
        }
        yield [-1, $g + 2, -51, V::LANTERN()];
        yield [2, $g + 2, -51, V::LANTERN()];
    }

    /** El rosedal: canteros redondos de rosas alrededor de una pérgola. */
    private static function rosedal(int $g): \Generator {
        $cx = 19;
        $cz = -50;
        for ($x = 14; $x <= 24; $x++) {
            for ($z = -54; $z <= -46; $z++) {
                $d = sqrt(($x - $cx) ** 2 + ($z - $cz) ** 2);
                $ring = $d >= 3 && $d < 4.2;
                yield [$x, $g, $z, $ring ? V::GRASS() : self::walkway($x, $z)];
                if ($ring && !($x === $cx || $z === $cz)) {
                    $kind = self::h($x, 3, $z) % 3;
                    $flower = static fn() => match ($kind) { 0 => V::ROSE_BUSH(), 1 => V::PEONY(), default => V::LILAC() };
                    yield [$x, $g + 1, $z, $flower()];
                    $top = $flower();
                    $top->setTop(true);
                    yield [$x, $g + 2, $z, $top];
                }
            }
        }
        // pérgola blanca en el medio
        foreach ([[-1, -1], [1, -1], [-1, 1], [1, 1]] as [$dx, $dz]) {
            for ($y = $g + 1; $y <= $g + 3; $y++) {
                yield [$cx + $dx, $y, $cz + $dz, V::QUARTZ_PILLAR()];
            }
        }
        for ($dx = -1; $dx <= 1; $dx++) {
            for ($dz = -1; $dz <= 1; $dz++) {
                yield [$cx + $dx, $g + 4, $cz + $dz, $dx === 0 && $dz === 0 ? V::QUARTZ_SLAB() : V::FLOWERING_AZALEA_LEAVES()->setNoDecay(true)];
            }
        }
        yield [$cx, $g + 3, $cz, BaKit::hanging()];
    }

    /** El Teatro Griego: escenario de piedra y gradas en semicírculo que suben hacia el cerro. */
    private static function teatroGriego(int $g): \Generator {
        $cx = self::STAGE_X;
        $cz = self::STAGE_Z;
        // gradas: anillos de radio 6 a 14 en la mitad norte, cada uno un escalón más alto
        for ($x = $cx - 15; $x <= $cx + 15; $x++) {
            for ($z = $cz - 15; $z <= $cz; $z++) {
                $d = sqrt(($x - $cx) ** 2 + ($z - $cz) ** 2);
                if ($d < 6 || $d >= 15) {
                    continue;
                }
                $row = (int) floor($d) - 6;
                $aisle = abs($x - $cx) <= 1;
                for ($y = $g + 1; $y <= $g + $row; $y++) {
                    yield [$x, $y, $z, V::STONE()];
                }
                $top = $g + $row + 1;
                yield [$x, $top, $z, $aisle ? V::STONE_BRICKS() : ($row % 2 === 0 ? V::SMOOTH_STONE() : V::POLISHED_ANDESITE())];
                for ($y = $top + 1; $y <= $top + 3; $y++) {
                    yield [$x, $y, $z, V::AIR()];
                }
            }
        }
        // la orquesta (el semicírculo de abajo) y el escenario levantado
        for ($x = $cx - 6; $x <= $cx + 6; $x++) {
            for ($z = $cz - 6; $z <= $cz + 6; $z++) {
                $d = sqrt(($x - $cx) ** 2 + ($z - $cz) ** 2);
                if ($z <= $cz && $d < 6) {
                    yield [$x, $g, $z, ($x + $z) % 2 === 0 ? V::POLISHED_ANDESITE() : V::SMOOTH_STONE()];
                }
            }
        }
        for ($x = $cx - 7; $x <= $cx + 7; $x++) {
            for ($z = $cz + 1; $z <= $cz + 6; $z++) {
                yield [$x, $g + 1, $z, $z === $cz + 1 ? V::SMOOTH_STONE_SLAB() : V::SPRUCE_PLANKS()];
            }
            // pared del fondo del escenario, con arcos y los colores de la Vendimia
            for ($y = $g + 2; $y <= $g + 8; $y++) {
                $arch = in_array($x, [$cx - 4, $cx, $cx + 4], true) && $y <= $g + 4;
                yield [$x, $y, $cz + 7, $arch ? V::AIR() : ($y === $g + 8 ? V::STONE_BRICK_SLAB() : V::STONE_BRICKS())];
            }
            yield [$x, $g + 1, $cz + 7, V::STONE_BRICKS()];
            yield [$x, $g + 7, $cz + 6, BaKit::wool($x % 2 === 0 ? DyeColor::PURPLE : DyeColor::LIME)];
        }
        // el trono de la Reina de la Vendimia
        yield [$cx, $g + 2, $cz + 5, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::NORTH)];
        yield [$cx, $g + 3, $cz + 6, V::GOLD()];
        yield [$cx - 1, $g + 2, $cz + 5, BaKit::wool(DyeColor::PURPLE)];
        yield [$cx + 1, $g + 2, $cz + 5, BaKit::wool(DyeColor::PURPLE)];
        // torres de luces a los costados
        foreach ([$cx - 15, $cx + 15] as $x) {
            for ($y = $g + 1; $y <= $g + 10; $y++) {
                yield [$x, $y, $cz + 2, V::IRON_BARS()];
            }
            yield [$x, $g + 11, $cz + 2, V::SEA_LANTERN()];
        }
    }

    // ------------------------------------------------------------------ Cerro de la Gloria

    /** Alto del cerro (bloques sobre el pasto); arriba tiene una explanada plana. */
    public static function hillHeight(int $x, int $z): int {
        $d = sqrt(($x - self::HILL_X) ** 2 + ($z - self::HILL_Z) ** 2);
        if ($d >= self::HILL_R) {
            return 0;
        }
        if ($d <= self::PLATEAU) {
            return self::HILL_H;
        }
        $t = ($d - self::PLATEAU) / (self::HILL_R - self::PLATEAU);
        return max(1, (int) round(self::HILL_H * (1 - $t ** 1.25)));
    }

    private static function pathPoint(float $u): array {
        $theta = -$u * 2 * M_PI * 1.15;
        $r = (1 - $u) * (self::HILL_R - 1.2) + $u * (self::PLATEAU + 0.5);
        return [self::HILL_X + cos($theta) * $r, self::HILL_Z + sin($theta) * $r];
    }

    /** El camino de subida: arranca al pie del lado este y da vuelta por el norte hasta la cima. */
    public static function path(): array {
        if (self::$pathCache !== null) {
            return self::$pathCache;
        }
        $cells = [];
        for ($i = 0; $i <= 900; $i++) {
            [$fx, $fz] = self::pathPoint($i / 900);
            $x = (int) round($fx);
            $z = (int) round($fz);
            foreach ([[0, 0], [-1, 0], [0, -1], [-1, -1]] as [$a, $b]) {
                $cells[($x + $a) . "," . ($z + $b)] = [$x + $a, $z + $b];
            }
        }
        return self::$pathCache = $cells;
    }

    private static function cerro(int $g): \Generator {
        $path = self::path();
        for ($x = self::HILL_X - self::HILL_R; $x <= self::HILL_X + self::HILL_R; $x++) {
            for ($z = self::HILL_Z - self::HILL_R; $z <= self::HILL_Z + self::HILL_R; $z++) {
                $h = self::hillHeight($x, $z);
                if ($h <= 0) {
                    continue;
                }
                for ($y = $g + 1; $y < $g + $h; $y++) {
                    yield [$x, $y, $z, self::h($x, $y, $z) < 150 ? V::ANDESITE() : V::DIRT()];
                }
                $onPath = isset($path[$x . "," . $z]);
                $top = $h >= self::HILL_H ? V::POLISHED_ANDESITE() : ($onPath ? self::walkway($x, $z) : V::GRASS());
                yield [$x, $g + $h, $z, $top];
                if ($onPath || $h >= self::HILL_H) {
                    continue;
                }
                $r = self::h($x, 9, $z);
                if ($r < 22 && !self::nearPath($x, $z, $path, 2)) {
                    yield from self::pine($x, $g + $h + 1, $z);
                } elseif ($r < 60) {
                    yield [$x, $g + $h + 1, $z, V::COBBLESTONE()];
                } elseif ($r < 160) {
                    yield [$x, $g + $h + 1, $z, V::TALL_GRASS()];
                } elseif ($r < 185) {
                    yield [$x, $g + $h + 1, $z, V::DANDELION()];
                }
            }
        }
        // faroles a lo largo de la subida
        $i = 0;
        foreach ($path as [$x, $z]) {
            if (++$i % 45 !== 0) {
                continue;
            }
            $dx = $x - self::HILL_X;
            $dz = $z - self::HILL_Z;
            $len = max(1.0, sqrt($dx * $dx + $dz * $dz));
            $px = (int) round($x + $dx / $len * 2);
            $pz = (int) round($z + $dz / $len * 2);
            if (isset($path[$px . "," . $pz]) || ($h = self::hillHeight($px, $pz)) <= 0 || $h >= self::HILL_H) {
                continue;
            }
            yield [$px, $g + $h + 1, $pz, V::STONE_BRICK_WALL()];
            yield [$px, $g + $h + 2, $pz, V::LANTERN()];
        }
        // baranda alrededor de la explanada, abierta donde llega el camino
        for ($a = 0; $a < 360; $a += 4) {
            $x = (int) round(self::HILL_X + cos(deg2rad($a)) * (self::PLATEAU + 0.3));
            $z = (int) round(self::HILL_Z + sin(deg2rad($a)) * (self::PLATEAU + 0.3));
            if (self::nearPath($x, $z, $path, 1)) {
                continue;
            }
            yield [$x, $g + self::HILL_H + 1, $z, V::STONE_BRICK_WALL()];
        }
    }

    private static function nearPath(int $x, int $z, array $path, int $r): bool {
        for ($a = -$r; $a <= $r; $a++) {
            for ($b = -$r; $b <= $r; $b++) {
                if (isset($path[($x + $a) . "," . ($z + $b)])) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function pine(int $x, int $y, int $z): \Generator {
        for ($i = 0; $i < 5; $i++) {
            yield [$x, $y + $i, $z, V::SPRUCE_LOG()];
        }
        $leaves = V::SPRUCE_LEAVES()->setNoDecay(true);
        foreach ([[2, 1], [3, 1], [4, 0], [5, 0]] as [$dy, $r]) {
            for ($a = -$r; $a <= $r; $a++) {
                for ($b = -$r; $b <= $r; $b++) {
                    if (($a !== 0 || $b !== 0) && abs($a) + abs($b) <= $r + 1) {
                        yield [$x + $a, $y + $dy, $z + $b, $leaves];
                    }
                }
            }
        }
        yield [$x, $y + 5, $z, $leaves];
        yield [$x, $y + 6, $z, $leaves];
    }

    /**
     * El monumento al Ejército de los Andes: base de piedra escalonada, el grupo de bronce con San Martín a caballo
     * mirando al sur, el cóndor con las alas abiertas y arriba de todo la Libertad con las cadenas rotas.
     */
    private static function monumento(int $g): \Generator {
        $cx = self::HILL_X;
        $cz = self::HILL_Z;
        $t = $g + self::HILL_H;
        $bronze = static fn(): Block => V::COPPER()->setOxidation(CopperOxidation::WEATHERED);
        $dark = static fn(): Block => V::COPPER()->setOxidation(CopperOxidation::EXPOSED);
        // base escalonada
        foreach ([[4, 1, 1], [3, 2, 2], [2, 3, 7], [1, 8, 11]] as [$r, $y1, $y2]) {
            for ($dx = -$r; $dx <= $r; $dx++) {
                for ($dz = -$r; $dz <= $r; $dz++) {
                    for ($y = $t + $y1; $y <= $t + $y2; $y++) {
                        $b = $y === $t + $y2 && $r <= 2 ? V::POLISHED_ANDESITE() : V::STONE_BRICKS();
                        yield [$cx + $dx, $y, $cz + $dz, $b];
                    }
                }
            }
        }
        // escalones de subida a la base por el sur
        for ($dx = -1; $dx <= 1; $dx++) {
            yield [$cx + $dx, $t + 1, $cz + 5, BaKit::stair(V::STONE_BRICK_STAIRS(), Facing::NORTH)];
        }
        // relieves de bronce en las cuatro caras de la columna (la marcha por la cordillera)
        foreach ([[0, -2], [0, 2], [-2, 0], [2, 0]] as [$sx, $sz]) {
            for ($k = -1; $k <= 1; $k++) {
                for ($y = $t + 4; $y <= $t + 5; $y++) {
                    $x = $cx + $sx + ($sz !== 0 ? $k : 0);
                    $z = $cz + $sz + ($sx !== 0 ? $k : 0);
                    yield [$x, $y, $z, ($k + $y) % 2 === 0 ? $dark() : $bronze()];
                }
            }
        }
        // San Martín a caballo, parado sobre el escalón, adelante de la columna y mirando al sur
        $hz = $cz + 3;
        yield [$cx - 1, $t + 3, $hz, $bronze()];
        yield [$cx + 1, $t + 3, $hz, $bronze()];
        for ($x = $cx - 1; $x <= $cx + 1; $x++) {
            yield [$x, $t + 4, $hz, $bronze()];
        }
        yield [$cx, $t + 5, $hz + 1, $bronze()];
        yield [$cx, $t + 6, $hz + 1, $dark()];
        yield [$cx, $t + 5, $hz, $dark()];
        yield [$cx, $t + 6, $hz, $dark()];
        yield [$cx, $t + 7, $hz, $bronze()];
        yield [$cx + 1, $t + 6, $hz, $dark()];
        yield [$cx + 1, $t + 7, $hz, V::END_ROD()];
        // el cóndor con las alas abiertas en la cara sur de la columna
        for ($dx = -4; $dx <= 4; $dx++) {
            $y = $t + 9 + (abs($dx) >= 3 ? 1 : 0);
            yield [$cx + $dx, $y, $cz + 2, abs($dx) <= 1 ? BaKit::wool(DyeColor::WHITE) : BaKit::wool(DyeColor::BLACK)];
        }
        yield [$cx, $t + 10, $cz + 2, BaKit::wool(DyeColor::BLACK)];
        yield [$cx, $t + 11, $cz + 2, BaKit::wool(DyeColor::GRAY)];
        // la Libertad arriba de todo, con los brazos abiertos y las cadenas rotas
        for ($y = $t + 12; $y <= $t + 14; $y++) {
            yield [$cx, $y, $cz, $bronze()];
        }
        yield [$cx, $t + 15, $cz, $dark()];
        foreach ([-1, 1] as $s) {
            yield [$cx + $s, $t + 14, $cz, $bronze()];
            yield [$cx + 2 * $s, $t + 15, $cz, $bronze()];
            yield [$cx + 2 * $s, $t + 14, $cz, V::CHAIN()];
        }
        yield [$cx, $t + 16, $cz, V::END_ROD()];
        // banderas a los costados de la explanada
        yield from BaKit::flagpole($cx - 6, $t + 1, $cz + 2, 6, 3);
        yield from BaKit::flagpole($cx + 5, $t + 1, $cz - 3, 6, 3);
    }
}
