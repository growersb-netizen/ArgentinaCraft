<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\plugin\Plugin;
use pocketmine\scheduler\Task;
use pocketmine\world\World;

final class BuildTask extends Task {

    private int $count = 0;

    public function __construct(
        private World $world,
        private \Generator $ops,
        private int $perTick,
        private Plugin $plugin,
        private \Closure $onDone
    ) {}

    public function onRun(): void {
        try {
            for ($i = 0; $i < $this->perTick && $this->ops->valid(); $i++) {
                [$x, $y, $z, $block] = $this->ops->current();
                $this->world->setBlockAt($x, $y, $z, $block, false);
                if ($block->getLightLevel() > 0) {
                    // Bulk builds suppress neighbor updates, including light recalculation.
                    $this->world->updateAllLight($x, $y, $z);
                }
                $this->count++;
                $this->ops->next();
            }
        } catch (\Throwable $e) {
            $this->getHandler()?->cancel();
            ($this->onDone)(false, "error en bloque #" . $this->count . ": " . $e->getMessage());
            return;
        }

        if (!$this->ops->valid()) {
            $this->getHandler()?->cancel();
            $this->world->save(true);
            ($this->onDone)(true, $this->count . " bloques");
        }
    }
}
