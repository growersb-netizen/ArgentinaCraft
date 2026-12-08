<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core;

final class KartDriving {

    public float $speed = 0.0;
    public float $progress = 0.0;

    public function __construct(public float $x, public float $z, public float $heading) {}

    public function step(array $route, float $steer, float $pedal): void {
        $target = $pedal > 0 ? 0.91 * $pedal : 0.0;
        $this->speed += max(-0.24, min(0.11, $target - $this->speed));
        $this->heading = fmod($this->heading - $steer * (5.0 + 9.0 * $this->speed) + 360.0, 360.0);
        $angle = deg2rad($this->heading);
        $x = $this->x - sin($angle) * $this->speed;
        $z = $this->z + cos($angle) * $this->speed;
        $end = count($route) - 1;
        $index = (int) floor($this->progress);
        $bestDistance = INF;
        $nearest = $this->progress;
        // Compare only nearby segments of the lap. The start and finish overlap.
        for ($i = max(0, $index - 3); $i <= min($end - 1, $index + 4); $i++) {
            [$ax, , $az] = $route[$i];
            [$bx, , $bz] = $route[$i + 1];
            $dx = $bx - $ax;
            $dz = $bz - $az;
            $length = $dx * $dx + $dz * $dz;
            if ($length === 0) {
                continue;
            }
            $along = max(0.0, min(1.0, (($x - $ax - 0.5) * $dx + ($z - $az - 0.5) * $dz) / $length));
            $distance = hypot($x - $ax - 0.5 - $along * $dx, $z - $az - 0.5 - $along * $dz);
            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $nearest = $i + $along;
            }
        }
        if ($bestDistance > 2.05) {
            $this->speed = 0;
            return;
        }
        $this->x = $x;
        $this->z = $z;
        $this->progress = $nearest;
    }
}
