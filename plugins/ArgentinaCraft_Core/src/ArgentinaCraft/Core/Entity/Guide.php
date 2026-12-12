<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Entity;

use pocketmine\entity\Human;
use pocketmine\entity\Location;
use pocketmine\entity\NeverSavedWithChunkEntity;
use pocketmine\entity\Skin;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataCollection;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataProperties;
use pocketmine\math\Vector3;
use pocketmine\player\Player;

final class Guide extends Human implements NeverSavedWithChunkEntity {

    /** @var array<int, float> */
    private array $lastTalk = [];
    /** @var (\Closure(Player, string): void)|null avisa a los desafíos del día que alguien charló con este personaje */
    public static ?\Closure $onTalk = null;
    private string $guideId;

    public function __construct(
        Location $location,
        string $id,
        string $name,
        string $uniform,
        private \Closure $dialogue,
    ) {
        $this->guideId = $id;
        parent::__construct($location, new Skin("argentinacraft:" . $id, self::skinData($uniform)));
        $this->setNameTag($name);
        $this->setNameTagAlwaysVisible();
        $this->setHasGravity(false);
        $this->setCanSaveWithChunk(false);
    }

    public function attack(EntityDamageEvent $source): void {
        $source->cancel();
        if ($source instanceof EntityDamageByEntityEvent && $source->getDamager() instanceof Player) {
            $this->talk($source->getDamager());
        }
    }

    public function onInteract(Player $player, Vector3 $clickPos): bool {
        return $this->talk($player);
    }

    protected function syncNetworkData(EntityMetadataCollection $properties): void {
        parent::syncNetworkData($properties);
        $properties->setString(EntityMetadataProperties::INTERACTIVE_TAG, "Hablar");
    }

    public function talk(Player $player): bool {
        if ($this->isClosed() || $player->getWorld() !== $this->getWorld()
            || $player->getPosition()->distanceSquared($this->getPosition()) > 36) {
            return false;
        }
        $now = microtime(true);
        $id = $player->getId();
        if ($now - ($this->lastTalk[$id] ?? 0) < 1.0) {
            return true;
        }
        $this->lastTalk[$id] = $now;
        ($this->dialogue)($player);
        if (self::$onTalk !== null) {
            (self::$onTalk)($player, $this->guideId);
        }
        return true;
    }

    public function forget(Player $player): void {
        unset($this->lastTalk[$player->getId()]);
    }

    /** Textura RGBA original de 64 × 64 con chaqueta del color de cada provincia. */
    public static function skinData(string $uniform): string {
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
