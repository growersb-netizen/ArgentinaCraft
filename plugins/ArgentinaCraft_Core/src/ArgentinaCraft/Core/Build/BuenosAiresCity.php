<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

/**
 * El centro de Buenos Aires completo, primera tanda: Plaza de Mayo con la Casa Rosada, el Cabildo,
 * la Catedral y el Café Tortoni; la 9 de Julio con sus edificios, el Metrobus y el Obelisco por dentro;
 * y el Teatro Colón al final de la avenida.
 *
 * Se construye una sola vez, después de todo lo demás del mundo, y respeta el punto de llegada,
 * el arco de vuelta al HUB y la parada del guía.
 */
final class BuenosAiresCity {

    public const WORLD = "buenos_aires";
    public const META = "ba-ciudad:v1";
    public const BOUNDS = [-50, -32, 97, 197];

    /** Zona que no se toca: llegada (0,8), guía (3,8) y arco de vuelta (0,14). */
    private const KEEP = [-8, 6, 8, 19];

    /** Carteles [x, z, título, detalle], a la altura de los pies (y = piso del spawn). */
    public const SIGNS_BASE = [
        [-26, -7, "Cabildo", "Recova y torre"],
        [24, -7, "Catedral", "Entrá por el pórtico"],
        [33, 6, "Café Tortoni", "Entrada"],
        [8, 149, "Teatro Colón", "Entrada"],
    ];

    /** @return list<array{int,int,string,string}> */
    public static function signs(): array {
        $signs = self::SIGNS_BASE;
        $i = 0;
        for ($z = 24; $z <= 128; $z += 17) {
            foreach ([-1, 1] as $side) {
                $signs[] = [$side * 21, $z + 4, BaAvenida::SHOPS[$i], "Entrada"];
                $i++;
            }
        }
        return $signs;
    }

    public static function ops(int $g): \Generator {
        [$kx1, $kz1, $kx2, $kz2] = self::KEEP;
        foreach ([BaPlaza::ops($g), BaAvenida::ops($g), BaColon::ops($g)] as $part) {
            foreach ($part as $op) {
                [$x, , $z] = $op;
                if ($x >= $kx1 && $x <= $kx2 && $z >= $kz1 && $z <= $kz2) {
                    continue;
                }
                yield $op;
            }
        }
    }
}
