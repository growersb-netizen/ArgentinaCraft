<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\player\Player;

/**
 * Córdoba completa: las sierras, el centro histórico, Carlos Paz con el Reloj Cucú y el dique,
 * y la mazmorra de las Grutas de Ongamira. Se arma una sola vez, cuando lo demás de la provincia ya está.
 */
final class CordobaCiudad {

    public const WORLD = "cordoba";
    public const META = "cordoba-completa:v1";
    public const BOUNDS = [-100, -126, 106, 102];
    public const NAME = "Córdoba";

    public static function ops(int $g): \Generator {
        yield from CordobaSierras::ops($g);
        yield from CordobaCentro::ops($g);
        yield from CarlosPaz::ops($g);
        yield from Ongamira::ops($g);
    }

    /** La mazmorra de la provincia. */
    public static function dungeon(): string {
        return Ongamira::class;
    }

    /** Carteles: [x, z, título, detalle]; van parados sobre el piso. */
    public static function signs(): array {
        return [
            [2, 0, "Centro de Córdoba", "Catedral y Cabildo: seguí esta calle"],
            [-6, 11, "Grutas de Ongamira", "Mazmorra: seguí el sendero"],
            [-20, -48, "Sendero al cerro", "Subí hasta la cumbre"],
            [30, -2, "Obispo Trejo", "Iglesia de la Compañía"],
            [22, -57, "Plaza San Martín", "Catedral y Cabildo"],
            [5, -100, "Catedral de Córdoba", "Terminada en 1784"],
            [5, -64, "Cabildo", "Recova, patio y aljibe"],
            [11, -15, "Compañía de Jesús", "Patrimonio de la Humanidad"],
            [40, -63, "La Cañada", "Arroyo con muros de calicanto"],
            [86, 47, "Reloj Cucú", "El pájaro sale cada 5 minutos"],
            [86, 55, "Villa Carlos Paz", "Costanera del lago San Roque"],
            [44, 88, "Dique San Roque", "Subí al paseo por la escalera"],
        ];
    }

    /** Personajes: [id, x, y, z, yaw, nombre, color, tipo]. */
    public static function staff(int $g): array {
        $y = $g + 1;
        return [
            ["catedral", 6, $y, -91, 270, "Guía de la Catedral", "3b2f63", "catedral"],
            ["cabildo", 6, $y, -73, 270, "Guía del Cabildo", "7a1f1f", "cabildo"],
            ["compania", 21, $y, -17, 0, "Guía de la Compañía", "2f3b2f", "compania"],
            ["cuarteto", 17, $y + 1, -72, 270, "El Cuartetero", "d4372b", "cuarteto"],
            ["alfajores", 88, $y, 52, 90, "Alfajorera", "8a5a2b", "alfajores"],
            ["helados", 88, $y, 64, 90, "Heladero", "e88fb1", "helados"],
            ["reloj", 89, $y, 43, 90, "El Relojero", "4a3520", "reloj"],
            ["guardaparque", -19, $y, -50, 270, "Guardaparque", "4d6b2e", "guardaparque"],
            ["pinturas", -75, $y, 80, 270, "Guía de las pinturas", "a0522d", "pinturas"],
        ];
    }

    public static function talk(Player $player, string $kind, string $name): void {
        CordobaTalk::open($player, $kind, $name);
    }
}
