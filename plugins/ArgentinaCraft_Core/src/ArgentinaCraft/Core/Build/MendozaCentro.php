<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\math\Axis;
use pocketmine\math\Facing;

/**
 * El centro de la ciudad de Mendoza. Después del terremoto de 1861 la rearmaron con calles anchas, una plaza grande
 * en el medio (Plaza Independencia) y cuatro plazas chicas alrededor; por eso hay tanto árbol y tanta acequia
 * (los canalitos de agua al costado de las calles, que riegan los plátanos).
 *
 * Avenida San Martín (de la llegada hacia el norte), Plaza Independencia con su fuente y la feria de artesanos,
 * el Teatro Independencia, la Peatonal Sarmiento con cafés y negocios, y la Plaza España con sus azulejos.
 * Coordenadas: x crece al este, z al sur. El piso es el nivel del pasto ($g).
 */
final class MendozaCentro {

    /** Avenida San Martín: calzada x 31..35, acequias en x 30 y 36. */
    public const AV_X1 = 31;
    public const AV_X2 = 35;
    public const AV_Z1 = -112;
    public const AV_Z2 = -2;
    /** Plaza Independencia (con su vereda alrededor). */
    public const PLAZA = [42, -75, 68, -49];

    private static function h(int $x, int $y, int $z): int {
        return crc32("mza" . $x . "," . $y . "," . $z) % 1000;
    }

    public static function ops(int $g): \Generator {
        yield from self::arrival($g);
        yield from self::avenue($g);
        yield from self::sideStreets($g);
        yield from self::plaza($g);
        yield from self::teatro($g);
        yield from self::peatonal($g);
        yield from self::plazaEspana($g);
    }

    private static function fill(int $x1, int $z1, int $x2, int $z2, int $y, \Closure $b): \Generator {
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                yield [$x, $y, $z, $b($x, $z)];
            }
        }
    }

    private static function asphalt(): \Closure {
        return static fn(int $x, int $z): Block => self::h($x, 0, $z) < 120 ? V::POLISHED_BLACKSTONE() : V::BLACKSTONE();
    }

    private static function sidewalk(): \Closure {
        return static fn(int $x, int $z): Block => ($x + $z) % 2 === 0 ? V::POLISHED_ANDESITE() : V::SMOOTH_STONE();
    }

    /** Acequia: canal de un bloque con agua, con bordes de piedra. */
    private static function acequiaX(int $x, int $z1, int $z2, int $g, int $bridgeEvery = 12): \Generator {
        for ($z = $z1; $z <= $z2; $z++) {
            $bridge = ($z - $z1) % $bridgeEvery === $bridgeEvery - 1;
            yield [$x, $g - 1, $z, V::STONE_BRICKS()];
            yield [$x, $g, $z, $bridge ? V::STONE_BRICK_SLAB() : V::WATER()];
        }
    }

    private static function acequiaZ(int $z, int $x1, int $x2, int $g, int $bridgeEvery = 12): \Generator {
        for ($x = $x1; $x <= $x2; $x++) {
            $bridge = ($x - $x1) % $bridgeEvery === $bridgeEvery - 1;
            yield [$x, $g - 1, $z, V::STONE_BRICKS()];
            yield [$x, $g, $z, $bridge ? V::STONE_BRICK_SLAB() : V::WATER()];
        }
    }

    /** Del arco de llegada a la avenida: una vereda ancha con faroles. */
    private static function arrival(int $g): \Generator {
        yield from self::fill(8, -1, 41, 1, $g, self::sidewalk());
        foreach ([12, 20, 27] as $x) {
            yield from BaKit::streetLamp($x, $g + 1, -2);
        }
        foreach ([[9, -3], [16, -3], [24, -3]] as $i => [$x, $z]) {
            yield from BaKit::planter($x, $g + 1, $z, $i);
        }
        // letras grandes de colores al costado del camino: la foto obligada (se leen desde la vereda)
        $colors = [DyeColor::RED, DyeColor::ORANGE, DyeColor::YELLOW, DyeColor::LIME, DyeColor::LIGHT_BLUE, DyeColor::PURPLE, DyeColor::MAGENTA];
        foreach (BaFont::cells("MENDOZA") as [$c, $r]) {
            yield [36 - $c, $g + 1 + $r, 4, BaKit::concrete($colors[intdiv($c, 4) % count($colors)])];
        }
    }

    /** Avenida San Martín: doble mano, acequias y plátanos que se juntan arriba como un túnel verde. */
    private static function avenue(int $g): \Generator {
        yield from self::fill(self::AV_X1, self::AV_Z1, self::AV_X2, self::AV_Z2, $g, self::asphalt());
        for ($z = self::AV_Z1; $z <= self::AV_Z2; $z++) {
            if ($z % 4 !== 0) {
                yield [33, $g, $z, BaKit::concrete(DyeColor::WHITE)];
            }
        }
        yield from self::fill(27, self::AV_Z1, 29, self::AV_Z2, $g, self::sidewalk());
        yield from self::fill(37, self::AV_Z1, 41, self::AV_Z2, $g, self::sidewalk());
        yield from self::acequiaX(30, self::AV_Z1, self::AV_Z2, $g);
        yield from self::acequiaX(36, self::AV_Z1, self::AV_Z2, $g);
        for ($z = self::AV_Z1 + 4; $z <= self::AV_Z2 - 4; $z += 8) {
            // los portones del parque quedan sin árbol adelante
            if ($z < -64 || $z > -50) {
                yield from BaKit::platano(28, $g + 1, $z);
            }
            if ($z < -82 || $z > -42) {
                yield from BaKit::platano(38, $g + 1, $z);
            }
        }
        for ($z = self::AV_Z1 + 8; $z <= self::AV_Z2; $z += 16) {
            if ($z < -64 || $z > -50) {
                yield from BaKit::streetLamp(29, $g + 1, $z);
            }
            $z2 = $z + 8;
            if (!($z2 >= -81 && $z2 <= -76) && !($z2 >= -49 && $z2 <= -44) && $z2 <= self::AV_Z2) {
                yield from BaKit::streetLamp(37, $g + 1, $z2);
            }
        }
        // semáforos en las esquinas de la plaza
        foreach ([[37, -81], [37, -43]] as [$x, $z]) {
            yield from BaKit::trafficLight($x, $g + 1, $z);
        }
    }

    /** Las dos calles que pasan al norte y al sur de la plaza. */
    private static function sideStreets(int $g): \Generator {
        foreach ([[-80, -77, -81, -83], [-48, -45, -44, -43]] as [$a, $b, $ac, $walk]) {
            yield from self::fill(37, $a, 75, $b, $g, self::asphalt());
            yield from self::acequiaZ($ac, 42, 75, $g);
            yield from self::fill(42, min($walk, $ac === -81 ? -82 : -43), 75, max($walk, $ac === -81 ? -82 : -42), $g, self::sidewalk());
            // la acequia de la avenida pasa por debajo de la calle
            for ($z = $a; $z <= $b; $z++) {
                yield [36, $g, $z, V::STONE_BRICK_SLAB()];
            }
        }
        yield from self::fill(42, -76, 68, -76, $g, self::sidewalk());
        // senda peatonal pintada (cebra) donde se cruza hacia la plaza
        foreach ([[54, -80, -77], [54, -48, -45]] as [$x0, $z1, $z2]) {
            for ($x = $x0; $x <= $x0 + 4; $x += 2) {
                for ($z = $z1; $z <= $z2; $z++) {
                    yield [$x, $g, $z, BaKit::concrete(DyeColor::WHITE)];
                }
            }
        }
    }

    // ------------------------------------------------------------------ Plaza Independencia

    private static function plaza(int $g): \Generator {
        [$x1, $z1, $x2, $z2] = self::PLAZA;
        $cx = intdiv($x1 + $x2, 2);
        $cz = intdiv($z1 + $z2, 2);
        // pasto, vereda alrededor y caminos en cruz y en diagonal hacia la fuente
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                $edge = $x === $x1 || $x === $x2 || $z === $z1 || $z === $z2;
                $cross = abs($x - $cx) <= 1 || abs($z - $cz) <= 1;
                $diag = abs(abs($x - $cx) - abs($z - $cz)) <= 1;
                $ring = abs(sqrt(($x - $cx) ** 2 + ($z - $cz) ** 2) - 8) < 1.1;
                $b = match (true) {
                    $edge => V::POLISHED_ANDESITE(),
                    $cross || $diag || $ring => (($x + $z) % 2 === 0 ? V::POLISHED_GRANITE() : V::SMOOTH_STONE()),
                    default => V::GRASS(),
                };
                yield [$x, $g, $z, $b];
                if ($b instanceof \pocketmine\block\Grass) {
                    $r = self::h($x, 1, $z);
                    if ($r < 40) {
                        yield [$x, $g + 1, $z, $r % 3 === 0 ? V::POPPY() : V::DANDELION()];
                    } elseif ($r < 110) {
                        yield [$x, $g + 1, $z, V::TALL_GRASS()];
                    }
                }
            }
        }
        yield from self::fountain($cx, $cz, $g);
        // plátanos en los cuatro cuadros de pasto
        foreach ([[-1, -1], [1, -1], [-1, 1], [1, 1]] as [$sx, $sz]) {
            foreach ([[5, 10], [10, 5], [9, 12]] as [$a, $b]) {
                yield from BaKit::platano($cx + $sx * $a, $g + 1, $cz + $sz * $b);
            }
        }
        // bancos mirando a la fuente y faroles en el anillo
        foreach ([[0, -6, true, Facing::SOUTH], [0, 6, true, Facing::NORTH], [-6, 0, false, Facing::EAST], [6, 0, false, Facing::WEST]] as [$dx, $dz, $alongX, $face]) {
            yield from BaKit::bench($cx + $dx + ($alongX ? 3 : 0), $g + 1, $cz + $dz + ($alongX ? 0 : 3), $alongX, $face);
            yield from BaKit::bench($cx + $dx - ($alongX ? 3 : 0), $g + 1, $cz + $dz - ($alongX ? 0 : 3), $alongX, $face);
        }
        foreach ([[-4, -7], [4, 7], [-7, 4], [7, -4]] as [$dx, $dz]) {
            yield from BaKit::streetLamp($cx + $dx, $g + 1, $cz + $dz);
        }
        foreach ([[$x1, $z1], [$x2, $z1], [$x1, $z2], [$x2, $z2]] as [$x, $z]) {
            yield from BaKit::streetLamp($x, $g + 1, $z);
        }
        // mástil con la bandera en la entrada norte
        yield from BaKit::flagpole($cx + 3, $g + 1, $z1 + 1, 9, 5);
    }

    /** La fuente del medio: pileta redonda alzada (se puede salir saltando) con un pedestal de luz en el centro. */
    private static function fountain(int $cx, int $cz, int $g): \Generator {
        for ($dx = -5; $dx <= 5; $dx++) {
            for ($dz = -5; $dz <= 5; $dz++) {
                $d = sqrt($dx * $dx + $dz * $dz);
                if ($d > 5.4) {
                    continue;
                }
                $x = $cx + $dx;
                $z = $cz + $dz;
                if ($d > 4.4) {
                    yield [$x, $g, $z, V::POLISHED_DIORITE()];
                    yield [$x, $g + 1, $z, V::POLISHED_DIORITE()];
                    continue;
                }
                yield [$x, $g, $z, ($dx + $dz) % 3 === 0 && $d > 2 ? V::SEA_LANTERN() : V::PRISMARINE()];
                if ($d <= 1.6) {
                    yield [$x, $g + 1, $z, V::POLISHED_DIORITE()];
                    yield [$x, $g + 2, $z, $d < 0.5 ? V::POLISHED_DIORITE() : V::QUARTZ_SLAB()];
                } else {
                    yield [$x, $g + 1, $z, V::WATER()];
                }
            }
        }
        yield [$cx, $g + 3, $cz, V::SEA_LANTERN()];
        yield [$cx, $g + 4, $cz, V::END_ROD()];
    }

    // ------------------------------------------------------------------ Teatro Independencia

    private static function teatro(int $g): \Generator {
        $x1 = 46;
        $x2 = 64;
        $zf = -86;
        $zb = -104;
        $top = $g + 13;
        $wall = static fn(int $x, int $y, int $z): Block => ($y - $g) % 5 === 0 ? V::SMOOTH_QUARTZ() : V::SMOOTH_SANDSTONE();
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $zb; $z <= $zf; $z++) {
                $edge = $x === $x1 || $x === $x2 || $z === $zb || $z === $zf;
                yield [$x, $g, $z, $edge ? V::SMOOTH_QUARTZ() : V::DARK_OAK_PLANKS()];
                for ($y = $g + 1; $y < $top; $y++) {
                    yield [$x, $y, $z, $edge ? $wall($x, $y, $z) : V::AIR()];
                }
                yield [$x, $top, $z, $edge ? V::QUARTZ_SLAB() : V::SMOOTH_STONE()];
            }
        }
        // escalinata y pórtico con seis columnas
        for ($x = $x1 - 1; $x <= $x2 + 1; $x++) {
            foreach ([-85, -84, -83] as $k => $z) {
                yield [$x, $g + 1, $z, $k === 2 ? V::QUARTZ_SLAB() : V::SMOOTH_QUARTZ()];
            }
        }
        foreach ([47, 50, 53, 57, 60, 63] as $x) {
            for ($y = $g + 2; $y <= $g + 9; $y++) {
                yield [$x, $y, -84, V::QUARTZ_PILLAR()];
            }
        }
        for ($x = $x1 - 1; $x <= $x2 + 1; $x++) {
            for ($z = -85; $z <= -83; $z++) {
                yield [$x, $g + 10, $z, V::SMOOTH_QUARTZ()];
            }
            yield [$x, $g + 11, -83, V::QUARTZ_SLAB()];
        }
        // frontón triangular
        for ($k = 0; $k <= 4; $k++) {
            for ($x = 55 - 8 + $k * 2; $x <= 55 + 8 - $k * 2; $x++) {
                yield [$x, $g + 11 + $k, -85, $k === 4 ? V::QUARTZ_SLAB() : V::SMOOTH_QUARTZ()];
            }
        }
        yield [55, $g + 12, -85, V::GOLD()];
        // puertas y ventanas altas de la fachada
        for ($x = 53; $x <= 57; $x++) {
            for ($y = $g + 2; $y <= $g + 5; $y++) {
                yield [$x, $y, $zf, V::AIR()];
            }
        }
        foreach ([48, 61] as $x) {
            for ($y = $g + 3; $y <= $g + 8; $y++) {
                yield [$x, $y, $zf, V::GLASS_PANE()];
                yield [$x + 1, $y, $zf, V::GLASS_PANE()];
            }
        }
        // hall con alfombra roja y la sala: escenario al fondo, telón, butacas y palcos
        for ($z = -95; $z <= -87; $z++) {
            for ($x = 53; $x <= 57; $x++) {
                yield [$x, $g + 1, $z, BaKit::carpet(DyeColor::RED)];
            }
        }
        for ($x = 47; $x <= 63; $x++) {
            for ($z = -103; $z <= -99; $z++) {
                yield [$x, $g + 1, $z, V::SPRUCE_PLANKS()];
                yield [$x, $g + 2, $z, $z === -99 && ($x === 47 || $x === 63) ? V::LANTERN() : V::AIR()];
            }
            // telón rojo abierto a los costados y luces arriba
            if ($x <= 49 || $x >= 61) {
                for ($y = $g + 2; $y <= $g + 9; $y++) {
                    yield [$x, $y, -99, BaKit::wool(DyeColor::RED)];
                }
            }
            yield [$x, $g + 10, -99, BaKit::wool(DyeColor::RED)];
            yield [$x, $g + 9, -101, $x % 3 === 0 ? V::SEA_LANTERN() : V::AIR()];
        }
        yield from BaKit::flight(54, $g + 1, -98, 0, -1, 1, 3, 1, 0, V::SPRUCE_STAIRS(), V::SPRUCE_PLANKS());
        // butacas: filas de escalones rojos que van subiendo
        for ($row = 0; $row < 5; $row++) {
            $z = -96 + $row * 2;
            for ($x = 47; $x <= 63; $x++) {
                if ($x >= 54 && $x <= 56) {
                    continue;
                }
                for ($u = 0; $u < intdiv($row, 2); $u++) {
                    yield [$x, $g + 1 + $u, $z, V::DARK_OAK_PLANKS()];
                    yield [$x, $g + 1 + $u, $z + 1, V::DARK_OAK_PLANKS()];
                }
                yield [$x, $g + 1 + intdiv($row, 2), $z, BaKit::stair(V::RED_NETHER_BRICK_STAIRS(), Facing::NORTH)];
            }
        }
        // palcos dorados a los costados
        foreach ([47, 63] as $x) {
            for ($z = -97; $z <= -88; $z++) {
                yield [$x, $g + 5, $z, V::DARK_OAK_PLANKS()];
                yield [$x + ($x === 47 ? 1 : -1), $g + 6, $z, $z % 3 === 0 ? V::GOLD() : V::DARK_OAK_FENCE()];
            }
        }
        foreach ([[51, -92], [59, -92]] as [$x, $z]) {
            yield [$x, $g + 12, $z, V::CHAIN()];
            yield [$x, $g + 11, $z, BaKit::hanging()];
        }
        yield [55, $g + 12, -92, V::GLOWSTONE()];
    }

    // ------------------------------------------------------------------ Peatonal Sarmiento

    private const SHOPS_NORTH = ["cafe", "libreria", "vinoteca", "artesanias", "heladeria", "kiosco"];
    private const SHOPS_SOUTH = ["empanadas", "chocolates", "montana", "regionales", "jugueteria", "bicis"];

    private static function peatonal(int $g): \Generator {
        // la peatonal: baldosas claras de borde a borde, sin autos
        for ($x = 69; $x <= 108; $x++) {
            for ($z = -64; $z <= -60; $z++) {
                yield [$x, $g, $z, ($x + $z) % 3 === 0 ? V::POLISHED_DIORITE() : V::SMOOTH_SANDSTONE()];
            }
        }
        // árboles en el medio, mesas de café a los costados
        for ($x = 74; $x <= 106; $x += 8) {
            yield from BaKit::platano($x, $g + 1, -62);
            yield [$x - 1, $g, -62, V::GRASS()];
            yield [$x + 1, $g, -62, V::GRASS()];
        }
        for ($x = 77; $x <= 105; $x += 8) {
            yield from BaKit::table($x, $g + 1, -62);
            yield [$x - 1, $g + 1, -62, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::WEST)];
            yield [$x + 1, $g + 1, -62, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::EAST)];
        }
        foreach ([71, 87, 103] as $x) {
            yield from BaKit::streetLamp($x, $g + 1, -64);
            yield from BaKit::streetLamp($x + 4, $g + 1, -60);
        }
        foreach (self::SHOPS_NORTH as $i => $kind) {
            yield from self::shop(72 + $i * 6, -65, true, $kind, $g);
        }
        foreach (self::SHOPS_SOUTH as $i => $kind) {
            yield from self::shop(72 + $i * 6, -59, false, $kind, $g);
        }
    }

    /**
     * Un negocio de 6 de frente y 7 de fondo, con vidriera, puerta y toldo. $front es la z de la fachada;
     * si $north el negocio queda al norte de la peatonal y mira al sur.
     */
    private static function shop(int $x1, int $front, bool $north, string $kind, int $g): \Generator {
        $x2 = $x1 + 5;
        $dir = $north ? -1 : 1;
        $back = $front + $dir * 7;
        $colors = ["cafe" => DyeColor::BROWN, "libreria" => DyeColor::GREEN, "vinoteca" => DyeColor::PURPLE, "artesanias" => DyeColor::ORANGE,
            "heladeria" => DyeColor::PINK, "kiosco" => DyeColor::YELLOW, "empanadas" => DyeColor::RED, "chocolates" => DyeColor::BROWN,
            "montana" => DyeColor::BLUE, "regionales" => DyeColor::LIME, "jugueteria" => DyeColor::MAGENTA, "bicis" => DyeColor::CYAN];
        $color = $colors[$kind];
        $za = min($front, $back);
        $zb = max($front, $back);
        $wall = intdiv($x1, 6) % 2 === 0 ? V::BRICKS() : BaKit::clay(DyeColor::WHITE);
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $za; $z <= $zb; $z++) {
                $edge = $x === $x1 || $x === $x2 || $z === $za || $z === $zb;
                yield [$x, $g, $z, $edge ? V::STONE_BRICKS() : ($kind === "cafe" || $kind === "heladeria" ? (($x + $z) % 2 === 0 ? BaKit::concrete(DyeColor::WHITE) : BaKit::concrete(DyeColor::BLACK)) : V::OAK_PLANKS())];
                for ($y = $g + 1; $y <= $g + 5; $y++) {
                    yield [$x, $y, $z, $edge ? $wall : V::AIR()];
                }
                yield [$x, $g + 6, $z, $edge ? V::STONE_BRICK_SLAB() : V::SMOOTH_STONE_SLAB()];
            }
        }
        // vidriera y puerta en la fachada
        for ($x = $x1 + 1; $x <= $x2 - 1; $x++) {
            for ($y = $g + 1; $y <= $g + 3; $y++) {
                yield [$x, $y, $front, $x === $x1 + 2 ? V::AIR() : ($y === $g + 1 ? $wall : V::GLASS_PANE())];
            }
            yield [$x, $g + 4, $front, BaKit::wool($color)];
            // toldo inclinado sobre la vereda
            yield [$x, $g + 4, $front - $dir, BaKit::wool($x % 2 === 0 ? $color : DyeColor::WHITE)];
        }
        yield [$x1 + 2, $g + 3, $front - $dir, BaKit::hanging()];
        // farolito y lámpara adentro
        yield [$x1 + 3, $g + 5, $front + $dir * 3, BaKit::hanging()];
        $in = static fn(int $u, int $v): array => [$x1 + $u, $front + $dir * $v];
        $put = static function (int $u, int $v, int $dy, Block $b) use ($in, $g): array {
            [$x, $z] = $in($u, $v);
            return [$x, $g + $dy, $z, $b];
        };
        // el mostrador al fondo
        for ($u = 1; $u <= 4; $u++) {
            yield $put($u, 5, 1, V::SPRUCE_PLANKS());
        }
        switch ($kind) {
            case "cafe":
                yield from BaKit::table($in(3, 2)[0], $g + 1, $in(3, 2)[1]);
                yield $put(4, 2, 1, BaKit::stair(V::DARK_OAK_STAIRS(), Facing::WEST));
                yield $put(2, 5, 2, V::CAULDRON());
                yield $put(4, 6, 1, V::BARREL());
                break;
            case "libreria":
                for ($v = 1; $v <= 6; $v++) {
                    yield $put(1, $v, 1, V::BOOKSHELF());
                    yield $put(1, $v, 2, V::BOOKSHELF());
                    yield $put(1, $v, 3, V::BOOKSHELF());
                }
                yield $put(3, 3, 1, V::LECTERN());
                break;
            case "vinoteca":
                for ($v = 1; $v <= 6; $v++) {
                    yield $put(4, $v, 1, V::BARREL());
                    yield $put(4, $v, 2, V::BARREL());
                }
                break;
            case "artesanias":
                foreach ([DyeColor::RED, DyeColor::BLACK, DyeColor::WHITE, DyeColor::ORANGE] as $v => $c) {
                    yield $put(1, $v + 2, 2, BaKit::wool($c));
                    yield $put(1, $v + 2, 3, BaKit::wool($c));
                }
                yield $put(3, 2, 1, V::LOOM());
                yield $put(4, 5, 2, V::FLOWER_POT());
                break;
            case "heladeria":
                foreach ([DyeColor::WHITE, DyeColor::PINK, DyeColor::BROWN, DyeColor::YELLOW] as $u => $c) {
                    yield $put($u + 1, 5, 2, BaKit::glass($c));
                }
                yield $put(4, 1, 1, BaKit::stair(V::OAK_STAIRS(), Facing::WEST));
                break;
            case "kiosco":
                yield $put(2, 5, 2, V::CAKE());
                yield $put(3, 5, 2, V::CANDLE());
                for ($v = 1; $v <= 4; $v++) {
                    yield $put(4, $v, 1, BaKit::clay($v % 2 === 0 ? DyeColor::YELLOW : DyeColor::RED));
                }
                break;
            case "empanadas":
                yield $put(1, 6, 1, V::SMOKER());
                yield $put(2, 6, 1, V::FURNACE());
                yield $put(2, 6, 2, V::FURNACE());
                yield $put(3, 5, 2, V::CAKE());
                yield from BaKit::table($in(3, 2)[0], $g + 1, $in(3, 2)[1]);
                break;
            case "chocolates":
                foreach ([1, 2, 3, 4] as $u) {
                    yield $put($u, 5, 2, $u % 2 === 0 ? V::DARK_OAK_SLAB() : BaKit::clay(DyeColor::BROWN));
                }
                yield $put(1, 2, 1, BaKit::clay(DyeColor::BROWN));
                yield $put(1, 2, 2, BaKit::clay(DyeColor::WHITE));
                break;
            case "montana":
                foreach ([[1, 2, DyeColor::ORANGE], [1, 4, DyeColor::BLUE]] as [$u, $v, $c]) {
                    yield $put($u, $v, 1, BaKit::wool($c));
                    yield $put($u, $v, 2, BaKit::wool($c));
                }
                yield $put(4, 2, 1, V::CHAIN());
                yield $put(4, 3, 1, V::LANTERN());
                yield $put(3, 5, 2, V::BARREL());
                break;
            case "regionales":
                for ($v = 1; $v <= 5; $v++) {
                    yield $put(4, $v, 1, V::OAK_PLANKS());
                    yield $put(4, $v, 2, $v % 2 === 0 ? V::HONEYCOMB() : BaKit::clay(DyeColor::ORANGE));
                }
                yield $put(2, 5, 2, V::FLOWER_POT());
                break;
            case "jugueteria":
                foreach ([DyeColor::RED, DyeColor::LIME, DyeColor::LIGHT_BLUE, DyeColor::YELLOW] as $v => $c) {
                    yield $put(1, $v + 1, 1, BaKit::concrete($c));
                    yield $put(4, $v + 1, 1, BaKit::wool($c));
                }
                yield $put(2, 5, 2, V::JUKEBOX());
                break;
            case "bicis":
                for ($v = 1; $v <= 4; $v++) {
                    yield $put(4, $v, 1, V::IRON_BARS());
                }
                yield $put(1, 2, 1, V::ANVIL());
                yield $put(1, 4, 1, V::CHAIN());
                break;
        }
    }

    // ------------------------------------------------------------------ Plaza España

    private static function plazaEspana(int $g): \Generator {
        $x1 = 46;
        $x2 = 64;
        $z1 = -40;
        $z2 = -24;
        $cx = 55;
        $cz = -32;
        $tile = static fn(int $x, int $z): Block => match ((abs($x) + abs($z)) % 4) {
            0 => BaKit::concrete(DyeColor::BLUE), 1, 3 => BaKit::concrete(DyeColor::WHITE), default => BaKit::concrete(DyeColor::YELLOW),
        };
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                $path = abs($x - $cx) <= 1 || abs($z - $cz) <= 1 || $x === $x1 || $x === $x2 || $z === $z1 || $z === $z2;
                yield [$x, $g, $z, $path ? (($x + $z) % 2 === 0 ? V::BRICKS() : V::SMOOTH_SANDSTONE()) : V::GRASS()];
            }
        }
        // fuente de azulejos
        for ($dx = -3; $dx <= 3; $dx++) {
            for ($dz = -3; $dz <= 3; $dz++) {
                $x = $cx + $dx;
                $z = $cz + $dz;
                yield [$x, $g, $z, $tile($x, $z)];
                yield [$x, $g + 1, $z, abs($dx) === 3 || abs($dz) === 3 ? $tile($x + 1, $z) : V::WATER()];
            }
        }
        yield [$cx, $g + 1, $cz, $tile($cx, $cz)];
        yield [$cx, $g + 2, $cz, $tile($cx + 1, $cz)];
        yield [$cx, $g + 3, $cz, V::FLOWER_POT()];
        // bancos con respaldo de azulejos y pérgolas con flores en las cuatro esquinas
        foreach ([[49, -37], [61, -37], [49, -27], [61, -27]] as $i => [$bx, $bz]) {
            for ($dx = -1; $dx <= 1; $dx++) {
                yield [$bx + $dx, $g + 1, $bz, BaKit::stair(V::BRICK_STAIRS(), $bz < $cz ? Facing::SOUTH : Facing::NORTH)];
                yield [$bx + $dx, $g + 1, $bz + ($bz < $cz ? -1 : 1), $tile($bx + $dx, $bz)];
                yield [$bx + $dx, $g + 2, $bz + ($bz < $cz ? -1 : 1), $tile($bx + $dx + 1, $bz)];
            }
            yield from BaKit::planter($bx + ($bx < $cx ? -2 : 2), $g + 1, $bz, $i);
        }
        foreach ([[$x1 + 1, $z1 + 1], [$x2 - 1, $z1 + 1], [$x1 + 1, $z2 - 1], [$x2 - 1, $z2 - 1]] as [$x, $z]) {
            yield from BaKit::streetLamp($x, $g + 1, $z);
        }
        // mural de azulejos al fondo, mirando a la plaza
        for ($x = 50; $x <= 60; $x++) {
            for ($y = $g + 1; $y <= $g + 4; $y++) {
                yield [$x, $y, $z2 + 1, $y === $g + 4 ? V::BRICK_SLAB() : $tile($x, $y)];
            }
        }
        foreach ([48, 62] as $x) {
            yield from BaKit::roundTree($x, $g + 1, -32, 5, V::DARK_OAK_LOG(), V::FLOWERING_AZALEA_LEAVES()->setNoDecay(true), 2);
        }
        // camino desde la plaza España hasta la calle
        yield from self::fill(54, -41, 56, -41, $g, self::sidewalk());
    }
}
