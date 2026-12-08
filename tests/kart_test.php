<?php
$source = __DIR__ . "/../plugins/ArgentinaCraft_Core/src/ArgentinaCraft/Core";
require $source . "/KartDriving.php";
require $source . "/Build/AdventureSites.php";
use ArgentinaCraft\Core\KartDriving;
use ArgentinaCraft\Core\Build\AdventureSites;
function check(bool $ok, string $message): void {
    if (!$ok) { throw new RuntimeException($message); }
}
$route = AdventureSites::route('kart');
$left = new KartDriving(235.5, 63.5, 270);
$right = clone $left;
$left->step($route, 1, 1);
$right->step($route, -1, 1);
check($left->z < 63.5 && $right->z > 63.5, 'giro a ambos lados');
$straight = new KartDriving(235.5, 63.5, 270);
for ($i=0;$i<12;$i++) $straight->step($route, 0, 1);
$previousSpeed=$straight->speed;
$straight->step($route, 0, -1);
check($straight->speed < $previousSpeed, 'frenado');
for ($i=0;$i<110;$i++) $straight->step($route, 0, 1);
check($straight->progress < 72 && $straight->speed === 0.0, 'el kart no avanza solo por la curva ni se sale');
$kart = new KartDriving(235.5, 63.5, 270);
$end = count($route) - 1;
for ($i=0; $i<1000 && $kart->progress < $end; $i++) {
    [$x, , $z]=$route[min($end, (int)$kart->progress + 2)];
    $delta=fmod(rad2deg(atan2($kart->x-$x-0.5,$z+0.5-$kart->z))-$kart->heading+540,360)-180;
    $kart->step($route, max(-1,min(1,-$delta/12)), abs($delta)>25 ? 0.43 : 0.85);
}
check($kart->progress >= $end - 0.2, 'vuelta completa ' . $kart->progress . '/' . $end);
echo "KART PASS\n";
