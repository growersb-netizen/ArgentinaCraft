<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Facing;
use pocketmine\world\World;

final class Bombonera {

    public const WORLD = "buenos_aires";
    // One block per metre. Width and length count the boundary lines.
    public const WIDTH = 68;
    public const LENGTH = 105;
    public const X = 80;
    public const Z = -245;
    public const BOUNDS = [45, -282, 201, -101];
    public const ENTRY = [114, -110];
    public const BALL_BOARD = [116, -135];
    public const BASKET_BOARD = [192, -164];
    public const FOOTBALL_TAG = "argentinacraft.stadium_ball";
    public const GOALS = [-4, self::LENGTH + 3];
    public const HOOPS = [[110, 57], [110, 81]];
    public const SIGNS = [
        [114, -112, "LA BOMBONERA", "Brandsen 805"],
        [112, -128, "Salida", "Por Brandsen"],
        [116, -135, "Pelota de fútbol", "Tocá para jugar"],
        [101, -129, "Vestuarios", "Local y visitante"],
        [82, -117, "Popular Sur", "Subí por el pasillo"],
        [77, -211, "Platea lateral", "Subí por el pasillo"],
        [150, -206, "Palcos", "Entrada este"],
        [178, -139, "Básquet", "Cancha auxiliar"],
        [187, -208, "Fútbol 5", "Cancha auxiliar"],
        [192, -164, "Pelota de básquet", "Tocá para tirar"],
        [82, -119, "Boca Juniors", "Vestuarios local"],
        [129, -119, "Visitante", "Vestuarios visita"],
        [76, -226, "ArgenCraft", "Publicidad"],
        [76, -194, "Pasión de barrio", "Publicidad"],
        [76, -162, "La Boca Deportes", "Publicidad"],
        [150, -186, "ArgenCraft", "Publicidad"],
        [109, -142, "Marcador", "Boca / Visitante"],
    ];

    public static function ops(int $g): \Generator {
        yield from self::atOrigin(self::stadium($g));
    }

    private static function atOrigin(\Generator $blocks): \Generator {
        foreach ($blocks as [$x, $y, $z, $block]) {
            yield [self::X + $x, $y, self::Z + $z, $block];
        }
    }

    private static function stadium(int $g): \Generator {
        $blue = Primitives::concrete("BLUE");
        $gold = Primitives::concrete("YELLOW");
        $white = Primitives::concrete("WHITE");
        $gray = VanillaBlocks::SMOOTH_STONE();
        $glass = VanillaBlocks::GLASS();
        $air = VanillaBlocks::AIR();

        // Exterior plaza and streets around the stadium.
        yield from Primitives::box(-34, $g, -36, 119, $g, 142, $gray);
        foreach ([-33, 86] as $x) {
            yield from Primitives::box($x, $g, -32, $x+3, $g, 142, VanillaBlocks::STONE_BRICKS());
        }
        foreach (range(-30, 114, 12) as $x) {
            yield [$x, $g, 137, VanillaBlocks::SEA_LANTERN()];
        }
        yield from Primitives::box(26, $g+1, 131, 26, $g+9, 131, $blue);
        yield from Primitives::box(42, $g+1, 131, 42, $g+9, 131, $blue);
        yield from Primitives::box(26, $g+8, 131, 42, $g+9, 131, $gold);
        $facade = ["111011101110010", "101010101000101", "110010101000111",
            "101010101000101", "111011101110101"];
        foreach ($facade as $row => $line) {
            for ($column = 0; $column < strlen($line); $column++) {
                yield [27+$column, $g+9-$row, 133, $line[$column] === "1" ? $gold : $blue];
            }
        }
        // Low railings and a clear central entrance down the south end.
        foreach ([[-32, 17], [25, 29], [39, 84]] as [$a, $b]) {
            yield from Primitives::box($a, $g+1, 127, $b, $g+2, 127, $blue);
            yield from Primitives::box($a, $g+3, 127, $b, $g+3, 127, $gold);
        }
        yield from self::field($g, $white);
        yield from self::stands($g, $blue, $gold, $gray);

        // The thin east side is the distinctive straight stand of boxes.
        yield from Primitives::box(73, $g+1, -6, 83, $g+1, 111, $gray);
        for ($level = 0; $level < 5; $level++) {
            $y = $g + 3 + $level * 5;
            yield from Primitives::shell(74, $y, -5, 83, $y+4, 110, $blue, $glass);
            yield from Primitives::box(74, $y+3, -4, 74, $y+3, 109, $gold);
            foreach (range(3, 105, 12) as $z) {
                yield from Primitives::box(77, $y+1, $z, 82, $y+2, $z, $gray);
                yield from Primitives::box(79, $y+1, $z, 80, $y+2, $z, $air);
                yield [79, $y+3, $z+4, VanillaBlocks::SEA_LANTERN()];
            }
            yield from Primitives::box(79, $y+1, 110, 81, $y+3, 110, $air);
        }
        for ($step = 0; $step <= 24; $step++) {
            $z = 135 - $step;
            yield from Primitives::box(89, $g+$step+1, $z, 91, $g+$step+1, $z,
                VanillaBlocks::STONE_BRICK_STAIRS()->setFacing(Facing::NORTH));
            if ($step % 5 === 2) {
                yield from Primitives::box(84, $g+$step+1, 109, 88, $g+$step+1, $z, $gray);
                yield [87, $g+$step+1, $z, VanillaBlocks::SEA_LANTERN()];
            }
        }
        for ($level = 0; $level < 5; $level++) {
            $floor = $g + 3 + 5 * $level;
            yield from Primitives::box(83, $floor+1, 108, 83, $floor+3, 109, $air);
        }
        // Dressing rooms tunnel through the accessible ground-floor entrance.
        yield from self::lockerRoom($g, -5, 15, $blue, $gold);
        yield from self::lockerRoom($g, 43, 65, $gray, $white);
        yield from self::basketball($g, $blue, $gold, $white);
        yield from Primitives::box(96, $g, -10, 115, $g, 29, Primitives::concrete("GREEN"));
        yield from self::outline(96, -10, 115, 29, $g, $white);
        yield from Primitives::box(96, $g, 9, 115, $g, 9, $white);
        yield from Primitives::disc(105, 9, $g, 3, $white, 2);
        foreach ([-10, 29] as $z) {
            yield from Primitives::box(103, $g+3, $z, 108, $g+3, $z, $white);
            foreach ([103, 108] as $x) {
                yield from Primitives::box($x, $g+1, $z, $x, $g+2, $z, $white);
            }
        }

        foreach ([-31, 84] as $x) {
            foreach ([-31, 124] as $z) {
                yield from Primitives::box($x, $g+1, $z, $x, $g+31, $z, VanillaBlocks::IRON_BARS());
                yield from Primitives::box($x-1, $g+31, $z-1, $x+1, $g+32, $z+1, VanillaBlocks::SEA_LANTERN());
            }
        }
        foreach ([-10, 114] as $z) {
            yield from Primitives::box(20, $g+15, $z, 48, $g+23, $z, Primitives::concrete("BLACK"));
            yield from Primitives::box(20, $g+15, $z, 48, $g+15, $z, $gold);
        }
    }

    private static function field(int $g, Block $white): \Generator {
        for ($z = 0; $z < self::LENGTH; $z++) {
            $grass = Primitives::concrete(intdiv($z, 7) % 2 === 0 ? "GREEN" : "LIME");
            yield from Primitives::box(0, $g, $z, self::WIDTH-1, $g, $z, $grass);
        }
        yield from self::outline(0, 0, self::WIDTH-1, self::LENGTH-1, $g, $white);
        yield from Primitives::box(0, $g, 52, self::WIDTH-1, $g, 52, $white);
        yield from Primitives::disc(34, 52, $g, 9, $white, 8);
        yield [34, $g, 52, $white];
        foreach ([[0, 1], [self::LENGTH-1, -1]] as [$end, $in]) {
            foreach ([[13, 54, 16], [24, 43, 5]] as [$left, $right, $depth]) {
                yield from self::outline($left, min($end,$end+$in*$depth), $right, max($end,$end+$in*$depth), $g, $white);
            }
            yield [34, $g, $end+$in*11, $white];
            $back = $end - 4*$in;
            foreach ([30, 38] as $x) {
                yield from Primitives::box($x, $g+1, $end, $x, $g+3, $end, $white);
                yield from Primitives::box($x, $g+1, $end-$in, $x, $g+3, $back, VanillaBlocks::IRON_BARS());
            }
            yield from Primitives::box(30, $g+3, $end, 38, $g+3, $end, $white);
            yield from Primitives::box(31, $g+1, $back, 37, $g+3, $back, Primitives::wool("WHITE"));
        }
        foreach (range(4, 100, 8) as $z) {
            foreach ([-2, 69] as $x) {
                yield [$x, $g, $z, VanillaBlocks::SEA_LANTERN()];
            }
        }
        foreach ([[-6, 2], [73, 9]] as [$x, $shift]) {
            foreach (range(1, 103, 8) as $z) {
                yield [$x, $g+1, $z, VanillaBlocks::SEA_LANTERN()];
                $banners = ["YELLOW", "BLUE", "LIGHT_BLUE", "WHITE"];
                yield from Primitives::box($x, $g+1, $z+1, $x, $g+1, $z+5, Primitives::concrete($banners[(intdiv($z+$shift, 8)) % 4]));
            }
        }
    }

    private static function stands(int $g, Block $blue, Block $gold, Block $gray): \Generator {
        for ($row = 0; $row < 24; $row++) {
            $dist = $row + 8;
            $y = $g + $row + 1;
            $surface = $row % 8 === 7 ? $gray : (intdiv($row, 4) % 2 === 0 ? $blue : $gold);
            $corner = max(0, 9-intdiv($row,2));
            $x = -$dist;
            for ($z = -$dist+$corner; $z <= 104+$dist-$corner; $z++) {
                if ($row % 8 === 7 || ($z + 160) % 16 <= 2) {
                    yield [$x, $y, $z, VanillaBlocks::STONE_BRICK_STAIRS()->setFacing(Facing::WEST)];
                } else {
                    yield [$x, $y, $z, $surface];
                }
            }
            foreach ([[-$dist, Facing::NORTH], [104+$dist, Facing::SOUTH]] as [$z, $facing]) {
                for ($x = -$dist; $x <= 73; $x++) {
                    // Seven-block south tunnel, with seating over it after the first six rows.
                    // Shift the entry to the side of the goal to keep both usable.
                    if ($facing === Facing::SOUTH && $row < 6 && $x >= 18 && $x <= 24) {
                        continue;
                    }
                    yield [$x, $y, $z, ($x+64) % 16 <= 2
                        ? VanillaBlocks::STONE_BRICK_STAIRS()->setFacing($facing) : $surface];
                }
            }
            foreach (range(-18, 116, 16) as $z) {
                if ($row % 8 === 6) {
                    yield [-$dist, $y, $z, VanillaBlocks::SEA_LANTERN()];
                }
            }
        }
        foreach (range(-21, 128, 12) as $z) {
            yield from Primitives::box(-32, $g+1, $z, -32, $g+24, $z, $gray);
            yield from Primitives::box(-32, $g+17, $z, -32, $g+21, $z+9, $blue);
            yield from Primitives::box(-32, $g+22, $z, -32, $g+23, $z+9, $gold);
            yield [-31, $g+16, $z+4, VanillaBlocks::SEA_LANTERN()];
        }
        foreach ([-32, 136] as $z) {
            yield from Primitives::box(-32, $g+24, $z, 72, $g+26, $z, $blue);
            yield from Primitives::box(-32, $g+27, $z, 72, $g+27, $z, $gold);
            foreach (range(-24, 72, 12) as $x) {
                yield from Primitives::box($x, $g+1, $z, $x, $g+23, $z, $gray);
            }
        }
        // Lit concourse runs beneath the south seating and connects to the pitch.
        yield from Primitives::box(18, $g, 110, 24, $g, 142, VanillaBlocks::STONE_BRICKS());
        foreach (range(112, 136, 6) as $z) {
            yield [19, $g, $z, VanillaBlocks::SEA_LANTERN()];
        }
    }

    private static function lockerRoom(int $g, int $left, int $right, Block $wall, Block $accent): \Generator {
        yield from Primitives::shell($left, $g, 116, $right, $g+4, 125, $wall);
        yield from Primitives::box($left+4, $g+1, 125, $left+6, $g+3, 125, VanillaBlocks::AIR());
        yield from Primitives::box($left+2, $g+1, 118, $right-2, $g+1, 118, VanillaBlocks::SPRUCE_STAIRS());
        foreach (range($left+2, $right-2, 2) as $x) {
            yield [$x, $g+1, 117, VanillaBlocks::BARREL()];
            yield [$x, $g+2, 117, $accent];
        }
        foreach ([$left+3, $right-3] as $x) {
            yield [$x, $g+4, 122, VanillaBlocks::SEA_LANTERN()];
        }
    }

    private static function basketball(int $g, Block $blue, Block $gold, Block $white): \Generator {
        yield from Primitives::box(102, $g, 56, 116, $g, 83, VanillaBlocks::SMOOTH_SANDSTONE());
        yield from self::outline(102, 56, 116, 83, $g, $white);
        yield from Primitives::box(102, $g, 69, 116, $g, 69, $white);
        yield from Primitives::disc(109, 69, $g, 2, $blue);
        foreach (self::HOOPS as [$x, $z]) {
            $back = $z + ($z < 69 ? -2 : 2);
            yield from Primitives::box($x, $g+1, $back, $x, $g+5, $back, $blue);
            yield from Primitives::box($x-2, $g+4, $back, $x+2, $g+5, $back, $white);
            yield from Primitives::box($x-1, $g+4, $z, $x+1, $g+4, $z, $gold);
            yield [$x, $g+3, $z, VanillaBlocks::IRON_BARS()];
        }
        for ($i = 0; $i < 4; $i++) {
            yield from Primitives::box(100-$i, $g+1+$i, 57, 100-$i, $g+1+$i, 82, $i%2 === 0 ? $blue : $gold);
        }
    }

    private static function outline(int $x, int $z, int $right, int $back, int $g, Block $block): \Generator {
        yield from Primitives::box($x, $g, $z, $right, $g, $z, $block);
        yield from Primitives::box($x, $g, $back, $right, $g, $back, $block);
        yield from Primitives::box($x, $g, $z, $x, $g, $back, $block);
        yield from Primitives::box($right, $g, $z, $right, $g, $back, $block);
    }

    public static function goal(int $x, int $height, int $z): ?int {
        $end = array_search($z - self::Z, self::GOALS, true);
        return $end !== false && $x >= self::X+31 && $x <= self::X+37 && $height >= 1 && $height <= 3 ? $end : null;
    }

    public static function renderScore(World $world, int $home, int $away): void {
        $patterns = [
            [7,5,5,5,7], [2,6,2,2,7], [7,1,7,4,7], [7,1,7,1,7], [5,5,7,1,1],
            [7,4,7,1,7], [7,4,7,5,7], [7,1,2,2,2], [7,5,7,5,7], [7,5,7,1,7],
        ];
        $g = $world->getSpawnLocation()->getFloorY() - 1;
        $gold = VanillaBlocks::SEA_LANTERN();
        $black = Primitives::concrete("BLACK");
        foreach ([[-10, 1], [114, -1]] as [$plane,$order]) {
            $z = self::Z + $plane + $order;
            foreach ([intdiv($home%100,10), $home%10, intdiv($away%100,10), $away%10] as $digit => $value) {
                $left = [23, 27, 39, 43][$digit];
                foreach ($patterns[$value] as $row => $mask) {
                    for ($col = 0; $col < 3; $col++) {
                        $x = self::X + ($order === 1 ? $left+$col : self::WIDTH-$left-$col);
                        $world->loadChunk($x >> 4, $z >> 4);
                        $world->setBlockAt($x, $g+21-$row, $z, ($mask & (4 >> $col)) ? $gold : $black);
                    }
                }
            }
        }
    }
}
