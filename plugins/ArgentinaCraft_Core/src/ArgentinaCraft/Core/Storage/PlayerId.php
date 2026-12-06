<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Storage;

use pocketmine\player\Player;

/** ID estable del jugador: XUID de Xbox. Sin XUID (solo pruebas offline) se usa un prefijo explícito. */
final class PlayerId {
    public static function of(Player $player): string {
        $xuid = $player->getXuid();
        return $xuid !== "" ? $xuid : "offline:" . strtolower($player->getName());
    }
}
