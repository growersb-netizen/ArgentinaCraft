<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core;

use ArgentinaCraft\Core\Build\AdventureSites;
use ArgentinaCraft\Core\Build\Castle;
use ArgentinaCraft\Core\Entity\AttractionActor;
use ArgentinaCraft\Core\Entity\Kart;
use pocketmine\entity\Location;
use pocketmine\network\mcpe\protocol\PlayerAuthInputPacket;
use pocketmine\network\mcpe\protocol\SetActorLinkPacket;
use pocketmine\network\mcpe\protocol\types\entity\EntityLink;
use pocketmine\player\Player;
use pocketmine\world\World;
use pocketmine\world\sound\GhastSound;

final class AdventureRides {

    /** @var (\Closure(Player, string): void)|null avisa a los desafíos del día que alguien se subió a un juego */
    public ?\Closure $onStart = null;

    /** @var array<int, array> */
    private array $sessions = [];

    public function riding(Player $player): bool {
        return isset($this->sessions[$player->getId()]);
    }

    public function start(Player $player, string $ride): void {
        if (isset($this->sessions[$player->getId()])) {
            return;
        }
        $world = $player->getWorld();
        foreach ($this->sessions as $running) {
            if ($running["world"] === $world && $running["ride"] === $ride) {
                $player->sendTip("Esperá a que termine el turno en este juego.");
                return;
            }
        }
        $route = AdventureSites::route($ride);
        $kind = match ($ride) {
            "carousel" => "horse",
            "wheel" => "gondola",
            default => "cart",
        };
        $start = $this->location($world, $ride, $route, 0);
        if (!$player->teleport($start)) {
            return;
        }
        $actors = [];
        $total = match ($ride) { "kart", "carousel" => 4, "wheel" => 6, default => 1 };
        for ($i = 0; $i < $total; $i++) {
            $initial = $this->location($world, $ride, $route, $this->otherProgress($ride, $i, 0, count($route) - 1));
            $actor = $ride === "kart" ? new Kart($initial, $i) : AttractionActor::create($kind, $initial);
            $actor->setNameTag($ride === "kart" && $i > 0 ? ["", "Lola", "Tomi", "Sofi"][$i] : "");
            $actor->setNameTagAlwaysVisible($ride === "kart" && $i > 0);
            $actor->spawnToAll();
            $actors[] = $actor;
        }
        if ($this->onStart !== null) {
            ($this->onStart)($player, $ride);
        }
        $this->sessions[$player->getId()] = [
            "player" => $player, "world" => $world, "ride" => $ride, "route" => $route, "actors" => $actors,
            "progress" => 0.0, "tick" => 0, "scares" => [],
        ];
        if ($ride === "kart") {
            $this->sessions[$player->getId()]["driving"] = new KartDriving($start->x, $start->z, $start->yaw);
            $player->sendMessage("Karting · Adelante para acelerar, atrás para frenar, izquierda y derecha para doblar. Agachate para salir.");
        } else {
            $player->sendTip("Agachate para bajarte.");
        }
    }

    public function kartInput(Player $player, PlayerAuthInputPacket $packet): void {
        $id = $player->getId();
        if (!isset($this->sessions[$id]["driving"])) {
            return;
        }
        $steer = $packet->getMoveVecX();
        $pedal = $packet->getMoveVecZ();
        if (is_finite($steer) && is_finite($pedal)) {
            $this->sessions[$id]["input"] = [max(-1.0, min(1.0, $steer)), max(-1.0, min(1.0, $pedal)),
                $this->sessions[$id]["tick"]];
        }
    }

    public function tick(): void {
        foreach (array_keys($this->sessions) as $id) {
            $session = &$this->sessions[$id];
            $player = $session["player"];
            $world = $session["world"];
            $ride = $session["ride"];
            if (!$player->isConnected() || $player->getWorld() !== $world || $session["actors"][0]->isClosed()) {
                $this->finish($id, false);
                unset($session);
                continue;
            }
            $tick = ++$session["tick"];
            if ($tick > 4 && $player->isSneaking()) {
                $this->finish($id, true);
                unset($session);
                continue;
            }
            $route = $session["route"];
            $end = count($route) - 1;
            $progress = $session["progress"];
            $at = $this->location($world, $ride, $route, $progress);
            $driving = $session["driving"] ?? null;
            if ($driving !== null) {
                $at->x = $driving->x;
                $at->z = $driving->z;
            }
            if ($player->getPosition()->distanceSquared($at) > 36) {
                $this->finish($id, false);
                unset($session);
                continue;
            }
            if ($driving !== null) {
                [$steer, $pedal, $inputTick] = $session["input"] ?? [0.0, 0.0, -100];
                $driving->step($route, $tick - $inputTick <= 4 ? $steer : 0.0, $tick - $inputTick <= 4 ? $pedal : 0.0);
                $progress = $driving->progress;
                $at = new Location($driving->x, $at->y, $driving->z, $world, $driving->heading, 0);
            } else {
                $speed = match ($ride) {
                    "coaster" => 0.62,
                    "wheel" => 0.23,
                    "carousel" => 0.47,
                    default => 0.40,
                };
                $progress = min($end, $progress + $speed);
                $at = $this->location($world, $ride, $route, $progress);
            }
            $session["progress"] = $progress;
            // Leave the kart unmounted for its driver so Bedrock sends normal movement inputs.
            if (!$player->teleport($at, $at->yaw, $player->getLocation()->pitch)) {
                $this->finish($id, true);
                unset($session);
                continue;
            }
            $rank = 1;
            foreach ($session["actors"] as $i => $actor) {
                if ($actor->isClosed()) {
                    continue;
                }
                $other = $i === 0 ? $progress : $this->otherProgress($ride, $i, $ride === "kart" ? $tick : $progress, $end);
                $vehicleAt = $i === 0 ? $at : $this->location($world, $ride, $route, $other);
                if ($ride === "kart" && $i > 0) {
                    $lane = [-0.0, -1.55, 1.55, 0.75][$i];
                    $vehicleAt->x += cos(deg2rad($vehicleAt->yaw)) * $lane;
                    $vehicleAt->z += sin(deg2rad($vehicleAt->yaw)) * $lane;
                }
                $actor->positionOnRoute($vehicleAt);
                if ($i > 0 && ($other > $progress || ($progress >= $end
                    && $this->otherProgress($ride, $i, $tick - 1, $end) >= $end))) {
                    $rank++;
                }
            }
            if ($driving === null && ($tick === 2 || $tick % 20 === 0)) {
                $this->link($player, $session["actors"][0], EntityLink::TYPE_RIDER);
            }
            if ($ride === "ghost") {
                $this->scare($session, $at);
            } elseif ($ride === "kart" && $tick % 10 === 0) {
                $player->sendTip("Puesto $rank/4 · " . (int) ($progress * 100 / $end) . "%");
            }
            if ($progress >= $end) {
                if ($ride === "kart") {
                    $player->sendMessage("¡Meta! Terminaste en el puesto $rank de 4.");
                }
                $this->finish($id, true);
            }
            unset($session);
        }
    }

    private function scare(array &$session, Location $at): void {
        foreach (AdventureSites::SCARES as $index => [$x,$y,$z,$kind]) {
            $actor = $session["scares"][$index] ?? null;
            $distance = hypot($x - $at->x, $z - $at->z);
            if ($actor === null && $distance < 7) {
                $world = $session["world"];
                $ground = $world->getSpawnLocation()->getFloorY() - 1;
                $actor = AttractionActor::create($kind, new Location($x+0.5,$ground+$y,$z+0.5,$world,0,0));
                $actor->spawnToAll();
                $session["scares"][$index] = $actor;
                $world->addSound($actor->getPosition(), new GhastSound(), [$session["player"]]);
            }
            if ($actor !== null && !$actor->isClosed() && $distance < 7) {
                $pos = $actor->getLocation();
                $dx = $at->x - $pos->x;
                $dz = $at->z - $pos->z;
                $side = hypot($dx, $dz);
                $speed = $side > 1.8 ? 0.14 / $side : 0;
                $actor->positionOnRoute(new Location(
                    max($x-1.4,min($x+2.4,$pos->x+$dx*$speed)), $pos->y,
                    max($z-1.4,min($z+2.4,$pos->z+$dz*$speed)), $pos->getWorld(), rad2deg(atan2(-$dx,$dz)), 0
                ));
            }
        }
    }

    private function link(Player $player, AttractionActor|Kart $vehicle, int $type): void {
        $packet = SetActorLinkPacket::create(new EntityLink($vehicle->getId(), $player->getId(), $type, true, false, 0.0));
        $player->getNetworkSession()->sendDataPacket($packet);
        foreach ($player->getViewers() as $viewer) {
            if (isset($vehicle->getViewers()[$viewer->getId()])) {
                $viewer->getNetworkSession()->sendDataPacket($packet);
            }
        }
    }

    private function otherProgress(string $ride, int $i, float $value, int $end): float {
        return $ride === "kart" ? min($end, $value * [0.0,0.51,0.61,0.70][$i] + $i * 1.6)
            : fmod($value + $i * ($ride === "wheel" ? 8 : 12), $end);
    }

    private function location(World $world, string $ride, array $route, float $progress): Location {
        $index = min(count($route)-2, (int) floor($progress));
        [$x,$y,$z] = $route[$index];
        [$nx,$ny,$nz] = $route[$index + 1];
        $fraction = $progress - $index;
        return new Location(
            $x+0.5+($nx-$x)*$fraction,
            $world->getSpawnLocation()->getFloorY()-1+$y+($ny-$y)*$fraction+($ride === "coaster" ? 1 : 0),
            $z+0.5+($nz-$z)*$fraction, $world, rad2deg(atan2($x-$nx,$nz-$z)), 0
        );
    }

    public function finish(int $id, bool $return): void {
        $session = $this->sessions[$id] ?? null;
        if ($session === null) {
            return;
        }
        unset($this->sessions[$id]);
        $player = $session["player"];
        if ($player->isConnected() && $session["ride"] !== "kart") {
            $this->link($player, $session["actors"][0], EntityLink::TYPE_REMOVE);
        }
        foreach (array_merge($session["actors"], $session["scares"]) as $actor) {
            if (!$actor->isClosed()) {
                $actor->close();
            }
        }
        if ($return && $player->isConnected() && $player->getWorld() === $session["world"]) {
            $world = $session["world"];
            if ($session["ride"] === Castle::RIDE) {
                [$x,$dy,$z] = Castle::RIDE_RETURN;
                $player->teleport(new Location($x+0.5,$world->getSpawnLocation()->getFloorY()+$dy,$z+0.5,$world,0,0));
                return;
            }
            [$x,$z] = AdventureSites::BOARDS[$session["ride"]];
            $player->teleport(new Location($x+0.5,$world->getSpawnLocation()->getFloorY(),$z-0.5,$world,0,0));
        }
    }

    public function shutdown(): void {
        foreach (array_keys($this->sessions) as $id) {
            $this->finish($id, true);
        }
    }
}
