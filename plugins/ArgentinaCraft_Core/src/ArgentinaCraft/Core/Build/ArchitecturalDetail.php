<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\VanillaBlocks;
use pocketmine\math\Facing;

/** Acabados aplicados sobre las construcciones turísticas ya generadas. */
final class ArchitecturalDetail {

    public const BOUNDS = [
        "buenos_aires" => [-83, -37, 111, 145],
        "cordoba" => [-13, -39, 78, 49],
        "mendoza" => [-118, -58, 99, 42],
        "misiones" => [-31, 50, 31, 115],
    ];

    public static function ops(string $world, int $g): \Generator {
        yield from match ($world) {
            "buenos_aires" => self::buenosAires($g),
            "cordoba" => self::cordoba($g),
            "mendoza" => self::mendoza($g),
            "misiones" => self::misiones($g),
        };
    }

    private static function buenosAires(int $g): \Generator {
        $quartz = VanillaBlocks::SMOOTH_QUARTZ();
        $base = VanillaBlocks::POLISHED_GRANITE();
        $recess = Primitives::terracotta("PINK");
        $glass = VanillaBlocks::GLASS_PANE();
        // Balconies and layered cornices give the Casa Rosada a readable facade at street level.
        yield from Primitives::box(-22, $g + 12, -18, 22, $g + 12, -17, $quartz);
        yield from Primitives::box(-22, $g + 14, -18, 22, $g + 14, -17, $base);
        foreach ([-20, -15, -10, -5, 5, 10, 15, 20] as $x) {
            yield [$x, $g + 1, -17, $base];
            yield from Primitives::box($x, $g + 2, -17, $x, $g + 10, -17, VanillaBlocks::QUARTZ_PILLAR());
            yield [$x, $g + 11, -17, VanillaBlocks::CHISELED_QUARTZ()];
        }
        foreach ([-18, -12, -7, 7, 12, 18] as $x) {
            yield from Primitives::box($x - 1, $g + 4, -18, $x + 1, $g + 8, -18, $recess);
            yield from Primitives::box($x, $g + 5, -18, $x, $g + 7, -18, $glass);
            yield [$x, $g + 4, -17, $quartz];
        }
        yield from Primitives::box(-3, $g + 8, -17, 3, $g + 8, -16, $quartz);
        yield from Primitives::box(-3, $g + 9, -16, 3, $g + 9, -16, VanillaBlocks::IRON_BARS());
        yield from Primitives::box(-2, $g + 6, -17, 2, $g + 6, -17, $base);

        yield from Primitives::box(-2, $g + 2, -28, 2, $g + 2, -21,
            VanillaBlocks::CARPET()->setColor(Primitives::color("RED")));
        foreach ([-7, 7] as $x) {
            yield from Primitives::box($x, $g + 10, -26, $x, $g + 14, -26, $quartz);
            yield [$x, $g + 9, -26, VanillaBlocks::LANTERN()->setHanging(true)];
        }

        // Metal ridges and projecting awnings on both rows of Caminito. Door gaps stay clear.
        $colors = ["CYAN", "LIGHT_BLUE", "YELLOW", "ORANGE", "RED", "GREEN"];
        for ($i = 0; $i < 7; $i++) {
            $z = 6 + 9 * $i;
            $roof = $g + 7 + 3 * ($i % 3);
            foreach ([[-75, -74], [-65, -66]] as $index => [$wall, $eave]) {
                $rib = Primitives::concrete($colors[($i + $index * 3) % count($colors)]);
                foreach ([0, 2, 5, 7] as $dz) {
                    yield from Primitives::box($eave, $g + 1, $z + $dz, $eave, $g + 3, $z + $dz, $rib);
                }
                yield from Primitives::box($wall, $g + 5, $z, $eave, $g + 5, $z + 7, VanillaBlocks::RED_SANDSTONE_SLAB());
                yield from Primitives::box($eave, $roof, $z, $eave, $roof, $z + 7, $rib);
            }
        }

        // Layered rails and corner lights in the outer seating bowl, outside the penalty targets.
        foreach ([-1, 1] as $side) {
            for ($z = 45; $z <= 65; $z += 4) {
                $x = 85 + 20 * $side;
                yield [$x, $g + 6, $z, Primitives::concrete("YELLOW")];
                yield [$x, $g + 7, $z, VanillaBlocks::IRON_BARS()];
            }
        }
        foreach ([[72, 41], [98, 41], [72, 69], [98, 69]] as [$x, $z]) {
            yield from self::lamp($x, $g + 5, $z, VanillaBlocks::IRON_BARS());
        }
    }

    private static function cordoba(int $g): \Generator {
        $sand = VanillaBlocks::SMOOTH_SANDSTONE();
        $base = VanillaBlocks::STONE_BRICKS();
        foreach ([-8, -5, 5, 8] as $x) {
            yield [$x, $g + 1, -23, $base];
            yield from Primitives::box($x, $g + 2, -23, $x, $g + 5, -23, $sand);
        }
        yield from Primitives::box(-8, $g + 6, -23, 8, $g + 6, -23, $sand);
        foreach ([-6, 6] as $x) {
            yield [$x, $g + 4, -24, VanillaBlocks::GLASS_PANE()];
            yield [$x, $g + 3, -23, VanillaBlocks::RED_SANDSTONE_SLAB()];
        }
        for ($layer = 0; $layer <= 6; $layer++) {
            foreach ([[-37 + $layer, Facing::SOUTH], [-23 - $layer, Facing::NORTH]] as [$z, $facing]) {
                yield from Primitives::box(-9, $g + 9 + $layer, $z, 9, $g + 9 + $layer, $z,
                    VanillaBlocks::BRICK_STAIRS()->setFacing($facing));
            }
        }
        yield from Primitives::box(-9, $g + 15, -30, 9, $g + 15, -30, VanillaBlocks::BRICKS());
        yield from Primitives::box(-1, $g + 2, -34, 1, $g + 2, -26,
            VanillaBlocks::CARPET()->setColor(Primitives::color("BROWN")));
        yield from Primitives::box(3, $g + 2, -33, 6, $g + 2, -32, VanillaBlocks::SPRUCE_PLANKS());

        // Dock pylons and low rails frame the shore while leaving a three-block passage.
        for ($z = 39; $z <= 47; $z++) {
            foreach ([65, 69] as $x) {
                yield [$x, $g, $z, VanillaBlocks::SPRUCE_PLANKS()];
                yield [$x, $g + 1, $z, VanillaBlocks::SPRUCE_FENCE()];
            }
        }
        foreach ([[65, 39], [69, 39], [65, 46], [69, 46]] as [$x, $z]) {
            yield [$x, $g + 1, $z, VanillaBlocks::SPRUCE_LOG()];
            yield [$x, $g + 2, $z, VanillaBlocks::LANTERN()];
        }
    }

    private static function mendoza(int $g): \Generator {
        $stone = VanillaBlocks::POLISHED_ANDESITE();
        $brick = Primitives::terracotta("ORANGE");
        foreach ([-12, -8, 1, 6] as $x) {
            yield from Primitives::box($x, $g + 1, -23, $x, $g + 5, -23, $stone);
            yield [$x, $g + 6, -23, VanillaBlocks::RED_SANDSTONE_SLAB()];
        }
        yield from Primitives::box(-13, $g + 7, -35, 7, $g + 7, -35, $brick);
        yield from Primitives::box(-13, $g + 7, -23, 7, $g + 7, -23, $brick);
        foreach ([-31, -26] as $z) {
            yield from Primitives::box(-11, $g + 6, $z, 5, $g + 6, $z, VanillaBlocks::DARK_OAK_LOG());
            foreach ([-8, 0, 4] as $x) {
                yield [$x, $g + 5, $z, VanillaBlocks::LANTERN()->setHanging(true)];
            }
        }
        // Perimeter posts break up the uniform vineyard rows; the lanes stay open.
        for ($x = 40; $x <= 96; $x += 8) {
            foreach ([-20, 40] as $z) {
                yield from Primitives::box($x, $g + 1, $z, $x, $g + 3, $z, VanillaBlocks::OAK_LOG());
                yield [$x, $g + 4, $z, VanillaBlocks::OAK_SLAB()];
            }
        }
        foreach ([-114, -104] as $x) {
            yield from self::lamp($x, $g, -47, VanillaBlocks::SPRUCE_FENCE());
        }
    }

    private static function misiones(int $g): \Generator {
        $sediments = [VanillaBlocks::ANDESITE(), VanillaBlocks::COBBLESTONE(),
            VanillaBlocks::MOSSY_COBBLESTONE(), VanillaBlocks::POLISHED_ANDESITE()];
        // Retexture the rock face behind the water. The original falls run in the next block plane.
        for ($x = -22; $x <= 22; $x++) {
            for ($h = 1; $h <= 14; $h++) {
                $layer = intdiv($h + (int) (2 * sin($x / 5)) + 2, 3);
                $index = ($layer + (Structures::hash($x * 91 + $h) % 3 === 0 ? 1 : 0)) % count($sediments);
                yield [$x, $g + $h, 108, $sediments[$index]];
            }
        }
        foreach ([-25, 25] as $x) {
            yield from Primitives::disc($x, 106, $g + 1, 4, VanillaBlocks::MOSSY_COBBLESTONE());
            yield from Primitives::tree($x, $g + 2, 106, 5);
        }
        foreach ([[-4, 89], [4, 89], [-4, 94], [4, 94]] as [$x, $z]) {
            yield from self::lamp($x, $g + 2, $z, VanillaBlocks::SPRUCE_FENCE());
        }
        foreach ([-1, 1] as $side) {
            for ($z = 52; $z <= 64; $z += 4) {
                $x = 8 * $side;
                yield [$x, $g + 1, $z, VanillaBlocks::FERN()];
                yield [$x + $side, $g + 1, $z + 1, VanillaBlocks::BLUE_ORCHID()];
            }
        }
    }

    private static function lamp(int $x, int $g, int $z, \pocketmine\block\Block $post): \Generator {
        yield from Primitives::box($x, $g + 1, $z, $x, $g + 2, $z, $post);
        yield [$x, $g + 3, $z, VanillaBlocks::LANTERN()];
    }
}
