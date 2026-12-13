<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

/**
 * Buenos Aires, segunda tanda: la calle Corrientes completa y los bosques de Palermo con el Planetario.
 * Se construye una sola vez, después del centro (primera tanda).
 */
final class BaSegundaTanda {

    public const WORLD = "buenos_aires";
    public const META = "ba-corrientes:v2";
    public const BOUNDS = [22, 80, 300, 197];
    /** Lo que se rehace por completo: acá sí se pisan los carteles viejos. */
    public const CLEAR = [BaCorrientes::X1, 82, BaCorrientes::X2, 143];

    public static function ops(int $g): \Generator {
        yield from BaCorrientes::ops($g);
        yield from BaPlanetario::ops($g);
    }

    /** @return list<array{int,int,string,string}> */
    public static function signs(int $g): array {
        return [...BaCorrientes::signs($g), ...BaPlanetario::signs()];
    }

    /**
     * Personal: [id, x, y, z, yaw, nombre, color, tipo].
     * @return list<array{string,int,int,int,int,string,string,string}>
     */
    public static function staff(int $g): array {
        [$x, $y, $z] = BaPlanetario::guideSpot($g);
        return [...BaCorrientes::staff($g), ["planetario-guia", $x, $y, $z, 270, "Guía del Planetario", "1b2a5c", "planetario"]];
    }

    /** Peatones por las veredas: [x, z, desde x, hasta x, color]. */
    public const WALKERS = [
        [50, 103, 45, 86, "b24e64"], [120, 103, 108, 168, "315e83"], [185, 103, 176, 199, "8d633b"],
        [60, 111, 43, 100, "216252"], [140, 111, 108, 168, "6953a4"], [190, 111, 176, 199, "a0522d"],
        [-42, 107, -45, -25, "8d633b"], [215, 107, 206, 245, "3c6e47"],
    ];
}
