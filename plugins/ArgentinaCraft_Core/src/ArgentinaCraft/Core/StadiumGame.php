<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core;

use ArgentinaCraft\Core\Build\Bombonera;
use ArgentinaCraft\Core\Storage\Database;
use pocketmine\entity\Location;
use pocketmine\entity\projectile\Snowball;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;
use pocketmine\scheduler\ClosureTask;
use pocketmine\world\Position;

final class StadiumGame {

    private array $shots = [];

    public function __construct(private Plugin $plugin, private Database $db) {}

    public function giveBall(Player $player, string $game): void {
        foreach ($player->getInventory()->getContents() as $item) {
            if ($item->getNamedTag()->getString(Bombonera::FOOTBALL_TAG, "") === $game) {
                $player->sendTip("Ya tenés la pelota. Seleccionala y usala para patear o tirar.");
                return;
            }
        }
        // Use a throwable item for Bedrock controls. The interaction handlers replace the vanilla throw.
        $ball = VanillaItems::SNOWBALL()->setCustomName($game === "football" ? "Pelota de fútbol" : "Pelota de básquet");
        $ball->getNamedTag()->setString(Bombonera::FOOTBALL_TAG, $game);
        if (!$player->getInventory()->canAddItem($ball)) {
            $player->sendMessage("Hacé un lugar en tu inventario para recibir la pelota.");
            return;
        }
        $player->getInventory()->addItem($ball);
        $player->sendMessage($game === "football" ? "Entrá a la cancha, seleccioná la pelota y usala para patear al arco."
            : "Entrá a la cancha, apuntá al aro y usá la pelota para tirar.");
    }

    public function shoot(Player $player, string $game, Vector3 $direction): void {
        $position = $player->getPosition();
        $world = $position->getWorld();
        if ($world->getFolderName() !== Bombonera::WORLD || isset($this->shots[$player->getId()])) {
            return;
        }
        $x = $position->x-Bombonera::X;
        $z = $position->z-Bombonera::Z;
        $ground = $world->getSpawnLocation()->getFloorY()-1;
        if (abs($position->y-($ground+1)) > 1.0) {
            return;
        }
        $allowed = match ($game) {
            "football" => $x >= 0 && $x < Bombonera::WIDTH && $z >= 0 && $z < Bombonera::LENGTH,
            "basketball" => $x >= 102 && $x < 117 && $z >= 56 && $z < 84,
            default => false,
        };
        if (!$allowed) {
            $player->sendTip("Entrá a la cancha correspondiente para usar la pelota.");
            return;
        }
        $target = $game === "football" ? ($direction->z < 0 ? 0 : 1) : null;
        if ($target !== null) {
            $goalZ = Bombonera::Z + Bombonera::GOALS[$target];
            for ($cz = min($position->getFloorZ() >> 4, $goalZ >> 4); $cz <= max($position->getFloorZ() >> 4, $goalZ >> 4); $cz++) {
                $world->loadChunk((Bombonera::X + 34) >> 4, $cz);
            }
        }
        $location = Location::fromObject($player->getEyePos(), $world, $player->getLocation()->yaw, $player->getLocation()->pitch);
        $ball = new Snowball($location, $player);
        $ball->setCanSaveWithChunk(false);
        $ball->setMotion($direction->multiply($game === "football" ? 2.1 : 1.45));
        $this->shots[$player->getId()] = ["ball" => $ball, "game" => $game, "target" => $target];
        $ball->spawnToAll();
        $this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function () use ($player, $ball): void {
            if (($this->shots[$player->getId()]["ball"] ?? null) === $ball) {
                $this->clear($player);
            }
        }), 40);
    }

    public function hit(Snowball $ball, Position $block): bool {
        $player = $ball->getOwningEntity();
        if (!$player instanceof Player) {
            return false;
        }
        $id = $player->getId();
        $shot = $this->shots[$id] ?? null;
        if (($shot["ball"] ?? null) !== $ball) {
            return false;
        }
        unset($this->shots[$id]);
        $world = $block->getWorld();
        $height = $block->getFloorY() - $world->getSpawnLocation()->getFloorY()+1;
        $x = $block->getFloorX();
        $z = $block->getFloorZ();
        if ($shot["game"] === "basketball") {
            if ($height === 3 && in_array([$x-Bombonera::X,$z-Bombonera::Z], Bombonera::HOOPS, true)) {
                $player->sendTitle("¡Canasta!", "Buen tiro", 4, 24, 8);
            }
            return true;
        }
        $goal = Bombonera::goal($x, $height, $z);
        if ($goal !== null && $goal === $shot["target"]) {
            [$home, $away] = $this->score();
            if ($goal === 0) {
                $home++;
            } else {
                $away++;
            }
            $this->db->setMeta("bombonera:score", ($home%100) . ":" . ($away%100));
            Bombonera::renderScore($world, $home, $away);
            $team = $goal === 0 ? "Boca" : "Visitante";
            $player->sendTitle("¡Gol de $team!", "Boca " . ($home%100) . " – " . ($away%100) . " Visita", 5, 30, 10);
        }
        return true;
    }

    public function score(): array {
        return array_map(intval(...), explode(":", $this->db->getMeta("bombonera:score") ?? "0:0", 2));
    }

    public function clear(Player $player): void {
        $ball = $this->shots[$player->getId()]["ball"] ?? null;
        unset($this->shots[$player->getId()]);
        if ($ball !== null && !$ball->isClosed()) {
            $ball->close();
        }
    }
}
