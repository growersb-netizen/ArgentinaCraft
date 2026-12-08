<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\VanillaBlocks;

final class PenaltyPitch {

    public const WORLD = "buenos_aires";
    public const BOARD = [90, 56];
    public const SHOT = [85, 55];
    public const GOAL_Z = 64;
    public const ATTEMPTS = 5;
    public const BALL_TAG = "argentinacraft.penalty";

    public static function points(int $x, int $height, int $z): int {
        if ($z !== self::GOAL_Z || $x < 81 || $x > 89 || $height < 1 || $height > 3) {
            return 0;
        }
        return match (true) {
            $height === 3 && ($x <= 82 || $x >= 88) => 3,
            $x <= 83 || $x >= 87 => 2,
            default => 1,
        };
    }

    public static function ops(int $ground): \Generator {
        $white = VanillaBlocks::SMOOTH_QUARTZ();
        foreach ([80, 90] as $x) {
            yield from Primitives::box($x, $ground + 1, self::GOAL_Z, $x, $ground + 4, self::GOAL_Z, $white);
        }
        yield from Primitives::box(80, $ground + 4, self::GOAL_Z, 90, $ground + 4, self::GOAL_Z, $white);
        for ($x = 81; $x <= 89; $x++) {
            for ($height = 1; $height <= 3; $height++) {
                $color = match (self::points($x, $height, self::GOAL_Z)) {
                    3 => "YELLOW", 2 => "LIGHT_BLUE", default => "BLUE",
                };
                yield [$x, $ground + $height, self::GOAL_Z, Primitives::concrete($color)];
            }
        }
        yield [self::SHOT[0], $ground, self::SHOT[1], VanillaBlocks::SEA_LANTERN()];
    }
}
