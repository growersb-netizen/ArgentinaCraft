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

final class CityWalker extends Human implements NeverSavedWithChunkEntity {

    private bool $east = true;

    public function __construct(Location $location, string $id, string $uniform, private int $west, private int $eastEnd) {
        parent::__construct($location, new Skin("argentinacraft:city:" . $id, Guide::skinData($uniform)));
        $this->setCanSaveWithChunk(false);
    }

    public function attack(EntityDamageEvent $source): void {
        $source->cancel();
    }

    public function onInteract(Player $player, Vector3 $clickPos): bool {
        $player->sendTip("¡Buenas! Las funciones son por la calle Corrientes.");
        return true;
    }

    public function onUpdate(int $currentTick): bool {
        parent::onUpdate($currentTick);
        if ($this->isClosed()) {
            return false;
        }
        if ($currentTick % 4 !== 0 || $this->getViewers() === [] || !$this->isOnGround()) {
            return true;
        }
        $x = $this->getPosition()->x;
        if ($x >= $this->eastEnd) {
            $this->east = false;
        } elseif ($x <= $this->west) {
            $this->east = true;
        }
        $this->setRotation($this->east ? 270 : 90, 0);
        $this->setMotion(new Vector3($this->east ? 0.17 : -0.17, 0, 0));
        return true;
    }
}
