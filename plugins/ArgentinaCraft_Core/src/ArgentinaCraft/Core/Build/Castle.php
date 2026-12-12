<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\utils\MobHeadType;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\data\bedrock\block\BlockLegacyMetadata as Meta;
use pocketmine\math\Facing;

/**
 * El Castillo y las Minas: un mundo propio con un castillo completo arriba
 * (foso, murallas con adarve, cuatro torres con escalera caracol, torre del homenaje
 * de tres pisos y patio de armas) y un mundo subterráneo debajo
 * (mazmorras, gran caverna con lago, río de lava y geoda, minas con carrito y sala del tesoro).
 *
 * Coordenadas: x crece al este, z crece al sur. $g es la altura del pasto.
 * El subsuelo está a self::DEPTH bloques por debajo ($l = piso de las minas).
 */
final class Castle {

    public const WORLD = "castillo";
    /** Mundo plano con 58 capas de piedra para poder excavar en serio. Pasto en y=63. */
    public const PRESET = "2;bedrock,58xstone,4xdirt,grass;1;";
    public const META = "castillo:v2";
    public const BOUNDS = [-52, -92, 48, 50];
    public const DEPTH = 24;
    public const SPAWN = [0, 46];
    public const RIDE = "mina";
    /** Donde queda parado el jugador al bajarse del carrito: [x, dy, z]. */
    public const RIDE_RETURN = [-2, -24, -43];
    public const TREASURE_REWARD = 60;

    /** [x, dy, z, título, detalle, acción] — y = pasto + 1 + dy. */
    public const SIGNS = [
        [3, 0, 45, "Castillo", "Bienvenido", ""],
        [-3, 0, 45, "Volver al HUB", "Tocá: viajar", "hub"],
        [-15, 0, 5, "Minas", "Bajá por acá", ""],
        [4, 0, -2, "Gran salón", "Entrá", ""],
        [6, 0, -17, "Trono", "del rey", ""],
        [0, 8, -5, "Biblioteca", "Piso 2", ""],
        [0, 15, -5, "Cuarto", "del rey", ""],
        [0, 22, -5, "Terraza", "Mirá el reino", ""],
        [-21, -24, -24, "Mazmorras", "del castillo", ""],
        [-8, -24, -30, "Gran caverna", "Seguí derecho", ""],
        [-2, -24, -44, "Carrito minero", "Tocá: subir", "ride"],
        [26, -24, -36, "Río de lava", "No te acerques", ""],
        [34, -24, -38, "Geoda", "Amatistas", ""],
        [8, -24, -33, "Lago oscuro", "Agua de mina", ""],
        [-13, -24, -78, "Tesoro", "Tocá: premio", "treasure"],
    ];

    /** Cavernas: centro y radios del domo. */
    private const CAVE = [15, -40, 25, 20, 16];
    /** Esquinas del recorrido del carrito (también llevan rieles). */
    private const RIDE_CORNERS = [[-2, -46], [-40, -46], [-40, -70], [15, -70], [15, -46], [-2, -46]];

    /** Puerta del castillo en el HUB: camino desde la plaza, torre de entrada y pad que lleva al castillo. */
    public const HUB_META = "castillo:hub-gate:v1";
    public const HUB_BOUNDS = [-11, 25, 11, 52];
    public const HUB_PAD = [0, 45];
    public const HUB_SIGNS = [[3, 28, "El Castillo", "Seguí el camino"], [-4, 39, "El Castillo", "Pisá el portal"]];

    public static function hubGateOps(int $g): \Generator {
        [$px, $pz] = self::HUB_PAD;
        // camino de piedra desde el borde de la plaza, con faroles
        for ($z = 27; $z <= 41; $z++) {
            for ($x = -2; $x <= 2; $x++) {
                yield [$x, $g, $z, abs($x) === 2 ? V::POLISHED_ANDESITE() : self::stone($x, $g, $z)];
            }
            if ($z % 4 === 1) {
                yield from self::post(-3, $g + 1, $z);
                yield from self::post(3, $g + 1, $z);
            }
        }
        // torre de entrada: muros de x -7..7, z 42..48
        for ($x = -7; $x <= 7; $x++) {
            for ($z = 42; $z <= 48; $z++) {
                for ($y = $g; $y <= $g + 11; $y++) {
                    $inPassage = abs($x) <= 2 && $y >= $g + 1 && $y <= $g + 5;
                    $inside = abs($x) <= 6 && $z >= 43 && $z <= 47 && $y >= $g + 7 && $y <= $g + 10;
                    if ($y === $g) {
                        yield [$x, $y, $z, abs($x) <= 2 ? V::SMOOTH_STONE() : self::stone($x, $y, $z)];
                    } elseif ($inPassage || $inside) {
                        yield [$x, $y, $z, V::AIR()];
                    } else {
                        yield [$x, $y, $z, ($y === $g + 6 && abs($x) <= 3 && ($z === 42 || $z === 48)) ? V::CHISELED_STONE_BRICKS() : self::stone($x, $y, $z)];
                    }
                }
                // almenas
                if ((abs($x) === 7 || $z === 42 || $z === 48)) {
                    yield [$x, $g + 12, $z, ($x + $z) % 2 === 0 ? self::stone($x, $g + 12, $z) : V::AIR()];
                }
            }
        }
        // ventanitas con rejas sobre el arco
        foreach ([-5, 5] as $x) {
            foreach ([42, 48] as $z) {
                yield [$x, $g + 8, $z, V::IRON_BARS()];
                yield [$x, $g + 9, $z, V::IRON_BARS()];
            }
        }
        // pad del portal: celeste con sol en el centro, y luces del pasadizo
        for ($x = $px - 2; $x <= $px + 2; $x++) {
            for ($z = $pz - 2; $z <= $pz + 2; $z++) {
                yield [$x, $g, $z, ($x === $px && $z === $pz) ? V::GLOWSTONE() : self::concrete(DyeColor::LIGHT_BLUE)];
            }
        }
        foreach ([[-3, 43], [3, 43], [-3, 47], [3, 47]] as [$x, $z]) {
            yield [$x, $g + 4, $z, V::LANTERN()->setHanging(true)];
        }
        // rastrillo levantado
        for ($x = -2; $x <= 2; $x++) {
            yield [$x, $g + 5, 42, V::IRON_BARS()];
        }
        // dos torres redondas a los costados, con techo cónico y bandera
        foreach ([-9, 9] as $cx) {
            $cz = 45;
            for ($y = $g; $y <= $g + 17; $y++) {
                for ($x = $cx - 3; $x <= $cx + 3; $x++) {
                    for ($z = $cz - 3; $z <= $cz + 3; $z++) {
                        $d = sqrt(($x - $cx) ** 2 + ($z - $cz) ** 2);
                        if ($d <= 3.2) {
                            $win = $d > 2.4 && ($y === $g + 10 || $y === $g + 11) && ($x === $cx || $z === $cz);
                            yield [$x, $y, $z, $win ? V::GLASS_PANE() : self::stone($x, $y, $z)];
                        }
                    }
                }
            }
            for ($k = 0; $k <= 5; $k++) {
                $r = 3.6 - $k * 0.65;
                for ($x = $cx - 4; $x <= $cx + 4; $x++) {
                    for ($z = $cz - 4; $z <= $cz + 4; $z++) {
                        if (sqrt(($x - $cx) ** 2 + ($z - $cz) ** 2) <= $r) {
                            yield [$x, $g + 18 + $k, $z, V::DEEPSLATE_TILES()];
                        }
                    }
                }
            }
            for ($y = $g + 24; $y <= $g + 27; $y++) {
                yield [$cx, $y, $cz, V::OAK_FENCE()];
            }
            yield from self::flag(fn(int $dx, int $dy): array => [$cx + 1 + $dx, $g + 25 + $dy, $cz]);
        }
        // nombre arriba del arco
        yield [0, $g + 7, 41, V::GOLD()];
    }

    public static function ops(int $g): \Generator {
        $l = $g - self::DEPTH;
        yield from self::cavern($l);
        yield from self::dungeon($l);
        yield from self::mines($l);
        yield from self::vault($l);
        yield from self::outside($g);
        yield from self::moat($g);
        yield from self::walls($g);
        foreach ([[-1, -1], [1, -1], [-1, 1], [1, 1]] as [$sx, $sz]) {
            yield from self::tower(23 * $sx, 23 * $sz, $sx, $sz, $g);
        }
        yield from self::gatehouse($g);
        yield from self::courtyard($g);
        yield from self::keep($g);
        yield from self::stairsDown($g, $l);
    }

    /** Recorrido del carrito, en la misma convención que AdventureSites::route (y relativa al pasto). */
    public static function rideRoute(): array {
        $y = 1 - self::DEPTH;
        return AdventureSites::line(array_map(static fn(array $c): array => [$c[0], $y, $c[1]], self::RIDE_CORNERS));
    }

    // ------------------------------------------------------------------ utilidades

    private static function h(int $x, int $y, int $z): int {
        return crc32($x . "," . $y . "," . $z) % 1000;
    }

    /** Ladrillo de piedra con musgo y grietas, como un castillo viejo de verdad. */
    private static function stone(int $x, int $y, int $z): Block {
        $r = self::h($x, $y, $z);
        return match (true) {
            $r < 120 => V::MOSSY_STONE_BRICKS(),
            $r < 220 => V::CRACKED_STONE_BRICKS(),
            $r < 240 => V::STONE_BRICKS(),
            default => V::STONE_BRICKS(),
        };
    }

    private static function wool(DyeColor $c): Block { return V::WOOL()->setColor($c); }
    private static function concrete(DyeColor $c): Block { return V::CONCRETE()->setColor($c); }
    private static function carpet(DyeColor $c): Block { return V::CARPET()->setColor($c); }
    private static function hanging(): Block { return V::LANTERN()->setHanging(true); }

    /** Bandera argentina de 3x3 apoyada en el plano dado. $at(dx, dy) devuelve [x, y, z]. */
    private static function flag(\Closure $at): \Generator {
        foreach ([0, 1, 2] as $dx) {
            yield [...$at($dx, 2), self::wool(DyeColor::LIGHT_BLUE)];
            yield [...$at($dx, 1), self::wool($dx === 1 ? DyeColor::YELLOW : DyeColor::WHITE)];
            yield [...$at($dx, 0), self::wool(DyeColor::LIGHT_BLUE)];
        }
    }

    private static function post(int $x, int $y, int $z): \Generator {
        yield [$x, $y, $z, V::COBBLESTONE_WALL()];
        yield [$x, $y + 1, $z, V::COBBLESTONE_WALL()];
        yield [$x, $y + 2, $z, V::LANTERN()];
    }

    /** f < 1 = dentro de la gran caverna. */
    private static function caveField(int $x, int $y, int $z, int $l): float {
        [$cx, $cz, $rx, $rz, $ry] = self::CAVE;
        $n = 0.07 * sin($x * 0.31 + $z * 0.17) + 0.05 * sin($z * 0.29 - $y * 0.4) + 0.04 * sin($x * 0.13 + $y * 0.5);
        return (($x - $cx) / $rx) ** 2 + (($z - $cz) / $rz) ** 2 + (($y - $l) / $ry) ** 2 - $n;
    }

    private static function inCave(int $x, int $y, int $z, int $l): bool {
        return $y >= $l + 1 && $y <= $l + 15 && self::caveField($x, $y, $z, $l) < 1.0;
    }

    // ------------------------------------------------------------------ subsuelo

    private static function cavern(int $l): \Generator {
        [$cx, $cz, $rx, $rz] = self::CAVE;
        for ($x = $cx - $rx - 3; $x <= $cx + $rx + 3; $x++) {
            for ($z = $cz - $rz - 3; $z <= $cz + $rz + 3; $z++) {
                // piso con textura
                if (self::inCave($x, $l + 1, $z, $l)) {
                    $r = self::h($x, $l, $z) % 100;
                    $floor = match (true) {
                        $r < 15 => V::ANDESITE(), $r < 25 => V::TUFF(), $r < 33 => V::GRAVEL(),
                        $r < 40 => V::COBBLESTONE(), $r < 45 => V::MOSSY_COBBLESTONE(), default => null,
                    };
                    if ($floor !== null) {
                        yield [$x, $l, $z, $floor];
                    }
                }
                for ($y = $l + 1; $y <= $l + 17; $y++) {
                    if (self::inCave($x, $y, $z, $l)) {
                        yield [$x, $y, $z, V::AIR()];
                        continue;
                    }
                    if (self::caveField($x, $y, $z, $l) >= 1.25 && $y <= $l + 15) {
                        continue;
                    }
                    // pared o techo de la caverna: vetas de mineral, texturas y luces naturales
                    $r = self::h($x, $y, $z);
                    $wall = match (true) {
                        $r < 30 => V::COAL_ORE(), $r < 50 => V::IRON_ORE(), $r < 58 => V::GOLD_ORE(),
                        $r < 63 && $y < $l + 6 => V::DIAMOND_ORE(), $r < 67 && $y < $l + 8 => V::EMERALD_ORE(),
                        $r < 75 => V::LAPIS_LAZULI_ORE(), $r < 83 => V::REDSTONE_ORE(),
                        $r < 140 => V::ANDESITE(), $r < 190 => V::TUFF(), $r < 215 => V::DEEPSLATE(),
                        $r < 250 && $y >= $l + 9 => V::GLOWSTONE(), $r < 262 && $y >= $l + 9 => V::SHROOMLIGHT(),
                        default => null,
                    };
                    if ($wall !== null) {
                        yield [$x, $y, $z, $wall];
                    }
                }
            }
        }

        // columnas de roca que sostienen el techo
        foreach ([[5, -53, 1.6], [23, -50, 1.8], [5, -36, 1.5]] as [$px, $pz, $pr]) {
            for ($x = (int) floor($px - $pr); $x <= (int) ceil($px + $pr); $x++) {
                for ($z = (int) floor($pz - $pr); $z <= (int) ceil($pz + $pr); $z++) {
                    if (($x - $px) ** 2 + ($z - $pz) ** 2 > $pr * $pr) {
                        continue;
                    }
                    for ($y = $l + 1; self::inCave($x, $y, $z, $l); $y++) {
                        $r = self::h($x, $y, $z) % 10;
                        yield [$x, $y, $z, $r < 4 ? V::ANDESITE() : ($r < 6 ? V::COBBLESTONE() : ($r === 6 ? V::IRON_ORE() : V::STONE()))];
                    }
                }
            }
        }

        // lago oscuro con fondo de arena y luces bajo el agua
        for ($x = 5; $x <= 21; $x++) {
            for ($z = -32; $z <= -22; $z++) {
                if ((($x - 13) / 7.5) ** 2 + (($z + 27) / 4.5) ** 2 >= 1) {
                    continue;
                }
                yield [$x, $l - 3, $z, self::h($x, $l - 3, $z) % 9 === 0 ? V::SEA_LANTERN() : V::SAND()];
                for ($y = $l - 2; $y <= $l; $y++) {
                    yield [$x, $y, $z, V::WATER()];
                }
            }
        }

        // río de lava de norte a sur con barandas de piedra y un puente
        for ($z = -64; $z <= -16; $z++) {
            $bridge = $z >= -41 && $z <= -39;
            for ($x = 29; $x <= 31; $x++) {
                yield [$x, $l, $z, $bridge ? self::stone($x, $l, $z) : V::LAVA()];
            }
            foreach ([28, 32] as $bank) {
                if ($bridge || !self::inCave($bank, $l + 1, $z, $l)) {
                    continue;
                }
                yield [$bank, $l + 1, $z, V::COBBLED_DEEPSLATE_WALL()];
                $outer = $bank === 28 ? 27 : 33;
                $r = self::h($outer, $l, $z) % 10;
                if ($r < 3) {
                    yield [$outer, $l, $z, $r === 0 ? V::OBSIDIAN() : V::MAGMA()];
                }
            }
        }
        for ($x = 29; $x <= 31; $x++) {
            yield [$x, $l + 1, -42, V::STONE_BRICK_WALL()];
            yield [$x, $l + 1, -38, V::STONE_BRICK_WALL()];
        }
        yield [28, $l + 2, -42, V::LANTERN()];
        yield [32, $l + 2, -38, V::LANTERN()];
        yield [28, $l + 1, -42, V::STONE_BRICK_WALL()];
        yield [32, $l + 1, -38, V::STONE_BRICK_WALL()];

        // geoda de amatista al este del río
        [$gx, $gy, $gz] = [43, $l + 3, -40];
        for ($x = $gx - 5; $x <= $gx + 5; $x++) {
            for ($y = $gy - 5; $y <= $gy + 5; $y++) {
                for ($z = $gz - 5; $z <= $gz + 5; $z++) {
                    $d = sqrt(($x - $gx) ** 2 + ($y - $gy) ** 2 + ($z - $gz) ** 2);
                    if ($d >= 4.3 || self::inCave($x, $y, $z, $l)) {
                        continue;
                    }
                    if ($d < 2.7 && $y >= $l + 1) {
                        $cluster = !($y - 1 >= $l + 1 && sqrt(($x - $gx) ** 2 + ($y - 1 - $gy) ** 2 + ($z - $gz) ** 2) < 2.7);
                        yield [$x, $y, $z, $cluster && self::h($x, $y, $z) % 2 === 0
                            ? V::AMETHYST_CLUSTER()->setStage(3)->setFacing(Facing::UP) : V::AIR()];
                    } elseif ($d < 3.5 || $y <= $l) {
                        yield [$x, $y, $z, V::AMETHYST()];
                    } else {
                        yield [$x, $y, $z, V::CALCITE()];
                    }
                }
            }
        }

        // faroles a lo largo de los caminos de la caverna
        foreach ([[0, -36], [8, -44], [12, -49], [18, -44], [18, -55], [24, -36], [35, -44], [2, -30], [-4, -40]] as [$x, $z]) {
            yield from self::post($x, $l + 1, $z);
        }
    }

    private static function dungeon(int $l): \Generator {
        // caja de piedra vieja: x -30..-12, z -40..-22
        for ($x = -30; $x <= -12; $x++) {
            for ($z = -40; $z <= -22; $z++) {
                $edge = $x === -30 || $x === -12 || $z === -40 || $z === -22;
                $r = self::h($x, $l, $z) % 10;
                yield [$x, $l, $z, $r < 4 ? V::MOSSY_COBBLESTONE() : ($r < 7 ? V::COBBLESTONE() : self::stone($x, $l, $z))];
                yield [$x, $l + 6, $z, self::stone($x, $l + 6, $z)];
                for ($y = $l + 1; $y <= $l + 5; $y++) {
                    yield [$x, $y, $z, $edge ? self::stone($x, $y, $z) : V::AIR()];
                }
            }
        }
        // celdas oeste con rejas
        for ($z = -39; $z <= -23; $z++) {
            for ($y = $l + 1; $y <= $l + 5; $y++) {
                $partition = in_array($z, [-35, -31, -27], true);
                yield [-22, $y, $z, $partition ? self::stone(-22, $y, $z) : V::IRON_BARS()];
                if ($partition) {
                    for ($x = -29; $x <= -23; $x++) {
                        yield [$x, $y, $z, self::stone($x, $y, $z)];
                    }
                }
                // celdas este
                if ($z <= -35 || $z >= -27) {
                    yield [-16, $y, $z, V::IRON_BARS()];
                }
                if ($z === -34 || $z === -28) {
                    for ($x = -16; $x <= -13; $x++) {
                        yield [$x, $y, $z, self::stone($x, $y, $z)];
                    }
                }
            }
        }
        foreach ([[-39, -36], [-34, -32], [-30, -28], [-26, -23]] as [$z1, $z2]) {
            $zm = intdiv($z1 + $z2, 2);
            yield [-29, $l + 5, $z1, V::COBWEB()];
            yield [-23, $l + 5, $z2, V::COBWEB()];
            yield [-29, $l + 1, $z2, V::HAY_BALE()];
            yield [-27, $l + 1, $zm, V::MOB_HEAD()->setMobHeadType(MobHeadType::SKELETON)->setFacing(Facing::UP)];
            yield [-25, $l + 5, $zm, V::CHAIN()];
            yield [-25, $l + 4, $zm, V::SOUL_LANTERN()->setHanging(true)];
        }
        foreach ([[-39, -35], [-27, -23]] as [$z1, $z2]) {
            yield [-13, $l + 5, $z1, V::COBWEB()];
            yield [-14, $l + 1, $z2, V::MOB_HEAD()->setMobHeadType(MobHeadType::SKELETON)->setFacing(Facing::UP)];
            yield [-14, $l + 5, intdiv($z1 + $z2, 2), V::SOUL_LANTERN()->setHanging(true)];
        }
        // pasillo central: luces y la mesa de los guardias
        foreach ([-24, -29, -34, -38] as $z) {
            yield [-19, $l + 5, $z, V::SOUL_LANTERN()->setHanging(true)];
        }
        yield [-21, $l + 1, -39, V::CHEST()];
        yield [-17, $l + 1, -39, V::BARREL()];
        yield [-19, $l + 1, -38, V::SPRUCE_FENCE()];
        yield [-19, $l + 2, -38, self::carpet(DyeColor::BROWN)];
        // salida al este hacia la caverna, y entrada desde la escalera al sur
        for ($x = -12; $x <= -3; $x++) {
            for ($z = -32; $z <= -30; $z++) {
                yield [$x, $l, $z, self::stone($x, $l, $z)];
                for ($y = $l + 1; $y <= $l + 3; $y++) {
                    yield [$x, $y, $z, V::AIR()];
                }
            }
        }
        yield [-7, $l + 3, -31, self::hanging()];
        for ($x = -19; $x <= -17; $x++) {
            for ($y = $l + 1; $y <= $l + 4; $y++) {
                yield [$x, $y, -22, V::AIR()];
            }
        }
    }

    private static function railShape(array $prev, array $next, array $at): int {
        $dirs = [];
        foreach ([$prev, $next] as $p) {
            $dirs[] = $p[0] > $at[0] ? "E" : ($p[0] < $at[0] ? "W" : ($p[1] > $at[1] ? "S" : "N"));
        }
        sort($dirs);
        return match (implode("", $dirs)) {
            "EW" => Meta::RAIL_STRAIGHT_EAST_WEST,
            "ES" => Meta::RAIL_CURVE_SOUTHEAST,
            "SW" => Meta::RAIL_CURVE_SOUTHWEST,
            "NW" => Meta::RAIL_CURVE_NORTHWEST,
            "EN" => Meta::RAIL_CURVE_NORTHEAST,
            default => Meta::RAIL_STRAIGHT_NORTH_SOUTH,
        };
    }

    private static function mines(int $l): \Generator {
        // túneles de 3 de ancho y 4 de alto, con apuntalado de madera cada 5 bloques
        $segments = [[-41, -46, -3, -46], [-40, -71, -40, -45], [-41, -70, 16, -70], [15, -71, 15, -52]];
        foreach ($segments as [$x1, $z1, $x2, $z2]) {
            $alongX = $z1 === $z2;
            [$from, $to] = $alongX ? [$x1, $x2] : [$z1, $z2];
            for ($a = $from; $a <= $to; $a++) {
                for ($w = -2; $w <= 2; $w++) {
                    [$x, $z] = $alongX ? [$a, $z1 + $w] : [$x1 + $w, $a];
                    if (abs($w) === 2) {
                        // paredes del túnel: piedra natural con alguna veta
                        for ($y = $l + 1; $y <= $l + 4; $y++) {
                            $r = self::h($x, $y, $z) % 100;
                            if ($r < 8 && !self::inCave($x, $y, $z, $l)) {
                                yield [$x, $y, $z, $r < 4 ? V::COAL_ORE() : ($r < 7 ? V::IRON_ORE() : V::GOLD_ORE())];
                            }
                        }
                        continue;
                    }
                    $r = self::h($x, $l, $z) % 10;
                    yield [$x, $l, $z, $r < 3 ? V::GRAVEL() : ($r < 6 ? V::COBBLESTONE() : V::STONE())];
                    for ($y = $l + 1; $y <= $l + 4; $y++) {
                        yield [$x, $y, $z, V::AIR()];
                    }
                }
                if ($a % 5 === 0 && $a > $from + 2 && $a < $to - 2 && !self::inCave($alongX ? $a : $x1, $l + 6, $alongX ? $z1 : $a, $l)) {
                    foreach ([-1, 1] as $side) {
                        [$x, $z] = $alongX ? [$a, $z1 + $side] : [$x1 + $side, $a];
                        for ($y = $l + 1; $y <= $l + 3; $y++) {
                            yield [$x, $y, $z, V::SPRUCE_LOG()];
                        }
                        yield [$x, $l + 4, $z, V::DARK_OAK_PLANKS()];
                    }
                    if ($a % 10 === 0) {
                        yield [$alongX ? $a : $x1, $l + 4, $alongX ? $z1 : $a, self::hanging()];
                    }
                }
            }
        }
        // rieles a lo largo del recorrido del carrito
        $route = self::RIDE_CORNERS;
        $cells = [];
        for ($i = 0; $i < count($route) - 1; $i++) {
            [$ax, $az] = $route[$i];
            [$bx, $bz] = $route[$i + 1];
            $steps = max(abs($bx - $ax), abs($bz - $az));
            for ($s = 0; $s < $steps; $s++) {
                $cells[] = [$ax + ($bx <=> $ax) * $s, $az + ($bz <=> $az) * $s];
            }
        }
        $n = count($cells);
        foreach ($cells as $i => $cell) {
            $shape = self::railShape($cells[($i - 1 + $n) % $n], $cells[($i + 1) % $n], $cell);
            yield [$cell[0], $l, $cell[1], V::STONE()];
            yield [$cell[0], $l + 1, $cell[1], V::RAIL()->setShape($shape)];
        }
        // andén del carrito
        for ($x = -4; $x <= 0; $x++) {
            yield [$x, $l, -44, V::SMOOTH_STONE()];
        }
        yield [-5, $l + 1, -44, V::BARREL()];
        yield [1, $l + 1, -44, V::CHEST()];
    }

    private static function vault(int $l): \Generator {
        // pasillo desde el túnel norte
        for ($x = -14; $x <= -12; $x++) {
            for ($z = -75; $z <= -72; $z++) {
                yield [$x, $l, $z, V::POLISHED_DEEPSLATE()];
                for ($y = $l + 1; $y <= $l + 3; $y++) {
                    yield [$x, $y, $z, V::AIR()];
                }
            }
        }
        // sala: x -22..-4, z -88..-75
        for ($x = -22; $x <= -4; $x++) {
            for ($z = -88; $z <= -75; $z++) {
                $edge = $x === -22 || $x === -4 || $z === -88 || $z === -75;
                yield [$x, $l, $z, ($x + $z) % 2 === 0 ? V::POLISHED_DEEPSLATE() : V::DEEPSLATE_TILES()];
                yield [$x, $l + 7, $z, $edge ? V::DEEPSLATE_BRICKS() : V::CHISELED_STONE_BRICKS()];
                for ($y = $l + 1; $y <= $l + 6; $y++) {
                    $door = $z === -75 && $x >= -14 && $x <= -12 && $y <= $l + 3;
                    yield [$x, $y, $z, $edge && !$door ? (($x === -22 || $x === -4) && ($z === -88 || $z === -75)
                        ? V::POLISHED_DEEPSLATE() : V::DEEPSLATE_BRICKS()) : V::AIR()];
                }
            }
        }
        // alfombra roja hasta las rejas
        for ($z = -82; $z <= -76; $z++) {
            if ($z === -78) {
                continue;
            }
            yield [-13, $l + 1, $z, self::carpet(DyeColor::RED)];
        }
        // rejas y el tesoro detrás: montañas de oro, diamante y esmeralda
        for ($x = -21; $x <= -5; $x++) {
            for ($y = $l + 1; $y <= $l + 6; $y++) {
                yield [$x, $y, -83, V::IRON_BARS()];
            }
        }
        foreach ([[-18, V::GOLD()], [-13, V::DIAMOND()], [-8, V::EMERALD()]] as [$px, $block]) {
            for ($dx = -2; $dx <= 2; $dx++) {
                for ($z = -87; $z <= -84; $z++) {
                    $height = 3 - abs($dx) - ($z === -84 ? 1 : 0);
                    for ($y = $l + 1; $y <= $l + max(1, $height); $y++) {
                        yield [$px + $dx, $y, $z, clone $block];
                    }
                }
            }
        }
        yield [-21, $l + 1, -84, V::CHEST()];
        yield [-5, $l + 1, -84, V::CHEST()];
        // pedestales con la corona del rey adelante de las rejas
        foreach ([-18, -8] as $px) {
            yield [$px, $l + 1, -80, V::CHISELED_QUARTZ()];
            yield [$px, $l + 2, -80, V::GOLD()];
        }
        foreach ([[-18, -77], [-8, -77], [-13, -85], [-18, -86], [-8, -86]] as [$x, $z]) {
            yield [$x, $l + 6, $z, V::CHAIN()];
            yield [$x, $l + 5, $z, self::hanging()];
        }
    }

    // ------------------------------------------------------------------ superficie

    private static function outside(int $g): \Generator {
        // camino de llegada desde donde aparecés hasta el puente
        for ($z = 37; $z <= 47; $z++) {
            for ($x = -2; $x <= 2; $x++) {
                yield [$x, $g, $z, abs($x) === 2 ? V::GRAVEL() : V::GRASS_PATH()];
            }
        }
        foreach ([39, 44] as $z) {
            yield from self::post(-3, $g + 1, $z);
            yield from self::post(3, $g + 1, $z);
        }
        foreach ([[-14, 43], [14, 43], [-24, 41], [24, 41], [-34, 46], [34, 46], [-42, 30], [42, 30], [-44, -10], [44, 10]] as [$x, $z]) {
            yield from Primitives::tree($x, $g + 1, $z, 5 + self::h($x, 0, $z) % 2);
        }
    }

    private static function moat(int $g): \Generator {
        for ($x = -36; $x <= 36; $x++) {
            for ($z = -36; $z <= 36; $z++) {
                $m = max(abs($x), abs($z));
                if ($m < 31) {
                    continue;
                }
                if ($m === 31 || $m === 36) {
                    for ($y = $g - 4; $y <= $g; $y++) {
                        yield [$x, $y, $z, self::stone($x, $y, $z)];
                    }
                    continue;
                }
                yield [$x, $g - 4, $z, V::GRAVEL()];
                for ($y = $g - 3; $y <= $g - 1; $y++) {
                    yield [$x, $y, $z, V::WATER()];
                }
                yield [$x, $g, $z, V::AIR()];
            }
        }
        // puente de piedra sobre el foso (lado sur) y camino hasta el portón
        for ($z = 25; $z <= 36; $z++) {
            for ($x = -3; $x <= 3; $x++) {
                yield [$x, $g, $z, $z <= 30 && abs($x) <= 2 ? V::GRASS_PATH() : self::stone($x, $g, $z)];
                if ($z >= 31 && abs($x) === 3) {
                    yield [$x, $g + 1, $z, V::STONE_BRICK_WALL()];
                }
            }
        }
        foreach ([[-3, 31], [3, 31], [-3, 36], [3, 36]] as [$x, $z]) {
            yield [$x, $g + 2, $z, V::LANTERN()];
        }
    }

    private static function walls(int $g): \Generator {
        for ($x = -24; $x <= 24; $x++) {
            for ($z = -24; $z <= 24; $z++) {
                $m = max(abs($x), abs($z));
                if ($m < 21) {
                    continue;
                }
                $along = abs($x) === $m ? $z : $x;
                yield [$x, $g, $z, V::STONE_BRICKS()];
                for ($y = $g + 1; $y <= $g + 11; $y++) {
                    $block = self::stone($x, $y, $z);
                    if ($m === 24 && ($y === $g + 1 || $y === $g + 10)) {
                        $block = V::CHISELED_STONE_BRICKS();
                    } elseif ($m === 24 && ($y === $g + 6 || $y === $g + 7) && $along % 8 === 0) {
                        $block = V::IRON_BARS();
                    }
                    yield [$x, $y, $z, $block];
                }
                if ($m === 24) {
                    yield [$x, $g + 12, $z, self::stone($x, $g + 12, $z)];
                    if ($along % 2 === 0) {
                        yield [$x, $g + 13, $z, self::stone($x, $g + 13, $z)];
                    }
                } elseif ($m === 21) {
                    yield [$x, $g + 12, $z, V::STONE_BRICK_WALL()];
                    if ($along % 10 === 0) {
                        yield [$x, $g + 13, $z, V::LANTERN()];
                    }
                }
            }
        }
    }

    private static function tower(int $cx, int $cz, int $sx, int $sz, int $g): \Generator {
        $outer = 6.4;
        $inner = 4.4;
        $toCenter = atan2(-$cz, -$cx);
        $steps = [];
        for ($x = $cx - 7; $x <= $cx + 7; $x++) {
            for ($z = $cz - 7; $z <= $cz + 7; $z++) {
                $d = sqrt(($x - $cx) ** 2 + ($z - $cz) ** 2);
                if ($d > $outer) {
                    continue;
                }
                $angle = atan2($z - $cz, $x - $cx);
                if ($d >= $inner) {
                    $door = abs(self::angleDiff($angle, $toCenter)) < 0.3;
                    $walkway = (abs($z) >= 22 && abs($z) <= 23 && abs($x) < 23) || (abs($x) >= 22 && abs($x) <= 23 && abs($z) < 23);
                    yield [$x, $g, $z, V::STONE_BRICKS()];
                    for ($y = $g + 1; $y <= $g + 20; $y++) {
                        $window = false;
                        foreach ([M_PI / 4, 3 * M_PI / 4, -M_PI / 4, -3 * M_PI / 4] as $w) {
                            if (abs(self::angleDiff($angle, $w)) < 0.12) {
                                $window = true;
                            }
                        }
                        $block = self::stone($x, $y, $z);
                        if ($door && $y <= $g + 3) {
                            $block = V::AIR();
                        } elseif ($walkway && $y >= $g + 12 && $y <= $g + 13) {
                            $block = V::AIR();
                        } elseif ($window && in_array($y - $g, [6, 7, 14, 15, 18, 19], true)) {
                            $block = $d > 5.4 ? ($y - $g >= 18 ? V::GLASS_PANE() : V::IRON_BARS()) : V::AIR();
                        } elseif ($y === $g + 1 || $y === $g + 11) {
                            $block = V::CHISELED_STONE_BRICKS();
                        }
                        yield [$x, $y, $z, $block];
                    }
                    continue;
                }
                // interior: pisos en la planta baja, en el adarve y arriba de todo
                foreach ([$g, $g + 11, $g + 17] as $floor) {
                    yield [$x, $floor, $z, $floor === $g ? V::STONE_BRICKS() : V::SPRUCE_PLANKS()];
                }
                for ($y = $g + 1; $y <= $g + 20; $y++) {
                    if ($y !== $g + 11 && $y !== $g + 17) {
                        yield [$x, $y, $z, $d <= 1.2 ? V::STONE_BRICKS() : V::AIR()];
                    }
                }
                if ($d > 1.2) {
                    $sector = (int) floor(fmod($angle + 2 * M_PI, 2 * M_PI) / (M_PI / 6));
                    $steps[] = [$x, $z, $sector, $angle];
                }
                if ($d <= 1.2) {
                    foreach ([$g + 11, $g + 17] as $floor) {
                        yield [$x, $floor, $z, V::STONE_BRICKS()];
                    }
                }
            }
        }
        // escalera caracol: 12 escalones por vuelta, de la planta baja hasta arriba
        for ($i = 1; $i <= 16; $i++) {
            foreach ($steps as [$x, $z, $sector, $angle]) {
                if ($sector !== $i % 12) {
                    continue;
                }
                for ($y = $g + $i + 1; $y <= $g + $i + 3; $y++) {
                    yield [$x, $y, $z, V::AIR()];
                }
            }
        }
        for ($i = 1; $i <= 16; $i++) {
            foreach ($steps as [$x, $z, $sector, $angle]) {
                if ($sector !== $i % 12) {
                    continue;
                }
                $tx = -sin($angle);
                $tz = cos($angle);
                $facing = abs($tx) > abs($tz) ? ($tx > 0 ? Facing::EAST : Facing::WEST) : ($tz > 0 ? Facing::SOUTH : Facing::NORTH);
                yield [$x, $g + $i, $z, V::STONE_BRICK_STAIRS()->setFacing($facing)];
            }
        }
        // luces adentro
        foreach ([$g + 10, $g + 16, $g + 20] as $y) {
            yield [$cx + 3 * $sx, $y, $cz, self::hanging()];
        }
        // techo cónico de pizarra y bandera argentina en la punta
        for ($k = 0; $k <= 9; $k++) {
            $r = 7.4 - $k * 0.78;
            for ($x = $cx - 8; $x <= $cx + 8; $x++) {
                for ($z = $cz - 8; $z <= $cz + 8; $z++) {
                    if (($x - $cx) ** 2 + ($z - $cz) ** 2 <= $r * $r) {
                        yield [$x, $g + 21 + $k, $z, $k === 0 ? V::POLISHED_DEEPSLATE() : V::DEEPSLATE_TILES()];
                    }
                }
            }
        }
        for ($y = $g + 31; $y <= $g + 35; $y++) {
            yield [$cx, $y, $cz, V::OAK_FENCE()];
        }
        yield from self::flag(static fn(int $dx, int $dy): array => [$cx + 1 + $dx, $g + 33 + $dy, $cz]);
    }

    private static function angleDiff(float $a, float $b): float {
        $d = fmod($a - $b + 3 * M_PI, 2 * M_PI) - M_PI;
        return $d;
    }

    private static function gatehouse(int $g): \Generator {
        for ($x = -7; $x <= 7; $x++) {
            for ($z = 20; $z <= 26; $z++) {
                $edge = abs($x) === 7 || $z === 20 || $z === 26;
                $passage = abs($x) <= 2;
                yield [$x, $g, $z, $passage ? V::GRASS_PATH() : V::STONE_BRICKS()];
                for ($y = $g + 1; $y <= $g + 15; $y++) {
                    if ($passage && $y <= $g + 4) {
                        $block = V::AIR();
                    } elseif ($passage && $y === $g + 5) {
                        $block = V::CHISELED_STONE_BRICKS();
                    } elseif (abs($x) === 3 && $y <= $g + 5) {
                        $block = self::stone($x, $y, $z);
                    } elseif ($y === $g + 11 || $y === $g + 15) {
                        $block = self::stone($x, $y, $z);
                    } elseif ($edge) {
                        $block = self::stone($x, $y, $z);
                        if (abs($x) === 7 && $z >= 22 && $z <= 23 && ($y === $g + 12 || $y === $g + 13)) {
                            $block = V::AIR();
                        } elseif ($z === 26 && abs($x) === 5 && ($y === $g + 9 || $y === $g + 10 || $y === $g + 3)) {
                            $block = V::IRON_BARS();
                        }
                    } else {
                        $block = V::AIR();
                    }
                    yield [$x, $y, $z, $block];
                }
                if ($edge) {
                    yield [$x, $g + 16, $z, self::stone($x, $g + 16, $z)];
                    if (($x + $z) % 2 === 0) {
                        yield [$x, $g + 17, $z, self::stone($x, $g + 17, $z)];
                    }
                }
            }
        }
        // rastrillo levantado y bandera sobre el portón
        for ($x = -2; $x <= 2; $x++) {
            yield [$x, $g + 4, 25, V::IRON_BARS()];
        }
        yield from self::flag(static fn(int $dx, int $dy): array => [$dx - 1, $g + 7 + $dy, 26]);
        yield [0, $g + 14, 23, self::hanging()];
        yield [0, $g + 4, 22, self::hanging()];
        foreach ([[-4, 27], [4, 27]] as [$x, $z]) {
            yield [$x, $g + 1, $z, V::COBBLESTONE_WALL()];
            yield [$x, $g + 2, $z, V::LANTERN()];
        }
    }

    private static function courtyard(int $g): \Generator {
        // camino de piedra del portón a la torre del rey, y camino transversal
        for ($z = -2; $z <= 20; $z++) {
            for ($x = -2; $x <= 2; $x++) {
                $r = self::h($x, $g, $z) % 10;
                yield [$x, $g, $z, $r < 3 ? V::SMOOTH_STONE() : ($r < 5 ? V::POLISHED_ANDESITE() : self::stone($x, $g, $z))];
            }
        }
        for ($x = -14; $x <= 14; $x++) {
            if (abs($x) > 2) {
                foreach ([5, 6] as $z) {
                    yield [$x, $g, $z, V::GRASS_PATH()];
                }
            }
        }
        foreach ([18, 12, 1] as $z) {
            yield from self::post(-3, $g + 1, $z);
            yield from self::post(3, $g + 1, $z);
        }

        // aljibe con techito
        for ($x = 4; $x <= 10; $x++) {
            for ($z = 10; $z <= 16; $z++) {
                $d = sqrt(($x - 7) ** 2 + ($z - 13) ** 2);
                if ($d <= 1.2) {
                    yield [$x, $g - 6, $z, V::STONE_BRICKS()];
                    for ($y = $g - 5; $y <= $g; $y++) {
                        yield [$x, $y, $z, V::WATER()];
                    }
                    // reja al ras del borde: se ve el agua pero nadie se cae adentro
                    yield [$x, $g + 1, $z, V::IRON_BARS()];
                } elseif ($d <= 2.3) {
                    for ($y = $g - 6; $y <= $g + 1; $y++) {
                        yield [$x, $y, $z, self::stone($x, $y, $z)];
                    }
                }
            }
        }
        foreach ([[5, 11], [9, 11], [5, 15], [9, 15]] as [$x, $z]) {
            for ($y = $g + 1; $y <= $g + 3; $y++) {
                yield [$x, $y, $z, V::DARK_OAK_FENCE()];
            }
        }
        for ($x = 5; $x <= 9; $x++) {
            for ($z = 11; $z <= 15; $z++) {
                yield [$x, $g + 4, $z, V::DARK_OAK_SLAB()];
            }
        }
        yield [7, $g + 3, 13, V::CHAIN()];

        // establo
        for ($x = 13; $x <= 20; $x++) {
            for ($z = 8; $z <= 16; $z++) {
                yield [$x, $g, $z, self::h($x, $g, $z) % 3 === 0 ? V::HAY_BALE() : V::DIRT()];
                yield [$x, $g + 5, $z, V::DARK_OAK_SLAB()];
            }
        }
        foreach ([[13, 8], [13, 12], [13, 16], [20, 8], [20, 12], [20, 16]] as [$x, $z]) {
            for ($y = $g + 1; $y <= $g + 4; $y++) {
                yield [$x, $y, $z, V::SPRUCE_LOG()];
            }
        }
        for ($z = 9; $z <= 15; $z++) {
            if ($z !== 12) {
                for ($y = $g + 1; $y <= $g + 3; $y++) {
                    yield [20, $y, $z, V::SPRUCE_PLANKS()];
                }
            }
        }
        foreach ([10, 13] as $z) {
            for ($x = 16; $x <= 19; $x++) {
                yield [$x, $g + 1, $z, V::SPRUCE_FENCE()];
            }
        }
        foreach ([[19, 9], [19, 11], [19, 15], [18, 15]] as [$x, $z]) {
            yield [$x, $g + 1, $z, V::HAY_BALE()];
        }
        yield [19, $g + 2, 9, V::HAY_BALE()];
        yield [16, $g + 4, 12, self::hanging()];

        // herrería
        for ($x = -20; $x <= -13; $x++) {
            for ($z = 8; $z <= 16; $z++) {
                yield [$x, $g, $z, self::h($x, $g, $z) % 4 === 0 ? V::MOSSY_COBBLESTONE() : V::COBBLESTONE()];
                yield [$x, $g + 5, $z, V::SPRUCE_SLAB()];
            }
        }
        foreach ([[-20, 8], [-13, 8], [-20, 16], [-13, 16]] as [$x, $z]) {
            for ($y = $g + 1; $y <= $g + 4; $y++) {
                yield [$x, $y, $z, V::DARK_OAK_LOG()];
            }
        }
        for ($z = 9; $z <= 15; $z++) {
            for ($y = $g + 1; $y <= $g + 4; $y++) {
                yield [-20, $y, $z, V::COBBLESTONE()];
            }
        }
        yield [-15, $g + 1, 10, V::ANVIL()];
        yield [-19, $g + 1, 9, V::SMITHING_TABLE()];
        yield [-19, $g + 1, 10, V::BLAST_FURNACE()];
        yield [-19, $g + 1, 11, V::FURNACE()];
        yield [-19, $g + 1, 14, V::CHEST()];
        yield [-19, $g + 1, 15, V::BARREL()];
        foreach ([[-18, 12], [-16, 12], [-17, 11], [-17, 13]] as [$x, $z]) {
            yield [$x, $g, $z, V::STONE_BRICKS()];
        }
        yield [-17, $g - 1, 12, V::STONE_BRICKS()];
        yield [-17, $g, 12, V::LAVA()];
        yield [-17, $g + 1, 12, V::IRON_BARS()];
        yield [-16, $g + 4, 13, self::hanging()];

        foreach ([[-10, 19], [10, 19], [16, -8], [-15, -12]] as [$x, $z]) {
            yield from Primitives::tree($x, $g + 1, $z, 5);
        }
    }

    private static function keep(int $g): \Generator {
        // x -11..11, z -19..-3; pisos en $g, $g+8, $g+15 y terraza en $g+22
        $floors = [$g, $g + 8, $g + 15, $g + 22];
        $windowsZ = [-6, -7, -10, -11, -14, -15];
        for ($x = -11; $x <= 11; $x++) {
            for ($z = -19; $z <= -3; $z++) {
                $edgeX = abs($x) === 11;
                $edgeZ = $z === -19 || $z === -3;
                $corner = $edgeX && $edgeZ;
                foreach ($floors as $i => $floor) {
                    if ($edgeX || $edgeZ) {
                        yield [$x, $floor, $z, V::CHISELED_STONE_BRICKS()];
                    } else {
                        yield [$x, $floor, $z, match ($i) {
                            0 => V::DARK_OAK_PLANKS(), 3 => V::SMOOTH_STONE(), default => V::SPRUCE_PLANKS(),
                        }];
                    }
                }
                for ($y = $g + 1; $y <= $g + 21; $y++) {
                    if (in_array($y, $floors, true)) {
                        continue;
                    }
                    if (!$edgeX && !$edgeZ) {
                        yield [$x, $y, $z, V::AIR()];
                        continue;
                    }
                    $level = $y < $g + 8 ? 0 : ($y < $g + 15 ? 1 : 2);
                    $rel = $y - $floors[$level];
                    $block = $corner ? V::POLISHED_DEEPSLATE() : self::stone($x, $y, $z);
                    $sideWindow = $edgeX && in_array($z, $windowsZ, true);
                    $frontWindow = $edgeZ && in_array(abs($x), [6, 7], true);
                    if (($sideWindow || $frontWindow) && $rel >= 2 && $rel <= ($level === 0 ? 5 : 4)) {
                        $block = $rel === ($level === 0 ? 5 : 4) ? V::STAINED_GLASS_PANE()->setColor(DyeColor::LIGHT_BLUE) : V::GLASS_PANE();
                    }
                    if ($z === -19 && abs($x) <= 2 && $y >= $g + 4 && $y <= $g + 7) {
                        $sun = abs($x) <= 1 && ($y === $g + 5 || $y === $g + 6);
                        $block = V::STAINED_GLASS_PANE()->setColor($sun ? DyeColor::YELLOW : DyeColor::ORANGE);
                    }
                    if ($z === -19 && abs($x) <= 1 && $y >= $g + 10 && $y <= $g + 12) {
                        $block = V::STAINED_GLASS_PANE()->setColor(DyeColor::LIGHT_BLUE);
                    }
                    if ($z === -19 && in_array(abs($x), [4, 5], true) && $y >= $g + 2 && $y <= $g + 6) {
                        $block = self::wool(in_array($y - $g, [2, 6], true) ? DyeColor::LIGHT_BLUE : DyeColor::WHITE);
                    }
                    if ($z === -3 && abs($x) <= 2 && $y <= $g + 4 && !(abs($x) === 2 && $y === $g + 4)) {
                        $block = V::AIR();
                    }
                    yield [$x, $y, $z, $block];
                }
                // terraza con almenas
                if ($edgeX || $edgeZ) {
                    yield [$x, $g + 23, $z, self::stone($x, $g + 23, $z)];
                    if (($x + $z) % 2 === 0) {
                        yield [$x, $g + 24, $z, self::stone($x, $g + 24, $z)];
                    }
                }
            }
        }
        yield [0, $g + 6, -3, V::GOLD()];
        yield from self::flag(static fn(int $dx, int $dy): array => [$dx - 1, $g + 7 + $dy, -2]);

        // --- planta baja: gran salón del trono
        for ($z = -17; $z <= -4; $z++) {
            for ($x = -1; $x <= 1; $x++) {
                if ($z >= -16) {
                    yield [$x, $g + 1, $z, self::carpet(DyeColor::RED)];
                }
            }
        }
        for ($x = -4; $x <= 4; $x++) {
            for ($z = -18; $z <= -16; $z++) {
                yield [$x, $g + 1, $z, V::POLISHED_DEEPSLATE()];
                if ($z === -16 || abs($x) > 1) {
                    yield [$x, $g + 2, $z, self::carpet(DyeColor::RED)];
                }
            }
        }
        yield [0, $g + 2, -17, V::DARK_OAK_STAIRS()->setFacing(Facing::NORTH)];
        yield [-1, $g + 2, -17, V::GOLD()];
        yield [1, $g + 2, -17, V::GOLD()];
        foreach ([[0, 2], [0, 3], [0, 4], [-1, 2], [1, 2], [-1, 3], [1, 3]] as [$dx, $dy]) {
            yield [$dx, $g + 1 + $dy, -18, V::GOLD()];
        }
        yield [0, $g + 6, -18, V::DIAMOND()];
        // mesas largas con bancos
        foreach ([-6, 6] as $tx) {
            for ($z = -15; $z <= -6; $z++) {
                yield [$tx, $g + 1, $z, V::DARK_OAK_FENCE()];
                yield [$tx, $g + 2, $z, self::carpet(DyeColor::WHITE)];
                yield [$tx - 1, $g + 1, $z, V::SPRUCE_STAIRS()->setFacing(Facing::WEST)];
                yield [$tx + 1, $g + 1, $z, V::SPRUCE_STAIRS()->setFacing(Facing::EAST)];
            }
        }
        // arañas de luz colgando del techo
        foreach ([[0, -7], [0, -12], [-6, -10], [6, -10]] as [$x, $z]) {
            yield [$x, $g + 7, $z, V::CHAIN()];
            yield [$x, $g + 6, $z, self::hanging()];
        }
        // chimenea en la pared oeste
        yield [-10, $g + 1, -10, V::CAMPFIRE()];
        foreach ([-11, -9] as $z) {
            for ($y = $g + 1; $y <= $g + 3; $y++) {
                yield [-10, $y, $z, V::BRICKS()];
            }
        }
        for ($y = $g + 3; $y <= $g + 7; $y++) {
            yield [-10, $y, -10, V::BRICKS()];
        }
        yield [-10, $g + 3, -11, V::BRICKS()];
        yield [-10, $g + 3, -9, V::BRICKS()];
        foreach ([[-10, -18], [10, -18], [-10, -4]] as [$x, $z]) {
            yield [$x, $g + 1, $z, V::BARREL()];
        }
        yield [-9, $g + 1, -18, V::CHEST()];

        // --- piso 2: biblioteca
        $f = $g + 8;
        for ($x = -10; $x <= 10; $x++) {
            for ($z = -18; $z <= -4; $z++) {
                $wall = abs($x) === 10 || $z === -18 || $z === -4;
                $stairZone = ($x >= 8 && $z >= -13) || ($x <= -8 && $z >= -12);
                $window = (abs($x) === 10 && in_array($z, $windowsZ, true)) || ($z === -4 && in_array(abs($x), [6, 7], true))
                    || ($z === -18 && abs($x) <= 1) || ($z === -4 && abs($x) <= 1);
                if ($wall && !$stairZone && !$window) {
                    for ($y = $f + 1; $y <= $f + 3; $y++) {
                        yield [$x, $y, $z, V::BOOKSHELF()];
                    }
                }
            }
        }
        foreach ([-15, -7] as $z) {
            foreach ([-6, -5, -4, -3, 3, 4, 5, 6] as $x) {
                yield [$x, $f + 1, $z, V::BOOKSHELF()];
                yield [$x, $f + 2, $z, V::BOOKSHELF()];
            }
        }
        for ($x = -3; $x <= 3; $x++) {
            for ($z = -13; $z <= -9; $z++) {
                yield [$x, $f + 1, $z, self::carpet(DyeColor::BLUE)];
            }
        }
        yield [0, $f + 1, -11, V::ENCHANTING_TABLE()];
        yield [-2, $f + 1, -11, V::LECTERN()];
        yield [2, $f + 1, -11, V::LECTERN()];
        foreach ([-6, 6] as $x) {
            yield [$x, $f + 1, -11, V::SPRUCE_FENCE()];
            yield [$x, $f + 2, -11, self::carpet(DyeColor::GREEN)];
        }
        foreach ([[0, -6], [0, -16], [-5, -11], [5, -11]] as [$x, $z]) {
            yield [$x, $f + 6, $z, V::CHAIN()];
            yield [$x, $f + 5, $z, self::hanging()];
        }

        // --- piso 3: cuarto del rey
        $f = $g + 15;
        for ($x = -6; $x <= 6; $x++) {
            for ($z = -16; $z <= -6; $z++) {
                yield [$x, $f + 1, $z, self::carpet(DyeColor::PURPLE)];
            }
        }
        for ($x = -9; $x <= -7; $x++) {
            yield [$x, $f + 1, -17, self::wool(DyeColor::WHITE)];
            foreach ([-16, -15, -14] as $z) {
                yield [$x, $f + 1, $z, self::wool(DyeColor::RED)];
            }
            yield [$x, $f + 1, -18, V::DARK_OAK_PLANKS()];
            yield [$x, $f + 2, -18, V::DARK_OAK_PLANKS()];
        }
        yield [0, $f + 1, -17, V::CHISELED_QUARTZ()];
        yield [0, $f + 2, -17, V::GOLD()];
        foreach ([6, 7] as $x) {
            yield [$x, $f + 1, -18, V::BARREL()];
            yield [$x, $f + 2, -18, V::BARREL()];
        }
        yield [5, $f + 1, -18, V::CHEST()];
        yield [4, $f + 1, -12, V::DARK_OAK_FENCE()];
        yield [4, $f + 2, -12, self::carpet(DyeColor::YELLOW)];
        yield [3, $f + 1, -12, V::SPRUCE_STAIRS()->setFacing(Facing::WEST)];
        foreach ([[0, -11], [-6, -15], [5, -8]] as [$x, $z]) {
            yield [$x, $f + 6, $z, V::CHAIN()];
            yield [$x, $f + 5, $z, self::hanging()];
        }

        // --- escaleras entre pisos (se calan los agujeros en los pisos)
        foreach ([[9, $g, 8], [-10, $g + 8, 7], [9, $g + 15, 7]] as [$x0, $base, $count]) {
            for ($k = 1; $k < $count; $k++) {
                for ($x = $x0; $x <= $x0 + 1; $x++) {
                    for ($y = $base + $k + 1; $y <= $base + $k + 3; $y++) {
                        yield [$x, $y, -4 - $k, V::AIR()];
                    }
                }
            }
            for ($k = 1; $k < $count; $k++) {
                for ($x = $x0; $x <= $x0 + 1; $x++) {
                    yield [$x, $base + $k, -4 - $k, V::STONE_BRICK_STAIRS()->setFacing(Facing::NORTH)];
                }
            }
        }
        // barandas alrededor de los huecos
        foreach ([[8, $g + 9, -11, -9, 9, -8], [-8, $g + 16, -10, -8, -10, -7], [8, $g + 23, -10, -8, 9, -7]] as [$rx, $y, $z1, $z2, $x0, $rz]) {
            $rail = $y === $g + 23 ? V::STONE_BRICK_WALL() : V::DARK_OAK_FENCE();
            for ($z = $z1; $z <= $z2; $z++) {
                yield [$rx, $y, $z, $rail];
            }
            yield [$x0, $y, $rz, $rail];
            yield [$x0 + 1, $y, $rz, $rail];
        }

        // --- torrecilla central en la terraza, con techo cónico y bandera
        for ($x = -3; $x <= 3; $x++) {
            for ($z = -14; $z <= -8; $z++) {
                $edge = abs($x) === 3 || $z === -14 || $z === -8;
                for ($y = $g + 23; $y <= $g + 30; $y++) {
                    if (!$edge) {
                        yield [$x, $y, $z, V::AIR()];
                        continue;
                    }
                    $block = self::stone($x, $y, $z);
                    if (($y === $g + 27 || $y === $g + 28) && ($x === 0 || $z === -11)) {
                        $block = V::GLASS_PANE();
                    }
                    if ($z === -8 && $x === 0 && $y <= $g + 24) {
                        $block = V::AIR();
                    }
                    yield [$x, $y, $z, $block];
                }
            }
        }
        yield [0, $g + 29, -11, self::hanging()];
        for ($k = 0; $k <= 6; $k++) {
            $r = 4.6 - $k * 0.7;
            for ($x = -5; $x <= 5; $x++) {
                for ($z = -16; $z <= -6; $z++) {
                    if ($x ** 2 + ($z + 11) ** 2 <= $r * $r) {
                        yield [$x, $g + 31 + $k, $z, V::DEEPSLATE_TILES()];
                    }
                }
            }
        }
        for ($y = $g + 38; $y <= $g + 42; $y++) {
            yield [0, $y, -11, V::OAK_FENCE()];
        }
        yield from self::flag(static fn(int $dx, int $dy): array => [1 + $dx, $g + 40 + $dy, -11]);
        foreach ([[-10, -18], [10, -18], [-10, -4], [10, -4]] as [$x, $z]) {
            yield [$x, $g + 23, $z, V::LANTERN()];
        }
    }

    /** Escalera de 24 escalones del patio a las mazmorras. */
    private static function stairsDown(int $g, int $l): \Generator {
        for ($k = 1; $k <= self::DEPTH + 1; $k++) {
            $z = 4 - $k;
            $top = $k <= self::DEPTH ? $g - $k : $l;
            for ($x = -19; $x <= -17; $x++) {
                for ($y = $top + 1; $y <= $top + 4; $y++) {
                    yield [$x, $y, $z, V::AIR()];
                }
                yield [$x, $top, $z, $k <= self::DEPTH ? V::STONE_BRICK_STAIRS()->setFacing(Facing::SOUTH) : self::stone($x, $top, $z)];
                if ($top + 5 <= $g - 1) {
                    yield [$x, $top + 5, $z, self::stone($x, $top + 5, $z)];
                }
            }
            foreach ([-20, -16] as $x) {
                for ($y = $top; $y <= min($top + 4, $g - 1); $y++) {
                    yield [$x, $y, $z, self::stone($x, $y, $z)];
                }
            }
            if ($k % 4 === 2 && $top + 5 <= $g - 1) {
                yield [-18, $top + 4, $z, self::hanging()];
            }
        }
        // baranda alrededor del hueco y arco de entrada
        for ($z = -1; $z <= 3; $z++) {
            yield [-20, $g + 1, $z, V::STONE_BRICK_WALL()];
            yield [-16, $g + 1, $z, V::STONE_BRICK_WALL()];
        }
        for ($x = -19; $x <= -17; $x++) {
            yield [$x, $g + 1, -1, V::STONE_BRICK_WALL()];
        }
        foreach ([-20, -16] as $x) {
            for ($y = $g + 1; $y <= $g + 4; $y++) {
                yield [$x, $y, 4, self::stone($x, $y, 4)];
            }
        }
        for ($x = -20; $x <= -16; $x++) {
            yield [$x, $g + 5, 4, V::CHISELED_STONE_BRICKS()];
        }
        yield [-18, $g + 4, 4, self::hanging()];
    }
}
