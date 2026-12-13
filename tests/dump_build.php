<?php
// Vuelca los bloques de una construcción a CSV (x,y,z,nombre) sin levantar el servidor.
// Uso: php tests/dump_build.php <PocketMine-MP.phar> castle|hubgate|catacumbas <salida.csv>
$phar = $argv[1]; $what = $argv[2]; $out = $argv[3];
require "phar://$phar/vendor/autoload.php";
$src = dirname(__DIR__) . "/plugins/ArgentinaCraft_Core/src";
spl_autoload_register(function ($c) use ($src) { $f = $src . "/" . str_replace("\\", "/", $c) . ".php"; if (is_file($f)) require $f; });
$gen = match ($what) {
    "castle" => \ArgentinaCraft\Core\Build\Castle::ops(63),
    "hubgate" => \ArgentinaCraft\Core\Build\Castle::hubGateOps(3),
    // el castillo con las Catacumbas encima, con todas las rejas abiertas (como cuando ganaste cada sala)
    "catacumbas" => (static function (): \Generator {
        yield from \ArgentinaCraft\Core\Build\Castle::ops(63);
        yield from \ArgentinaCraft\Core\Build\Catacumbas::ops(63, true);
    })(),
    // el cono viejo de Córdoba y encima el cerro nuevo (que lo borra)
    "sierras" => (static function (): \Generator {
        for ($i = 1; $i <= 20; $i++) {
            yield from \ArgentinaCraft\Core\Build\Primitives::cylinder(-45, -45, 3 + $i, 3 + $i, 22 - $i, \pocketmine\block\VanillaBlocks::STONE());
        }
        yield [-45, 24, -45, \pocketmine\block\VanillaBlocks::SEA_LANTERN()];
        yield from \ArgentinaCraft\Core\Build\CordobaSierras::ops(3);
    })(),
    "centro" => \ArgentinaCraft\Core\Build\CordobaCentro::ops(3),
    "carlospaz" => (static function (): \Generator {
        yield from \ArgentinaCraft\Core\Build\Primitives::disc(60, 60, 3, 22, \pocketmine\block\VanillaBlocks::SAND());
        yield from \ArgentinaCraft\Core\Build\Primitives::disc(60, 60, 3, 20, \pocketmine\block\VanillaBlocks::WATER());
        yield from \ArgentinaCraft\Core\Build\CarlosPaz::ops(3);
    })(),
    "ongamira" => \ArgentinaCraft\Core\Build\Ongamira::ops(3, true),
    // Córdoba entera: lo que ya estaba (llegada, cono, lago, Manzana, detalles, interiores, luces, circuito) y encima la ciudad completa
    // lo que ya está en una provincia antes de la ciudad completa: php tests/dump_build.php <phar> base:mendoza out.csv
    // Mendoza de base con el Aconcagua nuevo encima
    "andes" => (static function () use ($src): \Generator {
        $cfg = json_decode(file_get_contents(dirname($src, 3) . "/content/worlds/layout.json"), true);
        $cfg = $cfg["worlds"]["mendoza"] ?? $cfg["mendoza"];
        yield from \ArgentinaCraft\Core\Build\ProvinceBlueprints::ops("mendoza", 3, $cfg);
        yield from \ArgentinaCraft\Core\Build\ArchitecturalDetail::ops("mendoza", 3);
        yield from \ArgentinaCraft\Core\Build\Interiors::ops("mendoza", 3);
        yield from \ArgentinaCraft\Core\Build\NightLighting::ops("mendoza", 3);
        if (isset($cfg["circuit"])) yield from \ArgentinaCraft\Core\Build\Circuit::ops(3, $cfg["circuit"]);
        yield from \ArgentinaCraft\Core\Build\MendozaAndes::ops(3);
    })(),
    "base:mendoza", "base:misiones", "base:cordoba" => (static function () use ($src, $what): \Generator {
        $w = substr($what, 5);
        $cfg = json_decode(file_get_contents(dirname($src, 3) . "/content/worlds/layout.json"), true);
        $cfg = $cfg["worlds"][$w] ?? $cfg[$w];
        yield from \ArgentinaCraft\Core\Build\ProvinceBlueprints::ops($w, 3, $cfg);
        yield from \ArgentinaCraft\Core\Build\ArchitecturalDetail::ops($w, 3);
        yield from \ArgentinaCraft\Core\Build\Interiors::ops($w, 3);
        yield from \ArgentinaCraft\Core\Build\NightLighting::ops($w, 3);
        if (isset($cfg["circuit"])) yield from \ArgentinaCraft\Core\Build\Circuit::ops(3, $cfg["circuit"]);
    })(),
    "cordoba" => (static function () use ($src): \Generator {
        $cfg = json_decode(file_get_contents(dirname($src, 3) . "/content/worlds/layout.json"), true);
        $cfg = $cfg["worlds"]["cordoba"] ?? $cfg["cordoba"];
        yield from \ArgentinaCraft\Core\Build\ProvinceBlueprints::ops("cordoba", 3, $cfg);
        yield from \ArgentinaCraft\Core\Build\ArchitecturalDetail::ops("cordoba", 3);
        yield from \ArgentinaCraft\Core\Build\Interiors::ops("cordoba", 3);
        yield from \ArgentinaCraft\Core\Build\NightLighting::ops("cordoba", 3);
        yield from \ArgentinaCraft\Core\Build\Circuit::ops(3, $cfg["circuit"]);
        yield from \ArgentinaCraft\Core\Build\CordobaSierras::ops(3);
        yield from \ArgentinaCraft\Core\Build\CordobaCentro::ops(3);
        yield from \ArgentinaCraft\Core\Build\CarlosPaz::ops(3);
        yield from \ArgentinaCraft\Core\Build\Ongamira::ops(3, true);
    })(),
    "mendoza" => (static function () use ($src): \Generator {
        $cfg = json_decode(file_get_contents(dirname($src, 3) . "/content/worlds/layout.json"), true);
        $cfg = $cfg["worlds"]["mendoza"] ?? $cfg["mendoza"];
        yield from \ArgentinaCraft\Core\Build\ProvinceBlueprints::ops("mendoza", 3, $cfg);
        yield from \ArgentinaCraft\Core\Build\ArchitecturalDetail::ops("mendoza", 3);
        yield from \ArgentinaCraft\Core\Build\Interiors::ops("mendoza", 3);
        yield from \ArgentinaCraft\Core\Build\NightLighting::ops("mendoza", 3);
        if (isset($cfg["circuit"])) yield from \ArgentinaCraft\Core\Build\Circuit::ops(3, $cfg["circuit"]);
        yield from \ArgentinaCraft\Core\Build\MendozaCiudad::ops(3);
    })(),
    // la Isla de los Desafíos, con las rejas del Coliseo abiertas (como cuando ganaste cada ronda)
    "isla" => (static function (): \Generator {
        yield from \ArgentinaCraft\Core\Build\IslaDesafios::ops(63);
        yield from \ArgentinaCraft\Core\Build\ColiseoZombis::ops(63, true);
    })(),
    "islagate" => \ArgentinaCraft\Core\Build\IslaDesafios::hubGateOps(3),
    "misiones" => (static function () use ($src): \Generator {
        $cfg = json_decode(file_get_contents(dirname($src, 3) . "/content/worlds/layout.json"), true);
        $cfg = $cfg["worlds"]["misiones"] ?? $cfg["misiones"];
        yield from \ArgentinaCraft\Core\Build\ProvinceBlueprints::ops("misiones", 3, $cfg);
        yield from \ArgentinaCraft\Core\Build\ArchitecturalDetail::ops("misiones", 3);
        yield from \ArgentinaCraft\Core\Build\Interiors::ops("misiones", 3);
        yield from \ArgentinaCraft\Core\Build\NightLighting::ops("misiones", 3);
        if (isset($cfg["circuit"])) yield from \ArgentinaCraft\Core\Build\Circuit::ops(3, $cfg["circuit"]);
        yield from \ArgentinaCraft\Core\Build\MisionesCiudad::ops(3);
    })(),
};
$f = fopen($out, "w");
foreach ($gen as [$x, $y, $z, $b]) {
    fwrite($f, "$x,$y,$z," . $b->getName() . "\n");
}
