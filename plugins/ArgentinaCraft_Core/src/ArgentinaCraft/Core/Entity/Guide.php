<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Entity;

use pocketmine\entity\Human;
use pocketmine\entity\Location;
use pocketmine\entity\NeverSavedWithChunkEntity;
use pocketmine\entity\Skin;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\math\Vector3;
use pocketmine\player\Player;

final class Guide extends Human implements NeverSavedWithChunkEntity {

    public function __construct(
        Location $location,
        string $id,
        string $name,
        string $uniform,
        private \Closure $dialogue,
    ) {
        parent::__construct($location, new Skin("argentinacraft:" . $id, self::skinData($uniform)));
        $this->setNameTag($name);
        $this->setNameTagAlwaysVisible();
        $this->setHasGravity(false);
        $this->setCanSaveWithChunk(false);
    }

    public function attack(EntityDamageEvent $source): void {
        $source->cancel();
    }

    public function canBeCollidedWith(): bool {
        return false;
    }

    public function onInteract(Player $player, Vector3 $clickPos): bool {
        ($this->dialogue)($player);
        return true;
    }

    /** Textura RGBA original de 64 × 64 con chaqueta del color de cada provincia. */
    private static function skinData(string $uniform): string {
        $skin = str_repeat("\0", 64 * 64 * 4);
        $paint = static function (int $x, int $y, int $w, int $h, string $color) use (&$skin): void {
            $row = str_repeat(hex2bin($color) . "\xff", $w);
            for ($line = $y; $line < $y + $h; $line++) {
                $skin = substr_replace($skin, $row, ($line * 64 + $x) * 4, $w * 4);
            }
        };
        $paint(0, 0, 32, 16, "422c29");
        $paint(8, 9, 8, 7, "d8a47d");
        $paint(10, 11, 1, 1, "263548");
        $paint(13, 11, 1, 1, "263548");
        $paint(11, 14, 2, 1, "914e47");
        $paint(16, 16, 24, 16, $uniform);
        $paint(20, 21, 8, 2, "fff4c7");
        $paint(40, 16, 16, 16, $uniform);
        $paint(40, 29, 16, 3, "d8a47d");
        $paint(32, 48, 16, 16, $uniform);
        $paint(32, 61, 16, 3, "d8a47d");
        $paint(0, 16, 16, 16, "263548");
        $paint(16, 48, 16, 16, "263548");
        return $skin;
    }
}
