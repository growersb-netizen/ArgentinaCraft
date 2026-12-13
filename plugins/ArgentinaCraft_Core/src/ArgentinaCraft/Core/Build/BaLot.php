<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\math\Facing;

/**
 * Un terreno sobre la calle Corrientes, en coordenadas propias:
 *  u = a lo largo de la calle (crece hacia la derecha de quien mira el frente desde la calle),
 *  v = hacia adentro desde la línea de fachada (v = 0 es la fachada, v < 0 la vereda),
 *  y = altura de verdad.
 * Así el mismo edificio sirve de los dos lados de la calle y los textos se leen bien desde la vereda.
 */
final class BaLot {

    /** Fachada de la vereda norte y de la vereda sur. */
    public const FRONT_NORTH = 101;
    public const FRONT_SOUTH = 113;

    public readonly int $w;
    public readonly int $d;

    public function __construct(public readonly int $x1, public readonly int $x2, public readonly bool $north, public readonly int $g) {
        $this->w = $x2 - $x1;
        $this->d = $north ? 17 : 29;
    }

    public function x(int $u): int { return $this->north ? $this->x1 + $u : $this->x2 - $u; }
    public function z(int $v): int { return $this->north ? self::FRONT_NORTH - $v : self::FRONT_SOUTH + $v; }

    /** @return array{int,int,int,Block} */
    public function at(int $u, int $y, int $v, Block $b): array { return [$this->x($u), $y, $this->z($v), $b]; }

    /** @return array{int,int,int} */
    public function p(int $u, int $y, int $v): array { return [$this->x($u), $y, $this->z($v)]; }

    public function box(int $u1, int $y1, int $v1, int $u2, int $y2, int $v2, Block $b): \Generator {
        for ($u = min($u1, $u2); $u <= max($u1, $u2); $u++) {
            for ($v = min($v1, $v2); $v <= max($v1, $v2); $v++) {
                for ($y = min($y1, $y2); $y <= max($y1, $y2); $y++) {
                    yield [$this->x($u), $y, $this->z($v), $b];
                }
            }
        }
    }

    public function air(int $u1, int $y1, int $v1, int $u2, int $y2, int $v2): \Generator {
        yield from $this->box($u1, $y1, $v1, $u2, $y2, $v2, V::AIR());
    }

    /** Dirección local: right (+u), left (−u), in (+v, hacia el fondo), out (−v, hacia la calle). */
    public function dir(string $d): int {
        return match ($d) {
            "right" => $this->north ? Facing::EAST : Facing::WEST,
            "left" => $this->north ? Facing::WEST : Facing::EAST,
            "in" => $this->north ? Facing::NORTH : Facing::SOUTH,
            default => $this->north ? Facing::SOUTH : Facing::NORTH,
        };
    }

    /** Escalón con su lado alto (respaldo) hacia $d. */
    public function stair(Block $stairs, string $d, bool $upside = false): Block {
        return BaKit::stair(clone $stairs, $this->dir($d), $upside);
    }

    /** Escalera que sube hacia $d, de ancho $w hacia $side. */
    public function flight(int $u, int $y, int $v, string $d, int $n, int $w, string $side, Block $stairs, Block $solid): \Generator {
        [$du, $dv] = self::vec($d);
        [$su, $sv] = self::vec($side);
        $facing = $this->dir($d);
        for ($k = 0; $k < $n; $k++) {
            for ($i = 0; $i < $w; $i++) {
                $cu = $u + $du * $k + $su * $i;
                $cv = $v + $dv * $k + $sv * $i;
                for ($q = 0; $q < $k; $q++) {
                    yield $this->at($cu, $y + $q, $cv, $solid);
                }
                yield $this->at($cu, $y + $k, $cv, BaKit::stair(clone $stairs, $facing));
                for ($q = 1; $q <= 3; $q++) {
                    yield $this->at($cu, $y + $k + $q, $cv, V::AIR());
                }
            }
        }
    }

    /** @return array{int,int} */
    public static function vec(string $d): array {
        return match ($d) { "right" => [1, 0], "left" => [-1, 0], "in" => [0, 1], default => [0, -1] };
    }

    /** Texto de bloques en el plano v, legible desde la calle, empezando en la columna u0. */
    public function text(string $text, int $u0, int $y0, int $v, Block $b): \Generator {
        foreach (BaFont::cells($text) as [$c, $r]) {
            yield $this->at($u0 + $c, $y0 + $r, $v, $b);
        }
    }

    /** Texto centrado en el ancho del terreno. */
    public function centeredText(string $text, int $y0, int $v, Block $b): \Generator {
        yield from $this->text($text, intdiv($this->w - BaFont::width($text), 2), $y0, $v, $b);
    }

    /** Pared de la fachada (v = 0) a lo ancho, con sus pisos. */
    public function uMid(): int { return intdiv($this->w, 2); }
}
