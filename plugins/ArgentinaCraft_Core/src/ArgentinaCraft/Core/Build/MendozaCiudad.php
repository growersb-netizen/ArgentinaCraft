<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\player\Player;

/**
 * Mendoza completa: el Aconcagua con su sendero y Plaza de Mulas, la bodega y los viñedos, la ciudad
 * (Plaza Independencia, Teatro, peatonal Sarmiento, Plaza España), el Parque San Martín con el Cerro de la Gloria,
 * y la mazmorra de las Minas de Paramillos. Se arma una sola vez, cuando lo demás de la provincia ya está.
 */
final class MendozaCiudad {

    public const WORLD = "mendoza";
    public const META = "mendoza-completa:v1";
    public const BOUNDS = [-114, -124, 112, 46];
    public const NAME = "Mendoza";

    public static function ops(int $g): \Generator {
        yield from MendozaAndes::ops($g);
        yield from MendozaVinos::ops($g);
        yield from MendozaCentro::ops($g);
        yield from MendozaParque::ops($g);
        // la mina va adentro de la montaña nueva: tiene que ir después
        yield from Paramillos::ops($g);
    }

    /** La mazmorra de la provincia. */
    public static function dungeon(): string {
        return Paramillos::class;
    }

    /** Carteles: [x, z, título, detalle]; van parados sobre el piso. */
    public static function signs(): array {
        return [
            [-1, -1, "Bodega", "Barricas y cava: seguí el camino"],
            [43, 0, "Viñedos", "Malbec y Torrontés"],
            [26, -2, "Avenida San Martín", "Plaza Independencia y el Parque"],
            [28, -61, "Parque San Martín", "Lago, Teatro Griego y Cerro"],
            [4, -61, "Teatro Griego", "Acá se hace la Vendimia"],
            [18, -62, "Cerro de la Gloria", "Monumento al Ejército de los Andes"],
            [40, -42, "Plaza Independencia", "Teatro y peatonal Sarmiento"],
            [45, -42, "Plaza España", "Azulejos de colores"],
            [-30, -14, "Aconcagua", "Sendero a la cumbre: 6961 m"],
        ];
    }

    /** Personajes: [id, x, y, z, yaw, nombre, color, tipo]. */
    public static function staff(int $g): array {
        $y = $g + 1;
        $camp = MendozaAndes::camp();
        return [
            ["bodeguero", -11, $y, -25, 270, "El Bodeguero", "5b2a4a", "bodeguero"],
            ["vendimiador", 68, $y, 0, 90, "Vendimiador", "6b4f2a", "vendimiador"],
            ["empanadas", 76, $y, -53, 180, "Empanadera", "b23a2a", "empanadas"],
            ["heladero", 98, $y, -71, 0, "Heladero", "e88fb1", "heladero"],
            ["plaza", 51, $y, -58, 225, "Guía de la Plaza", "2f4f6f", "plaza"],
            ["parque", 22, $y, -55, 90, "Guía del Parque", "3d6b2e", "parque"],
            ["reina", MendozaParque::STAGE_X, $y + 1, MendozaParque::STAGE_Z + 3, 180, "Reina de la Vendimia", "7b2d8e", "reina"],
            ["gloria", MendozaParque::HILL_X - 5, $g + MendozaParque::HILL_H + 1, MendozaParque::HILL_Z + 2, 90, "Guía del Cerro", "6b5a2a", "gloria"],
            ["guardaparque", -30, $y, -16, 0, "Guardaparque", "4d6b2e", "guardaparque"],
            ["andinista", $camp[0] + 3, $g + $camp[2] + 1, $camp[1] + 2, 0, "Andinista", "d4572b", "andinista"],
        ];
    }

    public static function talk(Player $player, string $kind, string $name): void {
        MendozaTalk::open($player, $kind, $name);
    }
}
