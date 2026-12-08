<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Entity;

use pocketmine\entity\Entity;
use pocketmine\entity\Human;
use pocketmine\entity\Location;
use pocketmine\entity\NeverSavedWithChunkEntity;
use pocketmine\entity\Skin;
use pocketmine\event\entity\EntityDamageEvent;

final class Kart extends Human implements NeverSavedWithChunkEntity {

    public function __construct(Location $location, int $number) {
        $driver = $number !== 0;
        $color = ["d72447", "339ef0", "ffd448", "55bd84"][$number];
        parent::__construct($location, new Skin("argentinacraft:kart:" . $number,
            self::paint($color), "", "geometry.argentinacraft.kart", self::geometry($driver)));
        $this->setHasGravity(false);
    }

    private static function paint(string $color): string {
        $texture = "";
        foreach (["363943", $color, "1c212b", "e0a785", "f5f3e8", "121419", "f0be4b", "8a202d"] as $swatch) {
            $texture .= str_repeat(hex2bin($swatch) . "\xff", 128 * 16);
        }
        return $texture;
    }

    private static function geometry(bool $driver): string {
        $body = [
            ["origin" => [-13, 3, -17], "size" => [26, 4, 34], "uv" => [0, 16]],
            ["origin" => [-11, 7, -17], "size" => [22, 3, 8], "uv" => [0, 16]],
            ["origin" => [-9, 7, 5], "size" => [18, 4, 11], "uv" => [0, 0]],
            ["origin" => [-6, 7, -3], "size" => [12, 4, 7], "uv" => [0, 32]],
            ["origin" => [-4, 10, -8], "size" => [8, 2, 2], "uv" => [0, 80]],
        ];
        foreach ([-14, 10] as $x) {
            foreach ([-13, 7] as $z) {
                $body[] = ["origin" => [$x, 0, $z], "size" => [4, 8, 8], "uv" => [0, 80]];
            }
        }
        if ($driver) {
            $body[] = ["origin" => [-4, 10, 0], "size" => [8, 7, 5], "uv" => [0, 16]];
            $body[] = ["origin" => [-4, 17, -1], "size" => [8, 7, 8], "uv" => [0, 16]];
            $body[] = ["origin" => [-3, 18, -2], "size" => [6, 3, 1], "uv" => [0, 64]];
        }
        return json_encode([
            "format_version" => "1.12.0",
            "minecraft:geometry" => [[
                "description" => [
                    "identifier" => "geometry.argentinacraft.kart",
                    "texture_width" => 128, "texture_height" => 128,
                    "visible_bounds_width" => 3, "visible_bounds_height" => 3,
                    "visible_bounds_offset" => [0, 0.8, 0],
                ],
                "bones" => [["name" => "body", "pivot" => [0, 0, 0], "cubes" => $body]],
            ]],
        ], JSON_THROW_ON_ERROR);
    }

    public function attack(EntityDamageEvent $source): void { $source->cancel(); }
    public function canCollideWith(Entity $entity): bool { return false; }
    public function positionOnRoute(Location $at): void {
        $this->setPositionAndRotation($at, $at->yaw, $at->pitch);
        $this->updateMovement();
    }
}
