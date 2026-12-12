<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks as V;

/**
 * Calle Corrientes completa, desde la 9 de Julio hasta el parque del Planetario:
 * teatros con foyer, boletería, platea, pullman y escenario; Güerrín, La Ideal, cafés, librerías,
 * disquería, kiosco y el Paseo La Plaza. Dos calles la cruzan (Suipacha y Paraná).
 */
final class BaCorrientes {

    public const X1 = 42;
    public const X2 = 201;
    public const SUIPACHA = [102, 106];
    public const PARANA = [170, 174];
    public const BOUNDS = [22, 80, 202, 145];

    /** Lotes: [clave, x1, x2, norte?, tipo, nombre visible] */
    public const LOTS = [
        ["libreria", 42, 58, true, "libreria", "Librería Corrientes"],
        ["opera", 59, 87, true, "teatro_ancho", "Teatro Ópera"],
        ["cafe", 88, 101, true, "cafe", "Café La Paz"],
        ["ideal", 107, 127, true, "ideal", "Confitería La Ideal"],
        ["astral", 128, 153, true, "teatro_ancho", "Teatro Astral"],
        ["discos", 154, 169, true, "discos", "Disquería"],
        ["lola", 175, 200, true, "teatro_ancho", "Teatro Lola Membrives"],
        ["guerrin", 42, 57, false, "guerrin", "Pizzería Güerrín"],
        ["rex", 58, 92, false, "teatro", "Teatro Gran Rex"],
        ["kiosco", 93, 101, false, "kiosco", "Kiosco"],
        ["sanmartin", 107, 151, false, "teatro", "Teatro San Martín"],
        ["usados", 152, 169, false, "libreria", "Libros usados"],
        ["paseo", 175, 200, false, "paseo", "Paseo La Plaza"],
    ];

    public static function lot(string $key, int $g): BaLot {
        foreach (self::LOTS as [$k, $x1, $x2, $north]) {
            if ($k === $key) {
                return new BaLot($x1, $x2, $north, $g);
            }
        }
        throw new \InvalidArgumentException($key);
    }

    public static function ops(int $g): \Generator {
        // limpiar lo viejo (la Corrientes de antes eran dos cáscaras de teatro)
        yield from BaKit::air(self::X1, $g + 1, 82, self::X2, $g + 46, 143);
        yield from BaKit::box(self::X1, $g, 82, self::X2, $g, 143, V::GRASS());
        yield from self::street($g);
        foreach (self::LOTS as [$key, , , , $type]) {
            $L = self::lot($key, $g);
            yield from match ($type) {
                "libreria" => self::libreria($L, $key === "usados"),
                "cafe" => self::cafe($L),
                "ideal" => self::ideal($L),
                "discos" => self::discos($L),
                "guerrin" => self::guerrin($L),
                "kiosco" => self::kiosco($L),
                "paseo" => self::paseo($L),
                "teatro" => self::teatro($L, $key),
                default => self::teatroAncho($L, $key),
            };
        }
    }

    /** Carteles [x, z, título, detalle] en la vereda, a un costado de cada puerta. */
    public static function signs(int $g): array {
        $out = [[43, 103, "Av. Corrientes", "La calle que nunca duerme"], [101, 103, "Suipacha", "Esquina Corrientes"],
            [169, 111, "Paraná", "Esquina Corrientes"]];
        foreach (self::LOTS as [$key, , , , , $name]) {
            $L = self::lot($key, $g);
            $out[] = [$L->x(1), $L->z(-1), $name, $key === "paseo" ? "Pasá al jardín" : "Entrada"];
        }
        return $out;
    }

    /**
     * Personal que atiende: [id, x, y, z, yaw, nombre, color de ropa, tipo].
     * @return list<array{string,int,int,int,int,string,string,string}>
     */
    public static function staff(int $g): array {
        $s = [];
        $add = function (string $id, string $key, int $u, int $y, int $v, string $name, string $uniform, string $kind) use (&$s, $g): void {
            $L = self::lot($key, $g);
            $yaw = $L->north ? 0 : 180;          // mirando hacia la calle
            $s[] = [$id, $L->x($u), $y, $L->z($v), $yaw, $name, $uniform, $kind];
        };
        $add("guerrin-mozo", "guerrin", 14, $g + 1, 5, "Mozo de Güerrín", "f4f4f4", "pizza");
        $add("ideal-mozo", "ideal", 11, $g + 1, 15, "Mozo de La Ideal", "1d1d1d", "confiteria");
        $add("ideal-tango", "ideal", 10, $g + 6, 8, "Profesora de tango", "7a1020", "tango");
        $add("cafe-mozo", "cafe", 10, $g + 1, 14, "Mozo del Café La Paz", "1d1d1d", "cafe");
        $add("libreria-librero", "libreria", 8, $g + 1, 15, "Librero", "5a3d24", "libro");
        $add("usados-librero", "usados", 8, $g + 1, 27, "Librero de usados", "4b5d3a", "libro");
        $add("discos-disquero", "discos", 7, $g + 1, 15, "Disquero", "2b4a7a", "discos");
        $add("kiosco-kiosquero", "kiosco", 4, $g + 1, 3, "Kiosquero", "c7452f", "kiosco");
        $add("paseo-actor", "paseo", 12, $g + 1, 14, "Actor del Paseo", "6b2f8a", "paseo");
        foreach (["rex" => "Gran Rex", "sanmartin" => "San Martín"] as $key => $n) {
            $L = self::lot($key, $g);
            $add($key . "-acomodador", $key, $L->uMid() + 5, $g + 1, 6, "Acomodador del " . $n, "8b1a1a", "teatro:" . $key);
        }
        foreach (["opera" => "Ópera", "astral" => "Astral", "lola" => "Lola Membrives"] as $key => $n) {
            $L = self::lot($key, $g);
            $add($key . "-acomodador", $key, $L->uMid() + 4, $g + 1, 4, "Acomodador del " . $n, "8b1a1a", "teatro:" . $key);
        }
        return $s;
    }

    // ───────────────────────────── calle ─────────────────────────────

    private static function inCross(int $x): bool {
        return ($x >= self::SUIPACHA[0] && $x <= self::SUIPACHA[1]) || ($x >= self::PARANA[0] && $x <= self::PARANA[1]);
    }

    private static function street(int $g): \Generator {
        $asphalt = BaKit::concrete(DyeColor::GRAY);
        $white = BaKit::concrete(DyeColor::WHITE);
        $tileA = V::POLISHED_ANDESITE();
        $tileB = V::STONE_BRICKS();
        // pasaje peatonal entre los edificios de la 9 de Julio
        for ($x = 22; $x < self::X1; $x++) {
            for ($z = 106; $z <= 108; $z++) {
                yield [$x, $g, $z, ($x + $z) % 2 === 0 ? $tileA : $tileB];
            }
        }
        for ($x = self::X1; $x <= self::X2; $x++) {
            $cross = self::inCross($x);
            for ($z = 102; $z <= 112; $z++) {
                if ($z >= 105 && $z <= 109) {
                    if ($cross || $x <= self::X1 + 2) {
                        $b = $x % 2 === 0 ? $white : $asphalt;                         // senda peatonal
                    } elseif ($z === 107 && $x % 6 < 3) {
                        $b = $white;
                    } else {
                        $b = $asphalt;
                    }
                } elseif ($cross) {
                    $b = ($z === 102 || $z === 112) ? V::SMOOTH_STONE() : ($z % 2 === 0 ? $white : $asphalt);
                } elseif ($z === 104 || $z === 110) {
                    $b = V::SMOOTH_STONE();                                           // cordón
                } else {
                    $b = ($x + $z) % 2 === 0 ? $tileA : $tileB;                       // baldosas porteñas
                }
                yield [$x, $g, $z, $b];
            }
        }
        // calles que cruzan
        foreach ([self::SUIPACHA, self::PARANA] as [$a, $b]) {
            for ($z = 82; $z <= 143; $z++) {
                if ($z >= 102 && $z <= 112) {
                    continue;
                }
                for ($x = $a; $x <= $b; $x++) {
                    $edge = $x === $a || $x === $b;
                    yield [$x, $g, $z, $edge ? V::SMOOTH_STONE() : (($x === $a + 2 && $z % 6 < 3) ? $white : $asphalt)];
                }
            }
        }
        // faroles sobre el cordón y paradas de colectivo
        for ($x = self::X1 + 5; $x <= self::X2 - 2; $x += 12) {
            if (self::inCross($x) || self::inCross($x + 1) || self::inCross($x - 1)) {
                continue;
            }
            yield from self::lamp($x, $g + 1, 104);
            yield from self::lamp($x + 6, $g + 1, 110);
        }
        yield from self::busStop(138, $g, 110);
        yield from self::busStop(80, $g, 104);
        // tachos de basura
        foreach ([[63, 104], [125, 104], [188, 110], [97, 110]] as [$x, $z]) {
            yield [$x, $g + 1, $z, V::CAULDRON()];
        }
    }

    /** Farol porteño doble, sobre el cordón. */
    private static function lamp(int $x, int $y, int $z): \Generator {
        yield [$x, $y, $z, V::POLISHED_BLACKSTONE_WALL()];
        for ($i = 1; $i <= 3; $i++) {
            yield [$x, $y + $i, $z, V::DARK_OAK_FENCE()];
        }
        yield [$x, $y + 4, $z, V::POLISHED_BLACKSTONE_WALL()];
        yield [$x, $y + 5, $z, V::LANTERN()];
    }

    private static function busStop(int $x, int $g, int $z): \Generator {
        // poste con la chapa amarilla de la parada
        yield from BaKit::box($x, $g + 1, $z, $x, $g + 3, $z, V::IRON_BARS());
        yield [$x, $g + 4, $z, BaKit::concrete(DyeColor::YELLOW)];
        yield [$x, $g + 5, $z, BaKit::concrete(DyeColor::BLUE)];
    }

    // ───────────────────────────── piezas comunes ─────────────────────────────

    /**
     * Cáscara de edificio de $n pisos de 5: losas, paredes con ventanas, vidriera en planta baja y parapeto.
     * $pal = [pared, moldura, ventana, piso, toldo]
     */
    private static function shell(BaLot $L, int $n, array $pal, bool $sideStreet = false): \Generator {
        [$wall, $trim, $win, $floor, $awning] = $pal;
        $g = $L->g;
        $w = $L->w;
        $d = $L->d;
        for ($u = 0; $u <= $w; $u++) {
            for ($v = 0; $v <= $d; $v++) {
                $outer = $u === 0 || $u === $w || $v === 0 || $v === $d;
                for ($k = 0; $k <= $n; $k++) {
                    yield $L->at($u, $g + 5 * $k, $v, $outer ? $trim : ($k === $n ? V::SMOOTH_STONE() : ($k === 0 ? $floor : $floor)));
                }
                if (!$outer) {
                    continue;
                }
                $corner = ($u === 0 || $u === $w) && ($v === 0 || $v === $d);
                for ($k = 0; $k < $n; $k++) {
                    $f = $g + 5 * $k;
                    for ($r = 1; $r <= 4; $r++) {
                        $b = $wall;
                        if ($corner || (($v === 0) && $u % 6 === 0)) {
                            $b = $trim;                                              // pilastras
                        } elseif ($v === 0 && $k === 0) {
                            $b = $r <= 3 ? $win : $trim;                            // vidriera
                        } elseif ($v === 0 && ($r === 2 || $r === 3) && $u % 3 !== 0) {
                            $b = $win;
                        } elseif ($sideStreet && $u === 0 && ($r === 2 || $r === 3) && $v % 3 !== 0 && ($k > 0 || $v > 1)) {
                            $b = $win;
                        } elseif ($v === $d && $k > 0 && $r === 2 && $u % 4 === 2) {
                            $b = $win;
                        }
                        yield $L->at($u, $f + $r, $v, $b);
                    }
                }
                yield $L->at($u, $g + 5 * $n + 1, $v, $trim);                       // parapeto
            }
        }
        // cornisa y balcones de hierro
        for ($u = 0; $u <= $w; $u++) {
            yield $L->at($u, $g + 5 * $n, -1, $L->stair(V::STONE_BRICK_STAIRS(), "in", true));
            for ($k = 1; $k < $n; $k++) {
                if ($u % 3 !== 0 && $u > 0 && $u < $w && $k % 2 === 1) {
                    yield $L->at($u, $g + 5 * $k, -1, BaKit::topSlab(V::STONE_BRICK_SLAB()));
                    yield $L->at($u, $g + 5 * $k + 1, -1, V::IRON_BARS());
                }
            }
            // toldo sobre la vidriera
            if ($u > 0 && $u < $w) {
                yield $L->at($u, $g + 4, -1, BaKit::wool($u % 2 === 0 ? $awning : DyeColor::WHITE));
            }
        }
        // luces en los techos de cada piso
        for ($k = 1; $k <= $n; $k++) {
            for ($u = 2; $u < $w; $u += 4) {
                for ($v = 2; $v < $d; $v += 4) {
                    // en el último piso la luz cuelga del techo, así la terraza queda lisa
                    yield $k < $n ? $L->at($u, $g + 5 * $k, $v, V::SEA_LANTERN()) : $L->at($u, $g + 5 * $k - 1, $v, BaKit::hanging());
                }
            }
        }
    }

    /** Puerta de entrada de $wd de ancho centrada en la fachada. */
    private static function door(BaLot $L, int $wd = 3, int $v = 0): \Generator {
        $u0 = $L->uMid() - intdiv($wd - 1, 2);
        yield from $L->air($u0, $L->g + 1, $v, $u0 + $wd - 1, $L->g + 3, $v);
    }

    /** Escalera de idas y vueltas en un rectángulo de 4 × 5 (u0..u0+3, v0..v0+4) que une los pisos 0..$n. */
    private static function stairwell(BaLot $L, int $u0, int $v0, int $n, Block $stairs, Block $solid): \Generator {
        for ($k = 0; $k < $n; $k++) {
            $y = $L->g + 1 + 5 * $k;
            if ($k % 2 === 0) {
                yield from $L->flight($u0, $y, $v0, "in", 5, 2, "right", $stairs, $solid);
            } else {
                yield from $L->flight($u0 + 2, $y, $v0 + 4, "out", 5, 2, "right", $stairs, $solid);
            }
        }
    }

    /** Mesa con dos sillas enfrentadas a lo largo de u. */
    private static function tableSet(BaLot $L, int $u, int $y, int $v, Block $chair): \Generator {
        yield from self::at($L, BaKit::table(0, $y, 0), $u, $v);
        yield $L->at($u - 1, $y, $v, $L->stair($chair, "left"));
        yield $L->at($u + 1, $y, $v, $L->stair($chair, "right"));
    }

    /** Traslada piezas armadas en (0, y, 0) al lugar (u, v) del lote. */
    private static function at(BaLot $L, \Generator $ops, int $u, int $v): \Generator {
        foreach ($ops as [$x, $y, $z, $b]) {
            yield $L->at($u + $x, $y, $v + $z, $b);
        }
    }

    private static function shelves(BaLot $L, int $u, int $v1, int $v2, int $y, int $h): \Generator {
        yield from $L->box($u, $y, $v1, $u, $y + $h - 1, $v2, V::BOOKSHELF());
    }

    // ───────────────────────────── locales ─────────────────────────────

    private static function libreria(BaLot $L, bool $usados): \Generator {
        $g = $L->g;
        $w = $L->w;
        $pal = $usados
            ? [V::BRICKS(), V::POLISHED_GRANITE(), V::GLASS_PANE(), V::SPRUCE_PLANKS(), DyeColor::GREEN]
            : [V::SMOOTH_SANDSTONE(), V::CUT_SANDSTONE(), V::GLASS_PANE(), V::DARK_OAK_PLANKS(), DyeColor::BROWN];
        $n = 3;
        yield from self::shell($L, $n, $pal);
        yield from self::door($L);
        $d = $L->d;
        // planta baja: estanterías hasta el techo, mesas de novedades y caja
        yield from self::shelves($L, 1, 2, $d - 1, $g + 1, 4);
        yield from self::shelves($L, $w - 1, 2, $d - 8, $g + 1, 4);
        for ($v = 3; $v <= $d - 9; $v += 4) {
            foreach ([4, $w - 5] as $u) {
                yield from $L->box($u, $g + 1, $v, $u + 1, $g + 1, $v + 1, V::DARK_OAK_PLANKS());
                yield from $L->box($u, $g + 2, $v, $u + 1, $g + 2, $v + 1, BaKit::carpet([DyeColor::RED, DyeColor::BLUE, DyeColor::YELLOW, DyeColor::GREEN][$v % 4]));
            }
        }
        // isla de estanterías en el medio
        yield from self::shelves($L, $L->uMid(), 6, $d - 10, $g + 1, 2);
        // caja
        yield from $L->box(5, $g + 1, $d - 3, 10, $g + 1, $d - 3, V::SPRUCE_PLANKS());
        yield $L->at(7, $g + 2, $d - 3, V::LECTERN());
        yield from self::stairwell($L, $w - 5, $d - 7, $n, V::SPRUCE_STAIRS(), V::SPRUCE_PLANKS());
        // primer piso: sala de lectura
        $f = $g + 5;
        yield from self::shelves($L, 1, 1, $d - 1, $f + 1, 3);
        yield from $L->box(2, $f + 1, 2, $w - 7, $f + 1, $d - 2, BaKit::carpet(DyeColor::RED));
        for ($v = 3; $v <= $d - 4; $v += 4) {
            yield $L->at(4, $f + 1, $v, $L->stair(V::DARK_OAK_STAIRS(), "left"));
            yield from self::at($L, BaKit::table(0, $f + 1, 0), 5, $v);
            yield $L->at(6, $f + 1, $v, $L->stair(V::DARK_OAK_STAIRS(), "right"));
            yield $L->at(5, $f + 3, $v, BaKit::hanging());
            yield $L->at(5, $f + 4, $v, V::CHAIN());
        }
        // segundo piso: depósito y oficina
        $f = $g + 10;
        foreach ([2, 5] as $v) {
            yield from $L->box(2, $f + 1, $v, $w - 7, $f + 2, $v, V::BARREL());
        }
        yield from self::at($L, BaKit::table(0, $f + 1, 0), 4, $d - 3);
        yield $L->at(3, $f + 1, $d - 3, $L->stair(V::SPRUCE_STAIRS(), "left"));
        // terraza con tanque de agua
        $f = $g + 15;
        yield from $L->box(2, $f + 1, $d - 4, 4, $f + 3, $d - 2, V::IRON());
    }

    private static function cafe(BaLot $L): \Generator {
        $g = $L->g;
        $w = $L->w;
        $d = $L->d;
        $n = 3;
        yield from self::shell($L, $n, [BaKit::concrete(DyeColor::LIGHT_GRAY), V::SMOOTH_QUARTZ(), V::GLASS_PANE(), V::POLISHED_DIORITE(), DyeColor::RED], true);
        yield from self::door($L);
        // planta baja: piso damero, barra, cafetera, mesas de mármol
        for ($u = 1; $u < $w; $u++) {
            for ($v = 1; $v < $d; $v++) {
                yield $L->at($u, $g, $v, ($u + $v) % 2 === 0 ? BaKit::concrete(DyeColor::BLACK) : BaKit::concrete(DyeColor::WHITE));
            }
        }
        yield from $L->box(2, $g + 1, $d - 4, $w - 2, $g + 1, $d - 4, V::DARK_OAK_PLANKS());
        yield from $L->box(2, $g + 2, $d - 4, $w - 2, $g + 2, $d - 4, BaKit::topSlab(V::SMOOTH_QUARTZ_SLAB()));
        yield from $L->box(2, $g + 1, $d - 1, $w - 2, $g + 1, $d - 1, V::DARK_OAK_PLANKS());
        yield $L->at(4, $g + 2, $d - 1, V::BREWING_STAND());
        yield $L->at(6, $g + 2, $d - 1, V::BREWING_STAND());
        yield $L->at(8, $g + 2, $d - 1, V::CAKE());
        yield from $L->box(2, $g + 3, $d - 1, $w - 2, $g + 3, $d - 1, BaKit::pane(DyeColor::LIGHT_GRAY));       // espejo
        foreach ([3, 7] as $v) {
            foreach ([3, 7, 10] as $u) {
                if ($u + 1 < $w) {
                    yield from self::tableSet($L, $u, $g + 1, $v, V::DARK_OAK_STAIRS());
                }
            }
        }
        // mesas en la vereda
        foreach ([3, 9] as $u) {
            yield from self::at($L, BaKit::table(0, $g + 1, 0), $u, -2);
        }
        yield from self::stairwell($L, 1, $d - 11, $n, V::DARK_OAK_STAIRS(), V::DARK_OAK_PLANKS());
        // pisos de arriba: departamentos con living y cocina
        for ($k = 1; $k < $n; $k++) {
            $f = $g + 5 * $k;
            yield from $L->box(6, $f + 1, 2, $w - 2, $f + 1, 8, BaKit::carpet($k === 1 ? DyeColor::BROWN : DyeColor::CYAN));
            yield from self::tableSet($L, 9, $f + 1, 5, V::OAK_STAIRS());
            yield from $L->box(6, $f + 1, $d - 2, $w - 2, $f + 1, $d - 2, V::SMOOTH_STONE());
            yield $L->at(8, $f + 1, $d - 2, V::FURNACE());
            yield $L->at(10, $f + 1, $d - 2, V::CAULDRON());
            yield $L->at(7, $f + 2, $d - 2, V::FLOWER_POT());
        }
    }

    private static function kiosco(BaLot $L): \Generator {
        $g = $L->g;
        $w = $L->w;
        $d = $L->d;
        $n = 3;
        yield from self::shell($L, $n, [BaKit::concrete(DyeColor::WHITE), BaKit::concrete(DyeColor::RED), V::GLASS_PANE(), V::SMOOTH_STONE(), DyeColor::RED]);
        yield from $L->air(1, $g + 1, 0, $w - 1, $g + 3, 0);
        // mostrador de golosinas abierto a la vereda
        yield from $L->box(1, $g + 1, 1, $w - 1, $g + 1, 1, BaKit::concrete(DyeColor::RED));
        yield from $L->air(5, $g + 1, 1, 6, $g + 1, 1);
        $colors = [DyeColor::YELLOW, DyeColor::PINK, DyeColor::LIME, DyeColor::ORANGE, DyeColor::LIGHT_BLUE, DyeColor::PURPLE];
        for ($u = 1; $u <= $w - 1; $u++) {
            if ($u === 5 || $u === 6) {
                continue;
            }
            yield $L->at($u, $g + 2, 1, BaKit::carpet($colors[$u % 6]));
            yield $L->at($u, $g + 2, 5, BaKit::concrete($colors[($u + 2) % 6]));
            yield $L->at($u, $g + 3, 5, BaKit::concrete($colors[($u + 4) % 6]));
        }
        yield from $L->box(1, $g + 1, 5, $w - 1, $g + 1, 5, V::BIRCH_PLANKS());
        yield from $L->box($w - 2, $g + 1, 4, $w - 1, $g + 2, 4, V::IRON());                // heladera
        yield $L->at($w - 2, $g + 3, 4, V::GLASS());
        // diarios colgados y cartel de cigarrillos de colores
        yield from $L->box(1, $g + 3, 0, $w - 1, $g + 3, 0, BaKit::concrete(DyeColor::YELLOW));
        // pasillo al fondo: depósito y escalera a los departamentos
        yield from $L->box(1, $g + 1, 9, $w - 1, $g + 2, 9, V::BARREL());
        yield from $L->air(3, $g + 1, 9, 5, $g + 3, 9);
        yield from self::stairwell($L, 2, 12, $n, V::BIRCH_STAIRS(), V::BIRCH_PLANKS());
        for ($k = 1; $k < $n; $k++) {
            $f = $g + 5 * $k;
            yield from $L->box(1, $f + 1, 2, $w - 1, $f + 1, 8, BaKit::carpet(DyeColor::ORANGE));
            yield from self::at($L, BaKit::table(0, $f + 1, 0), 4, 5);
            yield $L->at(4, $f + 3, 5, BaKit::hanging());
            yield $L->at(4, $f + 4, 5, V::CHAIN());
        }
    }

    private static function discos(BaLot $L): \Generator {
        $g = $L->g;
        $w = $L->w;
        $d = $L->d;
        $n = 3;
        yield from self::shell($L, $n, [BaKit::concrete(DyeColor::BLUE), BaKit::concrete(DyeColor::BLACK), V::GLASS_PANE(), V::POLISHED_BLACKSTONE(), DyeColor::BLUE]);
        yield from self::door($L);
        // bateas de discos (alfombras de colores sobre muebles bajos), rocolas y pared de vinilos
        for ($v = 3; $v <= $d - 7; $v += 3) {
            yield from $L->box(3, $g + 1, $v, $w - 7, $g + 1, $v, V::SPRUCE_PLANKS());
            for ($u = 3; $u <= $w - 7; $u++) {
                yield $L->at($u, $g + 2, $v, BaKit::carpet([DyeColor::RED, DyeColor::BLACK, DyeColor::YELLOW, DyeColor::WHITE, DyeColor::PURPLE][($u + $v) % 5]));
            }
        }
        for ($v = 1; $v < $d; $v++) {
            yield $L->at($w - 1, $g + 2, $v, BaKit::concrete($v % 2 === 0 ? DyeColor::BLACK : DyeColor::GRAY));
            yield $L->at($w - 1, $g + 3, $v, BaKit::concrete($v % 3 === 0 ? DyeColor::RED : DyeColor::BLACK));
        }
        yield $L->at(1, $g + 1, 2, V::JUKEBOX());
        yield $L->at(1, $g + 1, 4, V::JUKEBOX());
        yield $L->at(1, $g + 1, 6, V::NOTE_BLOCK());
        yield from $L->box(3, $g + 1, $d - 3, 9, $g + 1, $d - 3, V::DARK_OAK_PLANKS());   // mostrador
        yield $L->at(5, $g + 2, $d - 3, V::JUKEBOX());
        yield from self::stairwell($L, $w - 5, $d - 7, $n, V::DARK_OAK_STAIRS(), V::DARK_OAK_PLANKS());
        // primer piso: sala de escucha con sillones; segundo: estudio de grabación
        $f = $g + 5;
        yield from $L->box(2, $f + 1, 2, $w - 7, $f + 1, $d - 2, BaKit::carpet(DyeColor::BLACK));
        foreach ([3, 7, 11] as $v) {
            yield $L->at(3, $f + 1, $v, $L->stair(V::CRIMSON_STAIRS(), "left"));
            yield $L->at(4, $f + 1, $v, $L->stair(V::CRIMSON_STAIRS(), "left"));
            yield $L->at(7, $f + 1, $v, V::JUKEBOX());
        }
        $f = $g + 10;
        yield from $L->box(2, $f + 1, 4, $w - 7, $f + 3, 4, V::GLASS_PANE());
        yield from $L->air(4, $f + 1, 4, 4, $f + 2, 4);
        foreach ([2, 4, 6] as $u) {
            yield $L->at($u, $f + 1, 8, V::NOTE_BLOCK());
        }
        yield from $L->box(2, $f + 1, 2, $w - 7, $f + 1, 2, V::POLISHED_BLACKSTONE());
    }

    // ───────────────────────────── Güerrín ─────────────────────────────

    private static function guerrin(BaLot $L): \Generator {
        $g = $L->g;
        $w = $L->w;   // 15
        $d = $L->d;   // 29
        $n = 4;
        yield from self::shell($L, $n, [V::SMOOTH_SANDSTONE(), V::CUT_RED_SANDSTONE(), V::GLASS_PANE(), V::POLISHED_GRANITE(), DyeColor::RED]);
        yield from self::door($L, 3);
        // marquesina roja con luces, como el cartel de neón
        for ($u = 0; $u <= $w; $u++) {
            yield $L->at($u, $g + 4, -1, BaKit::concrete(DyeColor::RED));
            yield $L->at($u, $g + 5, -1, $u % 2 === 0 ? V::REDSTONE_LAMP()->setPowered(true) : BaKit::concrete(DyeColor::YELLOW));
            yield $L->at($u, $g + 5, 0, BaKit::concrete(DyeColor::RED));
        }
        // piso de granito en damero
        for ($u = 1; $u < $w; $u++) {
            for ($v = 1; $v < $d; $v++) {
                yield $L->at($u, $g, $v, ($u + $v) % 2 === 0 ? V::POLISHED_GRANITE() : V::POLISHED_DIORITE());
            }
        }
        // revestimiento de madera y espejos
        for ($v = 1; $v < $d; $v++) {
            foreach ([0, $w] as $u) {
                yield $L->at($u, $g + 1, $v, V::DARK_OAK_PLANKS());
                yield $L->at($u, $g + 2, $v, V::DARK_OAK_PLANKS());
            }
        }
        // vitrina de porciones (muzza, napolitana, fugazzeta) a la derecha, mozo detrás
        yield from $L->box($w - 3, $g + 1, 1, $w - 2, $g + 1, 8, V::DARK_OAK_PLANKS());
        $pizzas = [DyeColor::YELLOW, DyeColor::RED, DyeColor::ORANGE, DyeColor::WHITE];
        for ($v = 1; $v <= 8; $v++) {
            yield $L->at($w - 3, $g + 2, $v, BaKit::carpet($pizzas[$v % 4]));
            yield $L->at($w - 2, $g + 2, $v, BaKit::carpet($pizzas[($v + 1) % 4]));
            yield $L->at($w - 3, $g + 3, $v, V::GLASS_PANE());
        }
        yield $L->at($w - 2, $g + 2, 9, V::LECTERN());                          // caja registradora
        // mostrador para comer de parado a la izquierda
        yield from $L->box(1, $g + 1, 2, 1, $g + 1, 9, V::SMOOTH_QUARTZ());
        yield from $L->box(1, $g + 3, 2, 1, $g + 3, 9, BaKit::pane(DyeColor::LIGHT_GRAY));
        // salón con mesas
        foreach ([12, 15, 18, 21] as $v) {
            foreach ([8, 12] as $u) {
                yield from self::tableSet($L, $u, $g + 1, $v, V::DARK_OAK_STAIRS());
                yield $L->at($u, $g + 2, $v, V::DARK_OAK_PRESSURE_PLATE());
            }
        }
        // cocina al fondo: horno de ladrillo con fuego, hornos y mesada
        yield from $L->box(1, $g + 1, $d - 5, $w - 1, $g + 1, $d - 5, V::SMOOTH_QUARTZ());
        yield from $L->air(6, $g + 1, $d - 5, 8, $g + 1, $d - 5);
        yield from $L->box(2, $g + 1, $d - 3, 6, $g + 4, $d - 1, V::BRICKS());
        yield from $L->air(3, $g + 1, $d - 3, 5, $g + 2, $d - 2);
        yield $L->at(4, $g + 1, $d - 2, V::CAMPFIRE());
        yield from $L->box(3, $g + 1, $d - 3, 5, $g + 2, $d - 3, V::IRON_BARS());
        foreach ([9, 10, 11, 12] as $u) {
            yield $L->at($u, $g + 1, $d - 1, $u % 2 === 0 ? V::SMOKER() : V::FURNACE());
        }
        yield $L->at(13, $g + 1, $d - 1, V::BARREL());
        yield $L->at(13, $g + 2, $d - 1, V::BARREL());
        // escalera al salón de arriba (contra la pared izquierda)
        yield from self::stairwell($L, 1, 12, $n, V::DARK_OAK_STAIRS(), V::DARK_OAK_PLANKS());
        // primer piso: otro salón con ventanas a Corrientes
        $f = $g + 5;
        foreach ([3, 6, 9] as $v) {
            foreach ([8, 12] as $u) {
                yield from self::tableSet($L, $u, $f + 1, $v, V::SPRUCE_STAIRS());
            }
        }
        foreach ([18, 22, 25] as $v) {
            yield from self::tableSet($L, 10, $f + 1, $v, V::SPRUCE_STAIRS());
        }
        yield from BaKit::painting(fn(int $a, int $b) => $L->p(0, $f + 2 + $b, 20 + $a), DyeColor::BLUE, DyeColor::WHITE, 4, 2);
        // pisos de departamentos
        for ($k = 2; $k < $n; $k++) {
            $f = $g + 5 * $k;
            yield from $L->box(6, $f + 1, 2, $w - 2, $f + 1, 9, BaKit::carpet(DyeColor::LIGHT_GRAY));
            yield from self::tableSet($L, 10, $f + 1, 5, V::OAK_STAIRS());
        }
    }

    // ───────────────────────────── La Ideal ─────────────────────────────

    private static function ideal(BaLot $L): \Generator {
        $g = $L->g;
        $w = $L->w;   // 20
        $d = $L->d;   // 17
        $n = 3;
        $cream = V::SMOOTH_SANDSTONE();
        yield from self::shell($L, $n, [$cream, V::CUT_SANDSTONE(), V::GLASS_PANE(), V::POLISHED_DIORITE(), DyeColor::BROWN], true);
        yield from self::door($L, 3);
        yield from $L->air(0, $g + 1, 6, 0, $g + 3, 8);                                         // entrada por Suipacha
        // columnas de la fachada y vitraux arriba de las vidrieras
        for ($u = 0; $u <= $w; $u++) {
            if ($u % 3 === 0) {
                yield from $L->box($u, $g + 1, -1, $u, $g + 4, -1, V::QUARTZ_PILLAR());
            } else {
                yield $L->at($u, $g + 3, 0, BaKit::pane($u % 2 === 0 ? DyeColor::YELLOW : DyeColor::ORANGE));
            }
        }
        yield from $L->air($L->uMid() - 1, $g + 1, -1, $L->uMid() + 1, $g + 3, -1);
        // marquesina de hierro y vidrio sobre la puerta
        yield from $L->box($L->uMid() - 3, $g + 5, -1, $L->uMid() + 3, $g + 5, -3, V::GLASS());
        yield from $L->box($L->uMid() - 3, $g + 4, -3, $L->uMid() + 3, $g + 4, -3, V::IRON_BARS());
        // ático con el nombre
        yield from $L->box(0, $g + 16, 0, $w, $g + 21, 0, $cream);
        yield from $L->centeredText("IDEAL", $g + 16, 0, V::GOLD());
        yield from $L->box(0, $g + 22, 0, $w, $g + 22, 0, V::CUT_SANDSTONE());
        // planta baja: damero de mármol
        for ($u = 1; $u < $w; $u++) {
            for ($v = 1; $v < $d; $v++) {
                yield $L->at($u, $g, $v, ($u + $v) % 2 === 0 ? V::POLISHED_DIORITE() : V::POLISHED_BLACKSTONE());
            }
        }
        // columnas, lámparas de bronce y vitral en el techo
        foreach ([5, 15] as $u) {
            foreach ([5, 10] as $v) {
                yield from $L->box($u, $g + 1, $v, $u, $g + 4, $v, V::QUARTZ_PILLAR());
            }
        }
        $vitral = [DyeColor::YELLOW, DyeColor::ORANGE, DyeColor::LIGHT_BLUE, DyeColor::LIME];
        for ($u = 7; $u <= 13; $u++) {
            for ($v = 4; $v <= 10; $v++) {
                $edge = $u === 7 || $u === 13 || $v === 4 || $v === 10;
                yield $L->at($u, $g + 5, $v, $edge ? V::GOLD() : BaKit::glass($vitral[($u * 3 + $v) % 4]));
            }
        }
        foreach ([[3, 3], [17, 3], [3, 12], [17, 12], [10, 2]] as [$u, $v]) {
            yield $L->at($u, $g + 4, $v, V::CHAIN());
            yield $L->at($u, $g + 3, $v, BaKit::hanging());
        }
        // mesas de mármol con sillas de madera curvada
        foreach ([[3, 3], [3, 7], [8, 3], [8, 7], [12, 3], [12, 7], [17, 7], [17, 10], [8, 11], [12, 11]] as [$u, $v]) {
            yield from self::tableSet($L, $u, $g + 1, $v, V::DARK_OAK_STAIRS());
            yield $L->at($u, $g + 2, $v, V::POLISHED_DIORITE_SLAB());
        }
        // mostrador de confitería con tortas, vitrina y cafetera
        yield from $L->box(6, $g + 1, 14, 17, $g + 1, 14, V::SMOOTH_QUARTZ());
        for ($u = 6; $u <= 17; $u++) {
            yield $L->at($u, $g + 2, 14, $u % 2 === 0 ? V::CAKE() : BaKit::carpet(DyeColor::BROWN));
            yield $L->at($u, $g + 2, 13, V::GLASS_PANE());
        }
        yield from $L->box(6, $g + 1, 16, 17, $g + 1, 16, V::DARK_OAK_PLANKS());
        yield $L->at(8, $g + 2, 16, V::BREWING_STAND());
        yield $L->at(12, $g + 2, 16, V::BREWING_STAND());
        yield from $L->box(6, $g + 3, 16, 17, $g + 4, 16, BaKit::pane(DyeColor::LIGHT_GRAY));
        // escalera de honor
        yield from self::stairwell($L, 1, 11, $n, V::DARK_OAK_STAIRS(), V::DARK_OAK_PLANKS());
        // primer piso: salón de baile (milonga) con pista de parquet, escenario para la orquesta y arañas
        $f = $g + 5;
        for ($u = 5; $u <= 16; $u++) {
            for ($v = 2; $v <= 11; $v++) {
                if ($u >= 7 && $u <= 13 && $v >= 4 && $v <= 10) {
                    continue;
                }
                yield $L->at($u, $f, $v, ($u + $v) % 2 === 0 ? V::OAK_PLANKS() : V::BIRCH_PLANKS());
            }
        }
        yield from $L->box(7, $f + 1, 13, 15, $f + 1, 16, V::SPRUCE_PLANKS());                // escenario
        yield from $L->flight(10, $f + 1, 12, "in", 1, 3, "right", V::SPRUCE_STAIRS(), V::SPRUCE_PLANKS());
        foreach ([8, 10, 12, 14] as $u) {
            yield $L->at($u, $f + 2, 15, V::NOTE_BLOCK());
            yield $L->at($u, $f + 2, 16, $L->stair(V::SPRUCE_STAIRS(), "in"));
        }
        yield $L->at(14, $f + 2, 14, V::JUKEBOX());
        foreach ([[10, 6], [10, 9]] as [$u, $v]) {
            yield $L->at($u, $f + 4, $v, V::CHAIN());
            yield $L->at($u, $f + 3, $v, V::GLOWSTONE());
        }
        foreach ([3, 6, 9] as $v) {
            yield from self::tableSet($L, 18, $f + 1, $v, V::DARK_OAK_STAIRS());
        }
        foreach ([2, 6] as $v) {
            yield $L->at(5, $f + 1, $v, $L->stair(V::CRIMSON_STAIRS(), "left"));
        }
        // segundo piso: salón privado con sillones y cuadros
        $f = $g + 10;
        yield from $L->box(6, $f + 1, 2, $w - 2, $f + 1, 14, BaKit::carpet(DyeColor::RED));
        foreach ([4, 8, 12] as $v) {
            yield $L->at(8, $f + 1, $v, $L->stair(V::CRIMSON_STAIRS(), "left"));
            yield $L->at(9, $f + 1, $v, $L->stair(V::CRIMSON_STAIRS(), "left"));
            yield from self::at($L, BaKit::table(0, $f + 1, 0), 12, $v);
        }
        yield from BaKit::painting(fn(int $a, int $b) => $L->p(4 + $a, $f + 2 + $b, $d), DyeColor::ORANGE, DyeColor::BROWN, 4, 3);
        yield from BaKit::painting(fn(int $a, int $b) => $L->p(12 + $a, $f + 2 + $b, $d), DyeColor::BLUE, DyeColor::WHITE, 4, 3);
    }

    // ───────────────────────────── teatros ─────────────────────────────

    /** Paleta por teatro: [fachada, moldura, acento, butaca, alfombra, letras, cartel, pisos de torre] */
    private static function theaterStyle(string $key): array {
        return match ($key) {
            "rex" => [V::SMOOTH_QUARTZ(), BaKit::concrete(DyeColor::WHITE), BaKit::concrete(DyeColor::RED), V::CRIMSON_STAIRS(), DyeColor::RED, V::GLOWSTONE(), "GRAN REX", 0],
            "sanmartin" => [BaKit::pane(DyeColor::LIGHT_BLUE), BaKit::concrete(DyeColor::GRAY), BaKit::concrete(DyeColor::BLUE), V::WARPED_STAIRS(), DyeColor::BLUE, V::SEA_LANTERN(), "SAN MARTIN", 5],
            "opera" => [V::SMOOTH_QUARTZ(), V::QUARTZ_PILLAR(), V::GOLD(), V::CRIMSON_STAIRS(), DyeColor::RED, V::GLOWSTONE(), "OPERA", 0],
            "astral" => [V::CUT_SANDSTONE(), V::SMOOTH_SANDSTONE(), BaKit::concrete(DyeColor::ORANGE), V::CRIMSON_STAIRS(), DyeColor::PURPLE, V::GLOWSTONE(), "ASTRAL", 0],
            default => [V::POLISHED_DIORITE(), V::QUARTZ_PILLAR(), BaKit::concrete(DyeColor::GREEN), V::CRIMSON_STAIRS(), DyeColor::GREEN, V::GLOWSTONE(), "LOLA", 0],
        };
    }

    /** Marquesina iluminada que sale sobre la vereda, con el nombre en letras de luz. */
    private static function marquee(BaLot $L, string $text, Block $letters, Block $accent): \Generator {
        $g = $L->g;
        for ($u = 1; $u < $L->w; $u++) {
            for ($v = -3; $v <= -1; $v++) {
                yield $L->at($u, $g + 5, $v, ($v === -2 && $u % 3 === 0) ? V::SEA_LANTERN() : BaKit::concrete(DyeColor::BLACK));
            }
            for ($y = $g + 6; $y <= $g + 12; $y++) {
                $b = BaKit::concrete(DyeColor::BLACK);
                if ($y === $g + 6 || $y === $g + 12) {
                    $b = $u % 2 === 0 ? V::SEA_LANTERN() : $accent;
                }
                yield $L->at($u, $y, -3, $b);
            }
        }
        yield from $L->centeredText($text, $g + 7, -3, $letters);
    }

    /** Teatro profundo (vereda sur): foyer, pullman, platea y escenario a lo largo de v. */
    private static function teatro(BaLot $L, string $key): \Generator {
        [$facade, $trim, $accent, $seat, $carpet, $letters, $text, $tower] = self::theaterStyle($key);
        $g = $L->g;
        $w = $L->w;
        $d = $L->d;   // 29
        $top = $g + 17;
        $red = BaKit::carpet($carpet);
        // cáscara
        for ($u = 0; $u <= $w; $u++) {
            for ($v = 0; $v <= $d; $v++) {
                $outer = $u === 0 || $u === $w || $v === 0 || $v === $d;
                yield $L->at($u, $g, $v, $outer ? $trim : V::POLISHED_ANDESITE());
                yield $L->at($u, $top, $v, $outer ? $trim : V::SMOOTH_STONE());
                if ($outer) {
                    for ($y = $g + 1; $y < $top; $y++) {
                        $b = $v === 0 ? $facade : $trim;
                        if ($v === 0 && ($u % 5 === 0)) {
                            $b = $trim;
                        }
                        yield $L->at($u, $y, $v, $b);
                    }
                    yield $L->at($u, $top + 1, $v, $trim);
                }
            }
        }
        // ventanal alto en el centro de la fachada
        for ($u = $L->uMid() - 4; $u <= $L->uMid() + 4; $u++) {
            for ($y = $g + 13; $y <= $top - 1; $y++) {
                yield $L->at($u, $y, 0, $u % 3 === 0 ? $trim : V::GLASS_PANE());
            }
        }
        // puertas de vidrio del hall
        yield from $L->air($L->uMid() - 4, $g + 1, 0, $L->uMid() + 4, $g + 3, 0);
        for ($u = $L->uMid() - 4; $u <= $L->uMid() + 4; $u++) {
            yield $L->at($u, $g + 4, 0, V::GLASS());
        }
        yield from self::marquee($L, $text, $letters, $accent);
        // hall: piso de mármol, boletería, candy y escalera al pullman
        for ($u = 1; $u < $w; $u++) {
            for ($v = 1; $v <= 7; $v++) {
                yield $L->at($u, $g, $v, ($u + $v) % 2 === 0 ? V::POLISHED_DIORITE() : V::SMOOTH_QUARTZ());
            }
        }
        yield from $L->box(4, $g + 1, 1, 7, $g + 3, 2, V::DARK_OAK_PLANKS());               // boletería
        yield from $L->box(5, $g + 2, 2, 6, $g + 2, 2, V::GLASS_PANE());
        yield from $L->box($w - 8, $g + 1, 2, $w - 4, $g + 1, 2, V::SMOOTH_QUARTZ());        // candy bar
        yield $L->at($w - 7, $g + 2, 2, V::CAKE());
        yield $L->at($w - 5, $g + 2, 2, V::CAKE());
        yield from self::posters($L, $g, $carpet);
        // pared entre el hall y la sala, con dos puertas
        for ($u = 1; $u < $w; $u++) {
            for ($y = $g + 1; $y <= $g + 4; $y++) {
                yield $L->at($u, $y, 7, $trim);
            }
        }
        foreach ([$L->uMid() - 6, $L->uMid() + 4] as $u0) {
            yield from $L->air($u0, $g + 1, 7, $u0 + 2, $g + 3, 7);
        }
        // planta alta: foyer de arriba y pullman sobre el fondo de la sala, con pasillos entre las filas
        yield from $L->box(1, $g + 5, 1, $w - 1, $g + 5, 13, V::DARK_OAK_PLANKS());
        yield from $L->box(1, $g + 6, 1, $w - 1, $g + 6, 7, $red);
        for ($u = 1; $u < $w; $u++) {
            $aisle = $u <= 2 || $u >= $w - 2 || abs($u - $L->uMid()) <= 1;
            for ($v = 8; $v <= 13; $v++) {
                yield $L->at($u, $g + 6, $v, ($v % 2 === 1 && !$aisle) ? $L->stair($seat, "out") : $red);
            }
            yield $L->at($u, $g + 6, 14, ($u % 2 === 0) ? V::GOLD() : V::DARK_OAK_FENCE());   // baranda del pullman
        }
        yield from $L->box(1, $g + 5, 14, $w - 1, $g + 5, 14, $accent);
        yield from $L->flight(1, $g + 1, 2, "in", 5, 2, "right", V::QUARTZ_STAIRS(), V::SMOOTH_QUARTZ());
        yield from $L->flight($w - 2, $g + 1, 2, "in", 5, 2, "left", V::QUARTZ_STAIRS(), V::SMOOTH_QUARTZ());
        // platea: butacas con pasillos
        for ($v = 8; $v <= 20; $v++) {
            for ($u = 1; $u < $w; $u++) {
                $aisle = $u <= 2 || $u >= $w - 2 || abs($u - $L->uMid()) <= 1;
                if ($aisle || $v % 2 === 0) {
                    yield $L->at($u, $g + 1, $v, $red);
                } else {
                    yield $L->at($u, $g + 1, $v, $L->stair($seat, "out"));
                }
            }
        }
        // paredes de la sala con palcos laterales y apliques de luz
        for ($v = 9; $v <= 21; $v++) {
            foreach ([0, $w] as $u) {
                foreach ([$g + 4, $g + 10] as $y) {
                    if ($v % 3 === 0) {
                        yield $L->at($u, $y, $v, V::SEA_LANTERN());
                    }
                }
                if ($v >= 15 && $v <= 20) {
                    yield $L->at($u, $g + 8, $v, $accent);
                }
            }
        }
        foreach ([[1, "right"], [$w - 1, "left"]] as [$u, $side]) {
            for ($v = 15; $v <= 20; $v++) {
                yield $L->at($u, $g + 8, $v, V::DARK_OAK_PLANKS());                        // balconcito decorativo
                yield $L->at($u, $g + 9, $v, V::DARK_OAK_FENCE());
            }
        }
        // escenario con boca, telón, candilejas, luces colgadas y decorado
        yield from $L->box(1, $g + 1, 22, $w - 1, $g + 2, $d - 1, V::SPRUCE_PLANKS());
        for ($u = 3; $u <= $w - 3; $u += 3) {
            yield $L->at($u, $g + 2, 22, V::SEA_LANTERN());
        }
        foreach ([1, $w - 2] as $u) {
            yield from $L->flight($u, $g + 1, 20, "in", 2, 2, "right", V::SPRUCE_STAIRS(), V::SPRUCE_PLANKS());
        }
        for ($u = 1; $u < $w; $u++) {
            for ($y = $g + 3; $y < $top; $y++) {
                $side = $u <= 3 || $u >= $w - 3;
                if ($side || $y >= $g + 13) {
                    yield $L->at($u, $y, 23, $y === $g + 13 ? $accent : $trim);
                } elseif ($y >= $g + 10) {
                    yield $L->at($u, $y, 24, BaKit::wool($carpet));                     // telón recogido
                }
            }
            if ($u > 3 && $u < $w - 3) {
                foreach ([$g + 3, $g + 4, $g + 5, $g + 6, $g + 7, $g + 8, $g + 9] as $y) {
                    if ($u <= 6 || $u >= $w - 6) {
                        yield $L->at($u, $y, 24, BaKit::wool($carpet));                 // patas del telón
                    }
                }
            }
        }
        for ($u = 4; $u <= $w - 4; $u++) {
            for ($y = $g + 3; $y <= $g + 12; $y++) {
                $sky = $y >= $g + 8;
                yield $L->at($u, $y, $d - 2, BaKit::wool($sky ? DyeColor::LIGHT_BLUE : ($u % 7 < 3 ? DyeColor::GREEN : DyeColor::LIME)));
            }
        }
        yield from $L->air(2, $g + 3, $d - 2, 3, $g + 5, $d - 2);
        yield from $L->air($w - 3, $g + 3, $d - 2, $w - 2, $g + 5, $d - 2);
        foreach ([$L->uMid() - 6, $L->uMid(), $L->uMid() + 6] as $u) {
            for ($y = $g + 13; $y < $top; $y++) {
                yield $L->at($u, $y, 25, V::CHAIN());
            }
            yield $L->at($u, $g + 12, 25, BaKit::hanging());
        }
        // araña central y luces del techo de la sala
        $c = $L->uMid();
        for ($y = $g + 14; $y < $top; $y++) {
            yield $L->at($c, $y, 17, V::CHAIN());
        }
        yield from $L->box($c - 1, $g + 13, 16, $c + 1, $g + 13, 18, V::GLOWSTONE());
        yield $L->at($c, $g + 12, 17, V::GLOWSTONE());
        for ($u = 3; $u < $w - 2; $u += 5) {
            foreach ([10, 20] as $v) {
                yield $L->at($u, $top, $v, V::SEA_LANTERN());
            }
        }
        // camarines detrás del escenario (fila del fondo, por los costados)
        yield $L->at(2, $g + 3, $d - 1, V::LECTERN());
        yield $L->at($w - 2, $g + 3, $d - 1, V::BARREL());
        // torre de oficinas y salas de exposición (San Martín)
        yield from $L->box(1, $g + 10, 1, $w - 1, $g + 10, 7, V::SMOOTH_STONE());
        for ($u = 3; $u < $w - 2; $u += 4) {
            yield $L->at($u, $g + 10, 4, V::SEA_LANTERN());
        }
        // luces del hall
        foreach ([[$L->uMid(), 4], [$L->uMid() - 6, 4], [$L->uMid() + 6, 4]] as [$u, $v]) {
            yield $L->at($u, $g + 4, $v, BaKit::hanging());
        }
        if ($tower > 0) {
            yield from self::tower($L, $tower, $trim);
        }
    }

    /** Afiches de las obras en las paredes del hall. */
    private static function posters(BaLot $L, int $g, DyeColor $main): \Generator {
        $pairs = [[$main, DyeColor::BLACK], [DyeColor::YELLOW, DyeColor::BLUE], [DyeColor::WHITE, DyeColor::RED]];
        foreach ([0, $L->w] as $u) {
            foreach ([2, 5] as $i => $v) {
                [$a, $b] = $pairs[$i % 3];
                for ($y = $g + 2; $y <= $g + 3; $y++) {
                    yield $L->at($u, $y, $v, BaKit::wool($a));
                    yield $L->at($u, $y, $v + 1, BaKit::wool($b));
                }
            }
        }
    }

    /** Torre de vidrio arriba del hall (como el San Martín): pisos de oficinas y salas, terraza mirador. */
    private static function tower(BaLot $L, int $floors, Block $trim): \Generator {
        $g = $L->g;
        $w = $L->w;
        $base = $g + 10;                       // techo del foyer de arriba = piso 1 de la torre
        $roof = $base + 5 * $floors;
        yield from $L->air(1, $base + 1, 1, $w - 1, $roof - 1, 7);
        for ($u = 0; $u <= $w; $u++) {
            for ($v = 0; $v <= 8; $v++) {
                $outer = $u === 0 || $u === $w || $v === 0 || $v === 8;
                for ($k = 0; $k <= $floors; $k++) {
                    yield $L->at($u, $base + 5 * $k, $v, $outer ? $trim : V::SMOOTH_STONE());
                }
                if (!$outer) {
                    continue;
                }
                for ($y = $base + 1; $y < $roof; $y++) {
                    yield $L->at($u, $y, $v, ($y - $base) % 5 === 0 || $u % 4 === 0 ? $trim : BaKit::pane(DyeColor::LIGHT_BLUE));
                }
                yield $L->at($u, $roof + 1, $v, V::IRON_BARS());
            }
        }
        // escalera que sube desde el foyer de arriba hasta la terraza
        $u0 = $w - 6;
        for ($k = 0; $k <= $floors; $k++) {
            $y = $g + 6 + 5 * $k;
            if ($k % 2 === 0) {
                yield from $L->flight($u0, $y, 2, "in", 5, 2, "right", V::POLISHED_ANDESITE_STAIRS(), V::POLISHED_ANDESITE());
            } else {
                yield from $L->flight($u0 + 2, $y, 6, "out", 5, 2, "right", V::POLISHED_ANDESITE_STAIRS(), V::POLISHED_ANDESITE());
            }
        }
        // cada piso: sala de fotos, oficinas o biblioteca
        for ($k = 1; $k <= $floors; $k++) {
            $f = $base + 5 * ($k - 1);
            $kind = $k % 3;
            for ($u = 3; $u <= $w - 9; $u += 5) {
                if ($kind === 0) {
                    yield from BaKit::painting(fn(int $a, int $b) => $L->p($u + $a, $f + 2 + $b, 8), DyeColor::GRAY, DyeColor::WHITE, 3, 2);
                } elseif ($kind === 1) {
                    yield from self::at($L, BaKit::table(0, $f + 1, 0), $u, 4);
                    yield $L->at($u - 1, $f + 1, 4, $L->stair(V::OAK_STAIRS(), "left"));
                } else {
                    yield from $L->box($u, $f + 1, 6, $u + 2, $f + 3, 6, V::BOOKSHELF());
                }
            }
        }
        // mirador
        for ($u = 2; $u <= $w - 2; $u += 6) {
            yield from BaKit::bench($L->x($u), $roof + 1, $L->z(4), true, $L->dir("in"));
        }
    }

    /** Teatro ancho (vereda norte, 17 de fondo): hall adelante, sala de costado con el escenario a la derecha. */
    private static function teatroAncho(BaLot $L, string $key): \Generator {
        [$facade, $trim, $accent, $seat, $carpet, $letters, $text] = self::theaterStyle($key);
        $g = $L->g;
        $w = $L->w;
        $d = $L->d;   // 17
        $top = $g + 15;
        $red = BaKit::carpet($carpet);
        for ($u = 0; $u <= $w; $u++) {
            for ($v = 0; $v <= $d; $v++) {
                $outer = $u === 0 || $u === $w || $v === 0 || $v === $d;
                yield $L->at($u, $g, $v, $outer ? $trim : V::POLISHED_ANDESITE());
                yield $L->at($u, $top, $v, $outer ? $trim : V::SMOOTH_STONE());
                if ($outer) {
                    for ($y = $g + 1; $y < $top; $y++) {
                        $b = $v === 0 ? (($u % 4 === 0) ? $trim : $facade) : $trim;
                        yield $L->at($u, $y, $v, $b);
                    }
                    yield $L->at($u, $top + 1, $v, $trim);
                }
            }
        }
        // remate art decó escalonado en el centro
        $c = $L->uMid();
        for ($i = -3; $i <= 3; $i++) {
            for ($y = $top + 1; $y <= $top + 4 - abs($i); $y++) {
                yield $L->at($c + $i, $y, 0, $i === 0 ? $accent : $trim);
            }
        }
        yield $L->at($c, $top + 5, 0, V::SEA_LANTERN());
        // ventanas altas
        for ($u = 2; $u < $w - 1; $u++) {
            if ($u % 4 !== 0) {
                for ($y = $g + 13; $y <= $g + 14; $y++) {
                    yield $L->at($u, $y, 0, V::GLASS_PANE());
                }
            }
        }
        yield from $L->air($c - 3, $g + 1, 0, $c + 3, $g + 3, 0);
        yield from self::marquee($L, $text, $letters, $accent);
        // hall
        for ($u = 1; $u < $w; $u++) {
            for ($v = 1; $v <= 5; $v++) {
                yield $L->at($u, $g, $v, ($u + $v) % 2 === 0 ? V::POLISHED_DIORITE() : V::SMOOTH_QUARTZ());
            }
        }
        yield from $L->box(3, $g + 1, 1, 6, $g + 3, 2, V::DARK_OAK_PLANKS());
        yield from $L->box(4, $g + 2, 2, 5, $g + 2, 2, V::GLASS_PANE());
        yield from $L->box($w - 6, $g + 1, 2, $w - 3, $g + 1, 2, V::SMOOTH_QUARTZ());
        yield $L->at($w - 5, $g + 2, 2, V::CAKE());
        yield from self::posters($L, $g, $carpet);
        // pared hall/sala con puerta y escalera al pullman
        for ($u = 1; $u < $w; $u++) {
            for ($y = $g + 1; $y < $top; $y++) {
                yield $L->at($u, $y, 6, $trim);
            }
        }
        yield from $L->air($c - 1, $g + 1, 6, $c + 3, $g + 3, 6);
        yield from $L->box(1, $g + 5, 1, $w - 1, $g + 5, 5, V::DARK_OAK_PLANKS());
        yield from $L->box(1, $g + 6, 1, $w - 1, $g + 6, 5, $red);
        yield from $L->flight($w - 3, $g + 1, 1, "in", 5, 2, "right", V::QUARTZ_STAIRS(), V::SMOOTH_QUARTZ());
        yield from $L->air(3, $g + 6, 6, 5, $g + 8, 6);
        // sala: escenario a la derecha (u alto), butacas mirando hacia allá
        $stage = $w - 7;
        for ($u = 1; $u < $stage; $u++) {
            for ($v = 7; $v < $d; $v++) {
                $aisle = $v === 7 || $v >= $d - 1 || $v === 12;
                if ($aisle || $u % 2 === 0) {
                    yield $L->at($u, $g + 1, $v, $red);
                } else {
                    yield $L->at($u, $g + 1, $v, $L->stair($seat, "left"));
                }
            }
        }
        // pullman sobre el fondo de la sala (u bajo), escalonado
        yield from $L->box(1, $g + 5, 7, 6, $g + 5, $d - 1, V::DARK_OAK_PLANKS());
        for ($v = 7; $v < $d; $v++) {
            $aisle = $v === 7 || $v === 12 || $v >= $d - 1;
            yield $L->at(1, $g + 6, $v, V::DARK_OAK_PLANKS());
            yield $L->at(1, $g + 7, $v, $aisle ? $red : $L->stair($seat, "left"));
            yield $L->at(2, $g + 6, $v, V::DARK_OAK_PLANKS());
            yield $L->at(3, $g + 6, $v, $aisle ? $red : $L->stair($seat, "left"));
            yield $L->at(5, $g + 6, $v, $aisle ? $red : $L->stair($seat, "left"));
            yield $L->at(7, $g + 6, $v, ($v % 2 === 0) ? V::GOLD() : V::DARK_OAK_FENCE());
            yield $L->at(7, $g + 5, $v, $accent);
        }
        yield from $L->air(1, $g + 6, 6, 2, $g + 8, 6);
        // escenario
        yield from $L->box($stage, $g + 1, 7, $w - 1, $g + 2, $d - 1, V::SPRUCE_PLANKS());
        for ($v = 8; $v < $d; $v += 3) {
            yield $L->at($stage, $g + 2, $v, V::SEA_LANTERN());
        }
        yield from $L->flight($stage - 2, $g + 1, 7, "right", 2, 1, "in", V::SPRUCE_STAIRS(), V::SPRUCE_PLANKS());
        yield from $L->flight($stage - 2, $g + 1, $d - 1, "right", 2, 1, "in", V::SPRUCE_STAIRS(), V::SPRUCE_PLANKS());
        for ($v = 7; $v < $d; $v++) {
            for ($y = $g + 3; $y < $top; $y++) {
                $side = $v <= 8 || $v >= $d - 2;
                if ($side || $y >= $g + 11) {
                    yield $L->at($stage + 1, $y, $v, $y === $g + 11 ? $accent : $trim);
                } elseif ($y >= $g + 9 || $v <= 10 || $v >= $d - 4) {
                    yield $L->at($stage + 2, $y, $v, BaKit::wool($carpet));
                }
            }
            for ($y = $g + 3; $y <= $g + 10; $y++) {
                yield $L->at($w - 1, $y, $v, BaKit::wool($y >= $g + 7 ? DyeColor::BLACK : DyeColor::GRAY));
            }
        }
        yield from $L->air($stage + 1, $g + 3, 9, $stage + 1, $g + 10, $d - 3);
        for ($v = 9; $v <= $d - 3; $v += 3) {
            yield $L->at($w - 3, $g + 13, $v, V::CHAIN());
            yield $L->at($w - 3, $g + 12, $v, BaKit::hanging());
        }
        // araña y luces
        for ($y = $g + 12; $y < $top; $y++) {
            yield $L->at(intdiv($stage, 2), $y, 12, V::CHAIN());
        }
        yield $L->at(intdiv($stage, 2), $g + 11, 12, V::GLOWSTONE());
        foreach ([[$c, 3], [$c - 6, 3], [$c + 6, 3]] as [$u, $v]) {
            yield $L->at($u, $g + 4, $v, BaKit::hanging());
        }
        for ($u = 3; $u < $stage; $u += 4) {
            foreach ([9, 15] as $v) {
                yield $L->at($u, $top, $v, V::SEA_LANTERN());
            }
        }
    }

    // ───────────────────────────── Paseo La Plaza ─────────────────────────────

    private static function paseo(BaLot $L): \Generator {
        $g = $L->g;
        $w = $L->w;   // 25
        $d = $L->d;   // 29
        $brick = V::BRICKS();
        // pórtico de entrada y patio con árboles, fuente y mesas
        for ($u = 0; $u <= $w; $u++) {
            for ($v = 0; $v <= $d; $v++) {
                yield $L->at($u, $g, $v, ($u + $v) % 3 === 0 ? V::BRICKS() : V::POLISHED_GRANITE());
            }
        }
        foreach ([0, $w] as $u) {
            yield from $L->box($u, $g + 1, 0, $u, $g + 8, $d, $brick);
        }
        yield from $L->box(0, $g + 1, $d, $w, $g + 8, $d, $brick);
        yield from $L->box(0, $g + 6, 0, $w, $g + 9, 0, $brick);
        yield from $L->box(1, $g + 1, 0, 8, $g + 5, 0, $brick);
        yield from $L->box($w - 8, $g + 1, 0, $w - 1, $g + 5, 0, $brick);
        yield from $L->centeredText("PASEO", $g + 6, -1, V::GLOWSTONE());
        // dos salas chicas a los costados del fondo
        foreach ([[1, 9], [$w - 9, $w - 1]] as [$a, $b]) {
            yield from $L->box($a, $g + 1, 18, $b, $g + 6, $d - 1, $brick);
            yield from $L->air($a + 1, $g + 1, 19, $b - 1, $g + 5, $d - 2);
            yield from $L->box($a, $g + 6, 18, $b, $g + 6, $d - 1, V::SPRUCE_PLANKS());
            yield from $L->air(intdiv($a + $b, 2) - 1, $g + 1, 18, intdiv($a + $b, 2) + 1, $g + 3, 18);
            yield from $L->box($a + 1, $g + 1, $d - 3, $b - 1, $g + 1, $d - 2, V::SPRUCE_PLANKS());
            for ($v = 20; $v <= $d - 5; $v += 2) {
                for ($u = $a + 1; $u <= $b - 1; $u++) {
                    yield $L->at($u, $g + 1, $v, $u === intdiv($a + $b, 2) ? BaKit::carpet(DyeColor::RED) : $L->stair(V::CRIMSON_STAIRS(), "out"));
                }
            }
            yield $L->at(intdiv($a + $b, 2), $g + 5, 23, V::GLOWSTONE());
            yield from BaKit::painting(fn(int $x, int $y) => $L->p($a + 2 + $x, $g + 3 + $y, $d - 1), DyeColor::PURPLE, DyeColor::BLACK, 5, 2);
        }
        // café del pasaje
        yield from $L->box(11, $g + 1, $d - 2, 14, $g + 1, $d - 2, V::DARK_OAK_PLANKS());
        yield $L->at(12, $g + 2, $d - 2, V::BREWING_STAND());
        foreach ([[6, 8], [19, 8], [6, 13], [19, 13]] as [$u, $v]) {
            yield from self::tableSet($L, $u, $g + 1, $v, V::DARK_OAK_STAIRS());
        }
        // fuente y árboles
        yield from $L->box(11, $g + 1, 10, 14, $g + 1, 13, V::POLISHED_ANDESITE());
        yield from $L->box(12, $g + 1, 11, 13, $g + 1, 12, V::WATER());
        yield from $L->box(12, $g, 11, 13, $g, 12, V::POLISHED_ANDESITE());
        foreach ([[3, 3], [$w - 3, 3], [3, 16], [$w - 3, 16]] as [$u, $v]) {
            yield from self::at($L, BaKit::jacaranda(0, $g + 1, 0), $u, $v);
        }
        foreach ([5, 20] as $u) {
            foreach ([4, 15] as $v) {
                yield from self::at($L, BaKit::streetLamp(0, $g + 1, 0), $u, $v);
            }
        }
    }
}
