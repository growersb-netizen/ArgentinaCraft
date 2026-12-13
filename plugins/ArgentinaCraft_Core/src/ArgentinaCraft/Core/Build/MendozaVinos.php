<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\math\Facing;

/**
 * La bodega (sala de degustación, tanques de acero, sala de barricas y una cava bajo tierra) y los viñedos
 * con racimos de Malbec y Torrontés. La bodega queda donde estaba, al norte de la llegada.
 */
final class MendozaVinos {

    public const X1 = -13;
    public const X2 = 7;
    public const Z1 = -35;
    public const Z2 = -23;
    /** Puerta de la bodega (x de -4 a -2), mirando al sur. */
    public const DOOR_X = -3;
    /** Hileras del viñedo: la primera (x = 40) se saca porque ahí pasa la vereda de la avenida. */
    public const ROWS_FROM = 48;
    public const ROWS_TO = 96;
    public const ROW_Z1 = -20;
    public const ROW_Z2 = 40;

    private static function h(int $x, int $y, int $z): int {
        return crc32("vi" . "nos" . $x . "," . $y . "," . $z) % 1000;
    }

    public static function ops(int $g): \Generator {
        yield from self::vineyard($g);
        yield from self::bodega($g);
        yield from self::cava($g);
        yield from self::porch($g);
    }

    // ------------------------------------------------------------------ viñedos

    private static function vineyard(int $g): \Generator {
        // la hilera vieja de x = 40 queda debajo de la vereda de la avenida
        yield from BaKit::air(40, $g + 1, self::ROW_Z1, 40, $g + 2, self::ROW_Z2);
        for ($x = self::ROWS_FROM; $x <= self::ROWS_TO; $x += 8) {
            $malbec = intdiv($x - self::ROWS_FROM, 8) % 2 === 0;
            $grape = BaKit::wool($malbec ? DyeColor::PURPLE : DyeColor::LIME);
            for ($z = self::ROW_Z1; $z <= self::ROW_Z2; $z++) {
                $end = $z === self::ROW_Z1 || $z === self::ROW_Z2;
                if ($end) {
                    // poste cabecero con una rosa, como en los viñedos de verdad
                    for ($y = $g + 1; $y <= $g + 3; $y++) {
                        yield [$x, $y, $z, V::SPRUCE_LOG()];
                    }
                    yield [$x, $g + 4, $z, V::SPRUCE_FENCE()];
                    yield [$x + ($z === self::ROW_Z1 ? 1 : -1), $g + 1, $z + ($z === self::ROW_Z1 ? -1 : 1), V::ROSE_BUSH()];
                    yield [$x + ($z === self::ROW_Z1 ? 1 : -1), $g + 2, $z + ($z === self::ROW_Z1 ? -1 : 1), V::ROSE_BUSH()->setTop(true)];
                    continue;
                }
                // el tronco de la parra, los postes cada 6 y el alambre arriba
                $post = $z % 6 === 0;
                yield [$x, $g, $z, V::DIRT()];
                yield [$x, $g + 1, $z, $post ? V::SPRUCE_FENCE() : V::DARK_OAK_FENCE()];
                yield [$x, $g + 2, $z, V::OAK_LEAVES()->setNoDecay(true)];
                if ($post) {
                    yield [$x, $g + 3, $z, V::SPRUCE_FENCE()];
                }
                // la parra se abre a los costados y los racimos cuelgan debajo
                foreach ([-1, 1] as $s) {
                    yield [$x + $s, $g + 2, $z, V::OAK_LEAVES()->setNoDecay(true)];
                    if (($z + ($s > 0 ? 1 : 0)) % 3 === 0) {
                        yield [$x + $s, $g + 1, $z, $grape];
                    }
                }
            }
            // cartel de la variedad en la punta de la hilera
            yield [$x + 1, $g + 1, self::ROW_Z1 - 1, V::SPRUCE_FENCE()];
        }
        // cajones de la vendimia en algunos pasillos (dejan 4 de paso)
        foreach ([[52, 4], [60, 14], [68, 26], [76, -8], [84, 6], [92, 20]] as [$x, $z]) {
            yield [$x - 2, $g + 1, $z, V::BARREL()->setFacing(Facing::UP)];
            yield [$x - 2, $g + 2, $z, BaKit::carpet(DyeColor::PURPLE)];
        }
        // una carreta cargada de uvas en la entrada del viñedo
        yield from self::cart(44, $g, -24);
    }

    private static function cart(int $x, int $g, int $z): \Generator {
        for ($dx = 0; $dx <= 3; $dx++) {
            for ($dz = 0; $dz <= 1; $dz++) {
                yield [$x + $dx, $g + 2, $z + $dz, V::SPRUCE_SLAB()];
                yield [$x + $dx, $g + 3, $z + $dz, BaKit::wool(($dx + $dz) % 2 === 0 ? DyeColor::PURPLE : DyeColor::MAGENTA)];
            }
        }
        foreach ([[0, -1], [3, -1], [0, 2], [3, 2]] as [$dx, $dz]) {
            yield [$x + $dx, $g + 1, $z + $dz, V::DARK_OAK_LOG()];
        }
        yield [$x - 1, $g + 2, $z, V::SPRUCE_FENCE()];
        yield [$x - 1, $g + 2, $z + 1, V::SPRUCE_FENCE()];
    }

    // ------------------------------------------------------------------ bodega

    private static function wall(int $x, int $y, int $z, int $g): Block {
        if ($y === $g + 1) {
            return V::COBBLESTONE();
        }
        return self::h($x, $y, $z) < 120 ? V::BRICKS() : V::MUD_BRICKS();
    }

    private static function bodega(int $g): \Generator {
        $x1 = self::X1;
        $x2 = self::X2;
        $z1 = self::Z1;
        $z2 = self::Z2;
        // se saca la bodega vieja
        yield from BaKit::air($x1 - 1, $g + 1, $z1 - 1, $x2 + 1, $g + 16, $z2 + 1);
        // piso de ladrillo y paredes de adobe con esquinas de ladrillo
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                yield [$x, $g, $z, ($x + $z) % 2 === 0 ? V::BRICKS() : V::PACKED_MUD()];
                $edge = $x === $x1 || $x === $x2 || $z === $z1 || $z === $z2;
                if (!$edge) {
                    yield [$x, $g + 7, $z, V::SPRUCE_PLANKS()];
                    continue;
                }
                $corner = ($x === $x1 || $x === $x2) && ($z === $z1 || $z === $z2);
                for ($y = $g + 1; $y <= $g + 6; $y++) {
                    yield [$x, $y, $z, $corner ? V::BRICKS() : self::wall($x, $y, $z, $g)];
                }
                yield [$x, $g + 7, $z, V::BRICKS()];
            }
        }
        // ventanas altas con rejas, de dos de alto, cada 4
        for ($x = $x1 + 2; $x <= $x2 - 2; $x += 4) {
            if (abs($x - self::DOOR_X) <= 2) {
                continue;
            }
            foreach ([$z1, $z2] as $z) {
                yield [$x, $g + 3, $z, V::IRON_BARS()];
                yield [$x, $g + 4, $z, V::IRON_BARS()];
                yield [$x, $g + 5, $z, BaKit::stair(V::BRICK_STAIRS(), $z === $z1 ? Facing::SOUTH : Facing::NORTH, true)];
            }
        }
        foreach ([$x1, $x2] as $x) {
            foreach ([-32, -26] as $z) {
                yield [$x, $g + 3, $z, V::IRON_BARS()];
                yield [$x, $g + 4, $z, V::IRON_BARS()];
            }
        }
        // portón de entrada en arco, de 3 de ancho
        for ($x = self::DOOR_X - 1; $x <= self::DOOR_X + 1; $x++) {
            for ($y = $g + 1; $y <= $g + 3; $y++) {
                yield [$x, $y, $z2, V::AIR()];
            }
            yield [$x, $g + 4, $z2, $x === self::DOOR_X ? V::AIR() : BaKit::stair(V::BRICK_STAIRS(), $x < self::DOOR_X ? Facing::EAST : Facing::WEST, true)];
        }
        yield [self::DOOR_X, $g + 5, $z2, V::GOLD()];
        yield [self::DOOR_X - 3, $g + 3, $z2 + 1, V::LANTERN()];
        yield [self::DOOR_X + 3, $g + 3, $z2 + 1, V::LANTERN()];
        yield [self::DOOR_X - 3, $g + 2, $z2 + 1, V::BRICK_WALL()];
        yield [self::DOOR_X + 3, $g + 2, $z2 + 1, V::BRICK_WALL()];
        // techo a dos aguas de tejas (cumbrera a lo largo de x)
        $mid = intdiv($z1 + $z2, 2);
        for ($x = $x1 - 1; $x <= $x2 + 1; $x++) {
            for ($z = $z1 - 1; $z <= $z2 + 1; $z++) {
                $k = min($z - ($z1 - 1), ($z2 + 1) - $z);
                $y = $g + 7 + $k;
                if ($z === $mid) {
                    yield [$x, $y, $z, V::GRANITE_SLAB()];
                    continue;
                }
                yield [$x, $y, $z, BaKit::stair(V::GRANITE_STAIRS(), $z < $mid ? Facing::SOUTH : Facing::NORTH)];
                // los hastiales se cierran con adobe
                if (($x === $x1 || $x === $x2) && $k >= 1) {
                    for ($yy = $g + 8; $yy < $y; $yy++) {
                        yield [$x, $yy, $z, V::MUD_BRICKS()];
                    }
                }
            }
        }
        // el nombre en el hastial de adelante
        foreach ([$x1, $x2] as $x) {
            yield [$x, $g + 10, $mid, V::GOLD()];
        }
        yield from self::tasting($g);
        yield from self::divider($g);
        yield from self::tanks($g);
        yield from self::barrels($g);
    }

    /** Sala de degustación: mostrador, mesas, barriles de muestra y una pizarra. */
    private static function tasting(int $g): \Generator {
        // alfombra de entrada
        for ($z = -27; $z <= -24; $z++) {
            yield [self::DOOR_X, $g + 1, $z, BaKit::carpet(DyeColor::PURPLE)];
        }
        // mostrador al oeste, con barriles detrás
        for ($z = -27; $z <= -24; $z++) {
            yield [-9, $g + 1, $z, V::SPRUCE_PLANKS()];
            yield [-9, $g + 2, $z, V::SPRUCE_SLAB()];
            yield [-12, $g + 1, $z, V::BARREL()->setFacing(Facing::EAST)];
            yield [-12, $g + 2, $z, V::BARREL()->setFacing(Facing::EAST)];
            yield [-12, $g + 3, $z, $z % 2 === 0 ? V::CANDLE()->setCount(2)->setLit(true) : V::FLOWER_POT()];
        }
        yield [-9, $g + 3, -25, V::BREWING_STAND()];
        yield [-9, $g + 3, -27, V::CAKE()];
        yield [-10, $g + 1, -27, V::SPRUCE_FENCE_GATE()->setFacing(Facing::NORTH)->setOpen(true)];
        // mesas con banquetas
        foreach ([[1, -26], [5, -26], [1, -24], [5, -24]] as [$x, $z]) {
            if ($z === -24 && $x === 1) {
                continue;
            }
            yield from BaKit::table($x, $g + 1, $z);
            yield [$x - 1, $g + 1, $z, BaKit::stair(V::SPRUCE_STAIRS(), Facing::WEST)];
            yield [$x + 1, $g + 1, $z, BaKit::stair(V::SPRUCE_STAIRS(), Facing::EAST)];
        }
        yield [6, $g + 1, -27, V::LECTERN()->setFacing(Facing::WEST)];
        // pizarra con las variedades (cuadro de lana) y faroles colgando
        yield from BaKit::painting(static fn(int $dx, int $dy): array => [-8 + $dx, $g + 3 + $dy, -27], DyeColor::PURPLE, DyeColor::LIME, 3, 2);
        foreach ([[-6, -25], [0, -25], [4, -25]] as [$x, $z]) {
            yield [$x, $g + 6, $z, BaKit::hanging()];
        }
    }

    /** Pared con arco entre la degustación y la sala de barricas. */
    private static function divider(int $g): \Generator {
        for ($x = self::X1 + 1; $x <= self::X2 - 1; $x++) {
            for ($y = $g + 1; $y <= $g + 6; $y++) {
                $open = abs($x - self::DOOR_X) <= 1 && $y <= $g + 3;
                yield [$x, $y, -28, $open ? V::AIR() : self::wall($x, $y, -28, $g)];
            }
        }
        yield [self::DOOR_X, $g + 4, -28, V::AIR()];
    }

    /** Los tanques de acero inoxidable al oeste: columnas de hierro con escalerita y pasarela. */
    private static function tanks(int $g): \Generator {
        foreach ([[-11, -33], [-11, -30]] as [$x, $z]) {
            for ($dx = 0; $dx <= 1; $dx++) {
                for ($dz = 0; $dz <= 1; $dz++) {
                    for ($y = $g + 1; $y <= $g + 5; $y++) {
                        yield [$x + $dx, $y, $z + $dz, $y === $g + 1 ? V::POLISHED_ANDESITE() : V::IRON()];
                    }
                    yield [$x + $dx, $g + 6, $z + $dz, V::IRON_TRAPDOOR()];
                }
            }
            yield [$x + 2, $g + 1, $z, V::HOPPER()];
        }
        // caño que baja del techo a cada tanque
        yield [-11, $g + 6, -31, V::CHAIN()];
    }

    /** La sala de barricas: hileras de toneles de roble, dos de alto, con velas y un pasillo al medio. */
    private static function barrels(int $g): \Generator {
        for ($x = -7; $x <= 6; $x++) {
            // contra la pared del fondo
            yield [$x, $g + 1, -34, V::BARREL()->setFacing(Facing::SOUTH)];
            yield [$x, $g + 2, -34, V::BARREL()->setFacing(Facing::SOUTH)];
            if ($x % 3 === 0) {
                yield [$x, $g + 3, -34, V::CANDLE()->setCount(3)->setLit(true)];
            }
        }
        // una isla de toneles al oeste del pasillo
        for ($x = -7; $x <= -5; $x++) {
            yield [$x, $g + 1, -31, V::BARREL()->setFacing(Facing::EAST)];
            yield [$x, $g + 2, -31, V::BARREL()->setFacing(Facing::EAST)];
        }
        // la bajada a la cava (al este), con baranda
        for ($x = -1; $x <= 3; $x++) {
            yield [$x, $g + 1, -31, V::SPRUCE_FENCE()];
        }
        yield [-1, $g + 1, -30, V::SPRUCE_FENCE()];
        yield [-1, $g + 1, -29, V::SPRUCE_FENCE()];
        yield [4, $g + 1, -31, V::SPRUCE_FENCE()];
        foreach ([[-5, -32], [2, -32], [-3, -30]] as [$x, $z]) {
            yield [$x, $g + 6, $z, BaKit::hanging()];
        }
    }

    /**
     * La cava: un sótano fresco y bajito debajo de la sala de barricas, con botellas acostadas, velas y la mesa
     * del enólogo. Se baja por dos escalones al este. El piso va donde estaba la roca dura del mundo.
     */
    private static function cava(int $g): \Generator {
        $x1 = self::X1 + 1;
        $x2 = self::X2 - 1;
        $z1 = -34;
        $z2 = -29;
        $floor = $g - 3;
        for ($x = $x1 - 1; $x <= $x2 + 1; $x++) {
            for ($z = $z1 - 1; $z <= $z2 + 1; $z++) {
                $edge = $x < $x1 || $x > $x2 || $z < $z1 || $z > $z2;
                yield [$x, $floor, $z, $edge ? V::STONE_BRICKS() : (($x + $z) % 2 === 0 ? V::BRICKS() : V::POLISHED_ANDESITE())];
                for ($y = $floor + 1; $y <= $g - 1; $y++) {
                    yield [$x, $y, $z, $edge ? V::STONE_BRICKS() : V::AIR()];
                }
            }
        }
        // escalera: de la sala de barricas (x = 4) baja hacia el oeste
        for ($z = -30; $z <= -29; $z++) {
            for ($x = 0; $x <= 3; $x++) {
                yield [$x, $g, $z, V::AIR()];
            }
            yield [3, $g - 1, $z, BaKit::stair(V::BRICK_STAIRS(), Facing::EAST)];
            yield [3, $g - 2, $z, V::BRICKS()];
            yield [2, $g - 2, $z, BaKit::stair(V::BRICK_STAIRS(), Facing::EAST)];
        }
        // botelleros de pared (barriles acostados) con velas arriba
        for ($x = $x1; $x <= $x2; $x++) {
            yield [$x, $g - 2, $z1, V::BARREL()->setFacing(Facing::SOUTH)];
            if ($x % 3 === 0) {
                yield [$x, $g - 1, $z1, V::CANDLE()->setCount(3)->setLit(true)];
            }
        }
        for ($z = -33; $z <= -30; $z++) {
            yield [$x1, $g - 2, $z, V::BARREL()->setFacing(Facing::EAST)];
            if ($z % 2 === 0) {
                yield [$x1, $g - 1, $z, V::CANDLE()->setCount(2)->setLit(true)];
            }
        }
        // la mesa del enólogo y el cofre de los vinos guardados
        yield from BaKit::table(-6, $g - 2, -31);
        yield [-7, $g - 2, -31, BaKit::stair(V::SPRUCE_STAIRS(), Facing::WEST)];
        yield [-5, $g - 2, -31, BaKit::stair(V::SPRUCE_STAIRS(), Facing::EAST)];
        yield [-11, $g - 2, -29, V::CHEST()->setFacing(Facing::EAST)];
        // luz cálida metida en la pared del sur (el techo es bajito y no deja colgar faroles)
        foreach ([-8, -2, 4] as $x) {
            yield [$x, $g - 1, $z2 + 1, V::SHROOMLIGHT()];
        }
    }

    /** La galería de entrada con una parra encima y el camino de ladrillo hasta la llegada. */
    private static function porch(int $g): \Generator {
        $z0 = self::Z2 + 1;
        for ($x = -8; $x <= 2; $x++) {
            for ($z = $z0; $z <= $z0 + 3; $z++) {
                yield [$x, $g, $z, ($x + $z) % 2 === 0 ? V::BRICKS() : V::PACKED_MUD()];
                $post = ($x === -8 || $x === 2) && ($z === $z0 + 1 || $z === $z0 + 3);
                if ($post) {
                    for ($y = $g + 1; $y <= $g + 4; $y++) {
                        yield [$x, $y, $z, V::SPRUCE_FENCE()];
                    }
                }
                yield [$x, $g + 5, $z, self::h($x, 5, $z) < 700 ? V::OAK_LEAVES()->setNoDecay(true) : V::SPRUCE_SLAB()];
                if (self::h($x, 4, $z) < 220 && !$post) {
                    yield [$x, $g + 4, $z, BaKit::wool(self::h($x, 6, $z) < 600 ? DyeColor::PURPLE : DyeColor::LIME)];
                }
            }
        }
        foreach ([[-7, true, Facing::SOUTH], [1, true, Facing::SOUTH]] as [$x, $alongX, $face]) {
            yield from BaKit::bench($x, $g + 1, $z0, $alongX, $face);
        }
        // camino de ladrillo molido hasta la llegada
        for ($z = $z0 + 4; $z <= 0; $z++) {
            for ($x = self::DOOR_X - 1; $x <= self::DOOR_X + 1; $x++) {
                yield [$x, $g, $z, self::h($x, 0, $z) < 250 ? V::GRANITE() : BaKit::clay(DyeColor::ORANGE)];
            }
        }
        foreach ([-16, -9, -3] as $z) {
            yield from BaKit::streetLamp(self::DOOR_X - 2, $g + 1, $z);
        }
    }
}
