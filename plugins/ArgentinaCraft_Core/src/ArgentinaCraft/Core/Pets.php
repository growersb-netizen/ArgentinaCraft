<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core;

use ArgentinaCraft\Core\Entity\Pet;
use ArgentinaCraft\Core\Storage\Database;
use ArgentinaCraft\Core\Storage\PlayerId;
use pocketmine\entity\Location;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat as TF;

/**
 * Las mascotas de la tienda: cada jugador saca a pasear una (la última que compró o eligió) y lo sigue a todos lados.
 * Se revisa cada segundo: si la mascota quedó en otro mundo o desapareció, vuelve a aparecer al lado del dueño.
 */
final class Pets {

    /** @var array<string, Pet> */
    private array $out = [];

    public function __construct(private Database $db) {
    }

    /** Qué mascota tiene afuera el jugador (id del artículo de la tienda) o null. */
    public function active(Player $player): ?string {
        $v = $this->db->getMeta("mascota:" . PlayerId::of($player));
        return $v === null || $v === "" ? null : $v;
    }

    public function choose(Player $player, ?string $itemId): void {
        $this->db->setMeta("mascota:" . PlayerId::of($player), $itemId ?? "");
        $this->remove($player);
    }

    /**
     * @param array<string, array<string, mixed>> $shop
     */
    public function tick(array $shop, array $players): void {
        foreach ($players as $player) {
            if (!$player instanceof Player || !$player->isOnline() || !$player->spawned) {
                continue;
            }
            $id = PlayerId::of($player);
            $itemId = $this->active($player);
            $it = $itemId === null ? null : ($shop[$itemId] ?? null);
            $species = (string) ($it["pet"] ?? "");
            if ($it === null || !isset(Pet::SPECIES[$species]) || !$this->db->owns($id, (string) $itemId)) {
                $this->remove($player);
                continue;
            }
            $pet = $this->out[$id] ?? null;
            if ($pet !== null && !$pet->isClosed() && $pet->getSpecies() === $species
                && $pet->getWorld() === $player->getWorld()) {
                continue;
            }
            $this->remove($player);
            $pos = $player->getPosition();
            $flies = Pet::SPECIES[$species][1];
            $name = TF::AQUA . (string) ($it["pet_name"] ?? "Mascota") . TF::GRAY . "\nde " . $player->getName();
            $pet = Pet::make($species, new Location($pos->x - 1, $pos->y + ($flies ? 1.5 : 0), $pos->z - 1, $pos->getWorld(), 0, 0), $player, $name);
            $pet->spawnToAll();
            $this->out[$id] = $pet;
        }
        foreach ($this->out as $id => $pet) {
            if ($pet->isClosed() || $pet->getOwner()?->isOnline() !== true) {
                if (!$pet->isClosed()) {
                    $pet->flagForDespawn();
                }
                unset($this->out[$id]);
            }
        }
    }

    public function remove(Player $player): void {
        $id = PlayerId::of($player);
        if (isset($this->out[$id]) && !$this->out[$id]->isClosed()) {
            $this->out[$id]->flagForDespawn();
        }
        unset($this->out[$id]);
    }

    public function count(): int {
        return count(array_filter($this->out, static fn(Pet $p): bool => !$p->isClosed()));
    }

    public function shutdown(): void {
        foreach ($this->out as $pet) {
            if (!$pet->isClosed()) {
                $pet->close();
            }
        }
        $this->out = [];
    }
}
