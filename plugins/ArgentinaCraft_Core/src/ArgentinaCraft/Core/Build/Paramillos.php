<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\utils\MobHeadType;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\VanillaItems;
use pocketmine\math\Axis;
use pocketmine\math\Facing;

/**
 * Las Minas de Paramillos: la mazmorra de Mendoza, adentro del Aconcagua (las de verdad están en Uspallata,
 * de donde se sacaba plata, plomo y cobre). Se entra por un socavón en la cara este de la montaña.
 *
 * Siete salas: la Bocamina (segura, el Minero Viejo te equipa) → el Socavón (mineros perdidos) → la Galería
 * Helada (esqueletos y calaveras que tiran flechas) → la Cueva de los Cristales (arañas) → el Lago Subterráneo
 * (seguro, te curás) → la Caverna del Gigante (jefe final) → la Veta de Plata (el tesoro).
 *
 * Coordenadas: x crece al este, z al sur. El piso de las salas es el nivel del pasto ($g).
 */
final class Paramillos extends DungeonPlan {

    public const WORLD = "mendoza";
    public const META = MendozaCiudad::META;
    public const BOUNDS = [-78, -72, -16, -1];

    public const KEY = "paramillos";
    public const NAME = "las Minas de Paramillos";
    public const ENTRY_ROOM = "bocamina";
    public const FIRST_FIGHT = "socavon";
    public const BOSS_ROOM = "gigante";
    public const BOSS = "el Gigante de las Nieves";
    public const BOSS_SHORT = "al Gigante";
    public const BOSS_RISE = "¡El Gigante de las Nieves se despertó! Cae nieve del techo.";
    public const GUARDS_CALL = "¡El Gigante llama a los esqueletos helados!";
    public const WIN_TITLE = "¡VENCISTE AL GIGANTE!";
    public const AFTER_WIN = "Pasá a la Veta de Plata: la empalizada del fondo se abrió.";
    public const BRIEFING = "Adelante hay 4 salas: el Socavón, la Galería Helada, la Cueva de los Cristales y el Gigante de las Nieves. Cada paso se abre cuando vencés a todos.";
    public const TRAP_ROOM = "galeria";
    public const FIRST_PRIZE = 130;
    public const DAILY_PRIZE = 25;
    public const ARMERO_NAME = "El Minero Viejo";

    /** Salas: id => [nombre, x1, z1, x2, z2, alto interior]. */
    public const ROOMS = [
        "bocamina" => ["La Bocamina", -40, -48, -34, -42, 6],
        "socavon" => ["El Socavón", -54, -52, -42, -38, 8],
        "galeria" => ["La Galería Helada", -49, -66, -47, -54, 5],
        "cristales" => ["La Cueva de los Cristales", -64, -68, -51, -57, 8],
        "lago" => ["El Lago Subterráneo", -66, -55, -58, -46, 6],
        "gigante" => ["La Caverna del Gigante", -74, -44, -56, -28, 12],
        "tesoro" => ["La Veta de Plata", -54, -35, -46, -28, 7],
    ];
    public const SAFE = ["bocamina", "lago", "tesoro"];

    /** Pasos: [eje, fila, desde, hasta, sala que hay que ganar (null = siempre abierto)]. Eje "x": pared en x fija. */
    public const DOORS = [
        ["x", -33, -46, -44, null], ["x", -41, -46, -44, null], ["z", -53, -49, -47, "socavon"],
        ["x", -50, -66, -64, "galeria"], ["z", -56, -64, -62, "cristales"], ["z", -45, -63, -61, null],
        ["x", -55, -31, -29, "gigante"],
    ];
    public const DOOR_HEIGHT = 4;

    public const WAVES = [
        "socavon" => [["minero", -52, -49], ["minero", -52, -41], ["minero", -48, -50], ["minero", -48, -40], ["minero", -53, -45]],
        "galeria" => [["hielo", -49, -65], ["hielo", -47, -65]],
        "cristales" => [["arana", -60, -66], ["arana", -55, -66], ["arana", -62, -61], ["aranita", -57, -62], ["aranita", -53, -60], ["aranita", -59, -59]],
        "gigante" => [["gigante", -66, -37]],
    ];
    public const ROYAL_GUARD = [["hielo", -71, -41], ["hielo", -59, -41]];
    public const ARENAS = [
        "socavon" => [-54, -52, -42, -38],
        "galeria" => [-49, -66, -47, -54],
        "cristales" => [-64, -68, -51, -57],
        "gigante" => [-73, -43, -57, -29],
    ];
    /** Calaveras en las paredes de la galería: [x de la calavera, z, hacia dónde tira en x]. */
    public const TRAPS = [[-50, -56, 1], [-46, -58, -1], [-50, -60, 1], [-46, -62, -1]];

    /** Dónde volvés si te ganan (al lado de la salida de la última sala ganada). yaw 90 = mirando al oeste. */
    public const CHECKPOINTS = [
        "bocamina" => [-36, -45, 90], "socavon" => [-48, -51, 180], "galeria" => [-48, -65, 90],
        "cristales" => [-63, -58, 0], "lago" => [-62, -47, 0], "gigante" => [-57, -30, 270], "tesoro" => [-52, -30, 270],
    ];
    public const ARMERO = [-38, -47, 0];

    /** Afuera, frente a la boca de la mina (a donde lleva el cartel «Volver»). */
    public const OUTSIDE = [-20, -45, 90];

    public static function gateBlock(): Block {
        return V::DARK_OAK_FENCE();
    }

    public static function subtitle(string $room, bool $cleared): string {
        return match ($room) {
            "bocamina" => "Hablá con el Minero Viejo para equiparte",
            "socavon" => $cleared ? "Ya lo ganaste" : "¡Los mineros perdidos no te dejan pasar!",
            "galeria" => $cleared ? "Ya la ganaste" : "¡Cuidado con las flechas de las calaveras!",
            "cristales" => $cleared ? "Ya la ganaste" : "¡Cuidado, las arañas saltan!",
            "lago" => "Descansá a la orilla del lago: acá te curás",
            "gigante" => $cleared ? "El Gigante ya cayó" : "El jefe final. ¡Mucha suerte!",
            "tesoro" => "¡Encontraste la veta de plata!",
            default => "",
        };
    }

    public static function prizes(): array {
        $sword = VanillaItems::DIAMOND_SWORD()->setCustomName("§bEspada de los Andes")
            ->setLore(["§7Se la ganaste al Gigante de las Nieves"]);
        $sword->addEnchantment(new EnchantmentInstance(VanillaEnchantments::SHARPNESS(), 4));
        $helmet = VanillaItems::DIAMOND_HELMET()->setCustomName("§bCasco del Andinista");
        $helmet->addEnchantment(new EnchantmentInstance(VanillaEnchantments::PROTECTION(), 3));
        return [["la Espada de los Andes", $sword, false], ["el Casco del Andinista", $helmet, true]];
    }

    public static function floor(int $g): int {
        return $g;
    }

    public static function signs(int $g): array {
        $f = self::floor($g);
        return [
            [-21, $g + 1, -48, "Minas de Paramillos", "Mazmorra: ¿te animás?", ""],
            [-21, $g + 1, -42, "Minas de Paramillos", "Jefe: Gigante de las Nieves", ""],
            [-35, $f + 1, -48, "Volver", "Tocá: salir de la mina", "salida"],
            [-40, $f + 1, -42, "El Socavón", "Mineros perdidos adelante", ""],
            [-59, $f + 1, -55, "Descansá", "Acá te curás", ""],
            [-65, $f + 1, -46, "El Gigante", "¿Estás listo?", ""],
            [-47, $f + 1, -34, "Volver", "Tocá: salir de la mina", "salida"],
            [-47, $f + 1, -28, "Tus récords", "Tocá: ver", "record"],
        ];
    }

    public static function gateCells(int $g, string $room): array {
        $f = self::floor($g);
        $cells = [];
        foreach (self::DOORS as [$axis, $fixed, $a, $b, $gate]) {
            if ($gate !== $room) {
                continue;
            }
            for ($i = $a; $i <= $b; $i++) {
                for ($y = $f + 1; $y <= $f + self::DOOR_HEIGHT; $y++) {
                    $cells[] = $axis === "x" ? [$fixed, $y, $i] : [$i, $y, $fixed];
                }
            }
        }
        return $cells;
    }

    public static function roomAt(int $g, float $x, float $y, float $z): ?string {
        $f = self::floor($g);
        foreach (self::ROOMS as $id => [, $x1, $z1, $x2, $z2, $h]) {
            if ($x >= $x1 && $x < $x2 + 1 && $z >= $z1 && $z < $z2 + 1 && $y >= $f && $y <= $f + $h + 1) {
                return $id;
            }
        }
        return null;
    }

    public static function inZone(int $g, float $x, float $y, float $z): bool {
        $f = self::floor($g);
        return $x >= -76 && $x < -31 && $z >= -70 && $z < -26 && $y >= $f - 1 && $y <= $f + 15;
    }

    // ------------------------------------------------------------------ construcción

    /** @param bool $gatesOpen solo para las pruebas: deja los pasos abiertos. */
    public static function ops(int $g, bool $gatesOpen = false): \Generator {
        $f = self::floor($g);
        yield from self::mouth($g);
        yield from self::bocamina($f);
        yield from self::socavon($f);
        yield from self::galeria($f);
        yield from self::cristales($f);
        yield from self::lago($f);
        yield from self::gigante($f);
        yield from self::tesoro($f);
        yield from self::doors($f, $gatesOpen);
    }

    private static function h(int $x, int $y, int $z): int {
        return crc32("par" . $x . "," . $y . "," . $z) % 1000;
    }

    /** Roca de la mina: piedra gris con vetas de plata (hierro), cobre y plomo (pizarra). */
    private static function rock(int $x, int $y, int $z): Block {
        $r = self::h($x, $y, $z);
        return match (true) {
            $r < 25 => V::IRON_ORE(),
            $r < 45 => V::COPPER_ORE(),
            $r < 60 => V::DEEPSLATE_IRON_ORE(),
            $r < 200 => V::ANDESITE(),
            $r < 300 => V::TUFF(),
            $r < 340 => V::COBBLED_DEEPSLATE(),
            default => V::STONE(),
        };
    }

    /** Hielo de las salas altas: hielo azul, hielo compacto y nieve. */
    private static function ice(int $x, int $y, int $z): Block {
        $r = self::h($x, $y, $z);
        return match (true) {
            $r < 300 => V::PACKED_ICE(),
            $r < 450 => V::BLUE_ICE(),
            $r < 700 => V::SNOW(),
            default => self::rock($x, $y, $z),
        };
    }

    private static function skull(int $facing = Facing::UP): Block {
        return V::MOB_HEAD()->setMobHeadType(MobHeadType::SKELETON)->setFacing($facing);
    }

    private static function rockWall(): \Closure {
        return static fn(int $x, int $y, int $z): Block => self::rock($x, $y, $z);
    }

    /**
     * Caja de una sala.
     * @param \Closure(int, int, int): Block $wall
     * @param \Closure(int, int): Block $floor
     */
    private static function shell(int $f, string $id, \Closure $wall, \Closure $floor): \Generator {
        [, $x1, $z1, $x2, $z2, $h] = self::ROOMS[$id];
        for ($x = $x1 - 1; $x <= $x2 + 1; $x++) {
            for ($z = $z1 - 1; $z <= $z2 + 1; $z++) {
                $edge = $x < $x1 || $x > $x2 || $z < $z1 || $z > $z2;
                yield [$x, $f, $z, $edge ? $wall($x, $f, $z) : $floor($x, $z)];
                yield [$x, $f + $h + 1, $z, $wall($x, $f + $h + 1, $z)];
                for ($y = $f + 1; $y <= $f + $h; $y++) {
                    yield [$x, $y, $z, $edge ? $wall($x, $y, $z) : V::AIR()];
                }
            }
        }
    }

    /** Marcos de madera de mina contra las paredes: dos postes y la viga de arriba, cada tantos bloques. */
    private static function timbering(int $f, string $id, string $along, int $every, int $height): \Generator {
        [, $x1, $z1, $x2, $z2] = self::ROOMS[$id];
        if ($along === "x") {
            for ($x = $x1 + 1; $x <= $x2 - 1; $x += $every) {
                foreach ([$z1, $z2] as $z) {
                    for ($y = $f + 1; $y <= $f + $height; $y++) {
                        yield [$x, $y, $z, V::SPRUCE_LOG()];
                    }
                }
                for ($z = $z1; $z <= $z2; $z++) {
                    yield [$x, $f + $height + 1, $z, V::SPRUCE_LOG()->setAxis(Axis::Z)];
                }
            }
            return;
        }
        for ($z = $z1 + 1; $z <= $z2 - 1; $z += $every) {
            foreach ([$x1, $x2] as $x) {
                for ($y = $f + 1; $y <= $f + $height; $y++) {
                    yield [$x, $y, $z, V::SPRUCE_LOG()];
                }
            }
            for ($x = $x1; $x <= $x2; $x++) {
                yield [$x, $f + $height + 1, $z, V::SPRUCE_LOG()->setAxis(Axis::X)];
            }
        }
    }

    /** El socavón de entrada en la cara este, con su portada de troncos, vías y el camino hasta el pueblo. */
    private static function mouth(int $g): \Generator {
        for ($x = -32; $x <= -22; $x++) {
            for ($z = -46; $z <= -44; $z++) {
                for ($y = $g + 1; $y <= $g + 4; $y++) {
                    yield [$x, $y, $z, V::AIR()];
                }
                yield [$x, $g, $z, $z === -45 ? V::GRAVEL() : V::COBBLESTONE()];
            }
            yield [$x, $g + 1, -45, V::RAIL()];
            // techo del socavón donde la montaña es baja: tablones sobre vigas
            if (MendozaAndes::heightAt($x, -45) < 6) {
                for ($z = -47; $z <= -43; $z++) {
                    yield [$x, $g + 5, $z, V::SPRUCE_PLANKS()];
                }
                foreach ([-47, -43] as $z) {
                    for ($y = $g + 1; $y <= $g + 4; $y++) {
                        yield [$x, $y, $z, MendozaAndes::heightAt($x, $z) >= $y - $g ? self::rock($x, $y, $z) : V::SPRUCE_PLANKS()];
                    }
                }
            }
            if ($x % 3 === 0) {
                foreach ([-47, -43] as $z) {
                    for ($y = $g + 1; $y <= $g + 4; $y++) {
                        yield [$x, $y, $z, V::SPRUCE_LOG()];
                    }
                }
                for ($z = -47; $z <= -43; $z++) {
                    yield [$x, $g + 5, $z, V::SPRUCE_LOG()->setAxis(Axis::Z)];
                }
                yield [$x, $g + 4, -45, BaKit::hanging()];
            }
        }
        // portada: troncos dobles, cartel de chapa y faroles
        foreach ([-48, -42] as $z) {
            for ($y = $g + 1; $y <= $g + 6; $y++) {
                yield [-22, $y, $z, V::SPRUCE_LOG()];
            }
            yield [-22, $g + 7, $z, V::LANTERN()];
        }
        for ($z = -48; $z <= -42; $z++) {
            yield [-22, $g + 6, $z, V::SPRUCE_LOG()->setAxis(Axis::Z)];
        }
        for ($z = -46; $z <= -44; $z++) {
            yield [-22, $g + 5, $z, V::COPPER()];
        }
        // vagoneta vieja y mineral tirado a la salida
        yield [-24, $g + 1, -47, V::HOPPER()];
        yield [-23, $g + 1, -48, V::COBBLED_DEEPSLATE()];
        yield [-24, $g + 1, -42, V::BARREL()];
        // camino hasta el pueblo: por z = -45 hasta x = -18 y de ahí al sur hasta la senda
        for ($x = -21; $x <= -18; $x++) {
            yield [$x, $g, -45, V::GRASS_PATH()];
        }
        for ($z = -44; $z <= -2; $z++) {
            yield [-18, $g, $z, V::GRASS_PATH()];
        }
        foreach ([-40, -30, -20, -10] as $z) {
            yield [-17, $g + 1, $z, V::SPRUCE_FENCE()];
            yield [-17, $g + 2, $z, V::LANTERN()];
        }
    }

    private static function bocamina(int $f): \Generator {
        yield from self::shell($f, "bocamina", self::rockWall(),
            static fn(int $x, int $z): Block => $z === -45 ? V::GRAVEL() : V::COBBLESTONE());
        yield from self::timbering($f, "bocamina", "x", 3, 5);
        for ($x = -40; $x <= -34; $x++) {
            yield [$x, $f + 1, -45, V::RAIL()];
        }
        // las cosas del minero viejo: banco de trabajo, yunque, barriles de pólvora y picos colgados
        yield [-40, $f + 1, -48, V::CRAFTING_TABLE()];
        yield [-37, $f + 1, -48, V::ANVIL()];
        yield [-34, $f + 1, -42, V::BARREL()];
        yield [-35, $f + 1, -42, V::BARREL()];
        yield [-35, $f + 2, -42, V::BARREL()];
        yield [-34, $f + 1, -48, V::CHEST()->setFacing(Facing::SOUTH)];
        yield [-37, $f + 1, -42, V::CAMPFIRE()];
        foreach ([-38, -36] as $x) {
            yield [$x, $f + 6, -45, BaKit::hanging()];
        }
        // mapa de la mina pintado en la pared norte
        foreach ([[-39, 3], [-38, 3], [-37, 4], [-36, 4], [-38, 4]] as [$x, $dy]) {
            yield [$x, $f + $dy, -49, BaKit::clay(DyeColor::WHITE)];
        }
    }

    private static function socavon(int $f): \Generator {
        yield from self::shell($f, "socavon", self::rockWall(),
            static fn(int $x, int $z): Block => self::h($x, 5, $z) % 4 === 0 ? V::GRAVEL() : V::COBBLESTONE());
        yield from self::timbering($f, "socavon", "x", 4, 6);
        // vías que cruzan el socavón y siguen hacia la galería
        for ($x = -54; $x <= -42; $x++) {
            yield [$x, $f + 1, -45, V::RAIL()];
        }
        for ($z = -52; $z <= -46; $z++) {
            yield [-48, $f + 1, $z, V::RAIL()];
        }
        // vagonetas volcadas, mineral amontonado y herramientas
        foreach ([[-54, -52], [-42, -52], [-54, -38]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::HOPPER()];
        }
        foreach ([[-43, -38], [-44, -38], [-43, -39]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::RAW_IRON()];
        }
        yield [-43, $f + 2, -38, V::RAW_COPPER()];
        foreach ([[-51, -52], [-47, -38]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::BARREL()];
        }
        yield [-50, $f + 1, -38, self::skull()];
        foreach ([[-54, -46], [-42, -50]] as [$x, $z]) {
            yield [$x, $f + 8, $z, V::COBWEB()];
        }
        foreach ([[-51, -45], [-47, -45]] as [$x, $z]) {
            for ($y = $f + 7; $y <= $f + 8; $y++) {
                yield [$x, $y, $z, V::CHAIN()];
            }
            yield [$x, $f + 6, $z, BaKit::hanging()];
        }
    }

    private static function galeria(int $f): \Generator {
        yield from self::shell($f, "galeria", static fn(int $x, int $y, int $z): Block => self::ice($x, $y, $z),
            static fn(int $x, int $z): Block => V::SNOW());
        foreach (self::TRAPS as [$tx, $tz, $dir]) {
            yield [$tx, $f + 2, $tz, self::skull($dir > 0 ? Facing::EAST : Facing::WEST)];
        }
        // carámbanos de hielo en el techo y nieve en los rincones
        foreach ([-55, -59, -63] as $z) {
            yield [-48, $f + 5, $z, V::PACKED_ICE()];
            yield [-48, $f + 4, $z, BaKit::hanging()];
        }
        foreach ([[-49, -57], [-47, -61], [-49, -66]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::SNOW_LAYER()];
        }
    }

    private static function cristales(int $f): \Generator {
        yield from self::shell($f, "cristales", self::rockWall(),
            static fn(int $x, int $z): Block => self::h($x, 7, $z) % 3 === 0 ? V::CALCITE() : V::TUFF());
        // columnas de cristal de piso a techo y racimos de amatista que brillan
        foreach ([[-62, -67], [-52, -67], [-64, -63], [-51, -58]] as [$x, $z]) {
            for ($y = $f + 1; $y <= $f + 8; $y++) {
                yield [$x, $y, $z, $y % 3 === 0 ? V::AMETHYST() : V::QUARTZ()];
            }
        }
        foreach ([[-58, -68], [-55, -57], [-64, -66], [-53, -68], [-60, -57]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::AMETHYST()];
            yield [$x, $f + 2, $z, V::AMETHYST_CLUSTER()];
        }
        for ($x = -63; $x <= -52; $x += 3) {
            for ($z = -67; $z <= -58; $z += 3) {
                if (self::h($x, 9, $z) % 2 === 0) {
                    yield [$x, $f + 8, $z, V::AMETHYST_CLUSTER()->setFacing(Facing::DOWN)];
                }
            }
        }
        foreach ([[-61, -62], [-54, -62]] as [$x, $z]) {
            yield [$x, $f + 8, $z, V::SEA_LANTERN()];
        }
        foreach ([[-63, -68], [-52, -57]] as [$x, $z]) {
            yield [$x, $f + 7, $z, V::COBWEB()];
        }
    }

    private static function lago(int $f): \Generator {
        yield from self::shell($f, "lago", self::rockWall(), static function (int $x, int $z): Block {
            // el lago ocupa el medio (1 de hondo); alrededor, una orilla de piedra para caminar
            return $x >= -65 && $x <= -59 && $z >= -53 && $z <= -49 ? V::WATER() : V::STONE();
        });
        // muelle de tablones que cruza el lago
        for ($x = -65; $x <= -59; $x++) {
            yield [$x, $f, -51, V::SPRUCE_PLANKS()];
        }
        foreach ([[-63, -53], [-61, -49], [-64, -50]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::LILY_PAD()];
        }
        // musgo luminoso en el techo, fogón y bancos de piedra
        for ($x = -66; $x <= -58; $x += 2) {
            for ($z = -55; $z <= -46; $z += 3) {
                yield [$x, $f + 7, $z, V::GLOWSTONE()];
            }
        }
        yield [-58, $f + 1, -46, V::CAMPFIRE()];
        foreach ([-66, -58] as $x) {
            yield [$x, $f + 1, -55, V::STONE_BRICK_SLAB()];
        }
        yield [-66, $f + 1, -46, V::BARREL()];
    }

    private static function gigante(int $f): \Generator {
        yield from self::shell($f, "gigante", static fn(int $x, int $y, int $z): Block => self::ice($x, $y, $z),
            static fn(int $x, int $z): Block => self::h($x, 3, $z) % 5 === 0 ? V::PACKED_ICE() : V::SNOW());
        // carámbanos gigantes que cuelgan del techo
        for ($x = -73; $x <= -57; $x++) {
            for ($z = -43; $z <= -29; $z++) {
                $r = self::h($x, 21, $z);
                if ($r % 13 !== 0) {
                    continue;
                }
                $long = 1 + $r % 4;
                for ($k = 0; $k < $long; $k++) {
                    yield [$x, $f + 12 - $k, $z, $k === $long - 1 ? V::PACKED_ICE() : V::BLUE_ICE()];
                }
            }
        }
        // columnas de hielo alrededor, sin tapar el centro de la pelea
        foreach ([[-72, -42], [-58, -42], [-72, -30], [-74, -36], [-56, -36]] as [$x, $z]) {
            for ($y = $f + 1; $y <= $f + 12; $y++) {
                yield [$x, $y, $z, $y % 4 === 0 ? V::PACKED_ICE() : V::BLUE_ICE()];
            }
        }
        // huesos de los que no volvieron y la cueva del gigante al fondo
        foreach ([[-73, -43], [-61, -28], [-73, -33], [-57, -44]] as $i => [$x, $z]) {
            yield [$x, $f + 1, $z, $i % 2 === 0 ? V::BONE_BLOCK() : self::skull()];
        }
        for ($x = -71; $x <= -67; $x++) {
            yield [$x, $f + 1, -44, V::SNOW()];
            yield [$x, $f + 2, -44, V::SNOW_LAYER()];
        }
        foreach ([[-69, -36], [-63, -36], [-66, -33], [-66, -40]] as [$x, $z]) {
            for ($y = $f + 9; $y <= $f + 11; $y++) {
                yield [$x, $y, $z, V::CHAIN()];
            }
            yield [$x, $f + 8, $z, V::SOUL_LANTERN()->setHanging(true)];
        }
        foreach ([[-73, -28], [-57, -28]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::SOUL_CAMPFIRE()];
        }
    }

    private static function tesoro(int $f): \Generator {
        yield from self::shell($f, "tesoro", self::rockWall(),
            static fn(int $x, int $z): Block => ($x + $z) % 2 === 0 ? V::IRON() : V::POLISHED_DEEPSLATE());
        // la veta de plata brillando en la pared del fondo
        for ($z = -35; $z <= -28; $z++) {
            for ($y = $f + 1; $y <= $f + 6; $y++) {
                if (self::h(-55, $y, $z) % 3 !== 0 && !($z >= -31 && $z <= -29 && $y <= $f + 4)) {
                    yield [-55, $y, $z, self::h(-55, $y + 1, $z) % 2 === 0 ? V::IRON_ORE() : V::DEEPSLATE_IRON_ORE()];
                }
            }
        }
        foreach ([[-52, -35], [-49, -35], [-52, -28], [-49, -28]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::CHEST()->setFacing($z === -35 ? Facing::SOUTH : Facing::NORTH)];
        }
        foreach ([[-46, -32, V::IRON()], [-46, -31, V::EMERALD()], [-46, -30, V::GOLD()]] as [$x, $z, $block]) {
            yield [$x, $f + 1, $z, $block];
            yield [$x, $f + 2, $z, clone $block];
        }
        foreach ([[-51, -33], [-48, -30]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::RAW_IRON()];
        }
        yield [-50, $f + 7, -31, BaKit::hanging()];
        yield [-50, $f + 1, -31, V::ANVIL()];
    }

    private static function doors(int $f, bool $gatesOpen): \Generator {
        foreach (self::DOORS as [$axis, $fixed, $a, $b, $gate]) {
            $at = static fn(int $i, int $y): array => $axis === "x" ? [$fixed, $y, $i] : [$i, $y, $fixed];
            for ($i = $a; $i <= $b; $i++) {
                for ($y = $f + 1; $y <= $f + self::DOOR_HEIGHT; $y++) {
                    yield [...$at($i, $y), $gate !== null && !$gatesOpen ? self::gateBlock() : V::AIR()];
                }
            }
            foreach ([$a - 1, $b + 1] as $i) {
                for ($y = $f + 1; $y <= $f + self::DOOR_HEIGHT; $y++) {
                    yield [...$at($i, $y), V::SPRUCE_LOG()];
                }
            }
            for ($i = $a - 1; $i <= $b + 1; $i++) {
                yield [...$at($i, $f + self::DOOR_HEIGHT + 1), V::SPRUCE_LOG()->setAxis($axis === "x" ? Axis::Z : Axis::X)];
            }
        }
    }
}
