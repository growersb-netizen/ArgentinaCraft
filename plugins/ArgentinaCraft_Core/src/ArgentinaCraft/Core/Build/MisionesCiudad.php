<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\player\Player;

/**
 * Misiones completa: las Cataratas del Iguazú en herradura con la Garganta del Diablo y sus pasarelas,
 * las ruinas de San Ignacio Miní, el yerbal con el secadero y la casa del yerbatero, el kiosco de chipá,
 * el Hito Tres Fronteras, la selva vestida, y la mazmorra de las Cuevas del Pombero detrás de la cascada.
 */
final class MisionesCiudad {

    public const WORLD = "misiones";
    public const META = "misiones-completa:v1";
    public const BOUNDS = [-64, -44, 62, 184];
    public const NAME = "Misiones";

    public static function ops(int $g): \Generator {
        yield from MisionesCataratas::ops($g);
        yield from MisionesSelva::ops($g);
        yield from MisionesRuinas::ops($g);
        // la cueva va adentro de la roca de las cataratas: tiene que ir después
        yield from CuevasPombero::ops($g);
    }

    /** La mazmorra de la provincia. */
    public static function dungeon(): string {
        return CuevasPombero::class;
    }

    /** Carteles: [x, z, título, detalle]; van parados sobre el piso. */
    public static function signs(): array {
        return [
            [-5, 82, "Cataratas del Iguazú", "Pasarelas y Garganta del Diablo"],
            [-21, 96, "Paseo Inferior", "Por la orilla hasta la cortina de agua"],
            [51, 127, "Paseo Superior", "Escalera a la Garganta del Diablo"],
            [-12, -8, "San Ignacio Miní", "Ruinas jesuíticas: seguí el camino"],
            [31, -8, "Yerbal", "Acá crece la yerba mate"],
            [34, 6, "Secadero y chacra", "El barbacuá y la casa del yerbatero"],
            [6, 84, "Hito Tres Fronteras", "Argentina, Brasil y Paraguay"],
            [11, 9, "Chipá", "Calentito, recién horneado"],
        ];
    }

    /** Personajes: [id, x, y, z, yaw, nombre, color, tipo]. */
    public static function staff(int $g): array {
        $y = $g + 1;
        return [
            ["guardaparque", 5, $y, 116, 180, "Guardaparque", "4d6b2e", "guardaparque"],
            ["pasarelas", 3, $g + 17, 152, 0, "Guía de las Pasarelas", "2f6f6f", "pasarelas"],
            ["guiaruinas", -38, $y, -8, 270, "Guía de las Ruinas", "8b3a2a", "guiaruinas"],
            ["arqueologa", -38, $y, -31, 90, "Arqueóloga", "c48a3a", "arqueologa"],
            ["musico", -31, $y, -28, 180, "Músico guaraní", "6b2e5a", "musico"],
            ["yerbatero", 37, $y, 1, 90, "El Yerbatero", "3d6b2e", "yerbatero"],
            ["tarefero", 26, $y, -14, 0, "Tarefero", "6b4f2a", "tarefero"],
            ["chipera", 14, $y, 5, 90, "Chipera", "e8b02a", "chipera"],
            ["hito", 42, $y, 84, 90, "Guía del Hito", "2f4f8f", "hito"],
        ];
    }

    public static function talk(Player $player, string $kind, string $name): void {
        MisionesTalk::open($player, $kind, $name);
    }
}
