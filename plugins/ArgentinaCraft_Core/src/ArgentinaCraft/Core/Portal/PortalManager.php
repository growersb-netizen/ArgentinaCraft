<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Portal;

use pocketmine\player\Player;
use pocketmine\world\Position;

/**
 * Portales leídos de content/worlds/layout.json (misma fuente que usa el constructor del mundo).
 * Cada portal es un pad de 5x5 centrado en (x, z). Si el mundo destino no está construido
 * (no figura en layout.json) el jugador recibe un aviso en vez de ser teletransportado a un mundo vacío.
 */
final class PortalManager {

    private const PAD_RADIUS = 2;
    private const COOLDOWN_SECONDS = 3.0;

    /** @var list<array{world:string,id:string,name:string,x:int,z:int,dest:string}> */
    private array $portals = [];

    /** @var array<string,bool> mundos construidos (presentes en el layout) */
    private array $built = [];

    /** @var array<string,float> */
    private array $lastUse = [];

    /** @param array<string,mixed> $layout */
    public function __construct(array $layout) {
        foreach ($layout as $world => $cfg) {
            if (!is_array($cfg) || !isset($cfg["spawn"])) {
                continue;
            }
            $this->built[(string) $world] = true;
        }
        foreach (($layout["hub"]["portals"] ?? []) as $p) {
            $this->portals[] = [
                "world" => "hub",
                "id"    => (string) $p["id"],
                "name"  => (string) $p["name"],
                "x"     => (int) $p["x"],
                "z"     => (int) $p["z"],
                "dest"  => (string) $p["dest_world"],
                "dname" => (string) $p["name"],
            ];
        }
        foreach ($layout as $world => $cfg) {
            if (is_array($cfg) && isset($cfg["return_portal"])) {
                $r = $cfg["return_portal"];
                $this->portals[] = [
                    "world" => (string) $world,
                    "id"    => "volver_al_hub",
                    "name"  => "el HUB",
                    "x"     => (int) $r["x"],
                    "z"     => (int) $r["z"],
                    "dest"  => "hub",
                    "dname" => "el HUB",
                ];
            }
        }
    }

    /** Portal extra que no sale de layout.json (p. ej. la puerta del castillo en el HUB). */
    public function add(string $world, string $id, string $name, int $x, int $z, string $dest): void {
        $this->portals[] = ["world" => $world, "id" => $id, "name" => $name, "x" => $x, "z" => $z, "dest" => $dest, "dname" => $name];
    }

    public function count(): int {
        return count($this->portals);
    }

    /** @return array{world:string,id:string,name:string,x:int,z:int,dest:string}|null */
    public function portalAt(string $worldName, float $px, float $py, float $pz, int $groundY): ?array {
        $dy = $py - $groundY;
        if ($dy < -1 || $dy > 4) {
            return null;
        }
        foreach ($this->portals as $p) {
            if ($p["world"] === $worldName
                && abs((int) floor($px) - $p["x"]) <= self::PAD_RADIUS
                && abs((int) floor($pz) - $p["z"]) <= self::PAD_RADIUS) {
                return $p;
            }
        }
        return null;
    }

    public function isBuilt(string $world): bool {
        return isset($this->built[$world]);
    }

    /** Evita rebotes (llegar al pad y volver a disparar). */
    public function ready(Player $player, float $now): bool {
        $k = $player->getUniqueId()->toString();
        if (isset($this->lastUse[$k]) && $now - $this->lastUse[$k] < self::COOLDOWN_SECONDS) {
            return false;
        }
        return true;
    }

    public function mark(Player $player, float $now): void {
        $this->lastUse[$player->getUniqueId()->toString()] = $now;
    }

    public function forget(Player $player): void {
        unset($this->lastUse[$player->getUniqueId()->toString()]);
    }
}
