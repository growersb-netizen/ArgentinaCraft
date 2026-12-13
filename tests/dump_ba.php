<?php
// Vuelca a CSV (x,y,z,nombre) todo lo que se construye en el mundo buenos_aires, en el orden del servidor.
// Uso: php tests/dump_ba.php <PocketMine-MP.phar> <salida.csv>
$phar = $argv[1]; $out = $argv[2];
require "phar://$phar/vendor/autoload.php";
$root = dirname(__DIR__);
$src = $root . "/plugins/ArgentinaCraft_Core/src";
spl_autoload_register(function ($c) use ($src) { $f = $src . "/" . str_replace("\\", "/", $c) . ".php"; if (is_file($f)) require $f; });
use ArgentinaCraft\Core\Build as B;
$layout = json_decode(file_get_contents($root . "/content/worlds/layout.json"), true);
$g = 3;
$parts = [
    "base" => fn() => B\BuenosAiresBlueprint::ops($g, $layout["buenos_aires"]),
    "detalle" => fn() => B\ArchitecturalDetail::ops("buenos_aires", $g),
    "interiores" => fn() => B\Interiors::ops("buenos_aires", $g),
    "caminito" => fn() => B\Caminito::ops($g),
    "corrientes" => fn() => B\Corrientes::ops($g),
    "laboca" => fn() => B\LaBoca::ops($g),
    "bombonera" => fn() => B\Bombonera::ops($g),
    "noche" => fn() => B\NightLighting::ops("buenos_aires", $g),
    "penales" => fn() => B\PenaltyPitch::ops($g),
    "reserva" => fn() => B\Reserve::ops($g, "buenos_aires"),
    "aldea" => fn() => B\AdventureSites::village("buenos_aires", $g),
    "parque" => fn() => B\AdventureSites::park($g),
];
if (isset($layout["buenos_aires"]["circuit"])) {
    $parts["circuito"] = fn() => B\Circuit::ops($g, $layout["buenos_aires"]["circuit"]);
}
if (class_exists(B\BuenosAiresCity::class)) {
    $parts["ciudad"] = fn() => B\BuenosAiresCity::ops($g);
}
if (class_exists(B\BaSegundaTanda::class)) {
    $parts["corrientes2"] = fn() => B\BaSegundaTanda::ops($g);
}
$only = $argv[3] ?? null;
$f = fopen($out, "w");
foreach ($parts as $name => $fn) {
    if ($only !== null && $only !== $name) continue;
    $n = 0;
    foreach ($fn() as [$x, $y, $z, $b]) { $nm = $b->getName(); if (method_exists($b, "getColor") && !in_array($nm, ["Lantern"], true)) { $nm = ucwords(strtolower(str_replace("_", " ", $b->getColor()->name))) . " " . $nm; } fwrite($f, "$x,$y,$z,$nm\n"); $n++; }
    fwrite(STDERR, "$name: $n\n");
}
