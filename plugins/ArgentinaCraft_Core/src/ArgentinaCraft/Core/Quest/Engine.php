<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Quest;

use ArgentinaCraft\Core\Storage\Database;

/**
 * Motor de misiones y logros. Sin dependencias de PocketMine: cada evento devuelve la lista de mensajes
 * para el jugador. Toda recompensa pasa por Database::award() (única por jugador y motivo).
 */
final class Engine {

    private const MAX_STEP_METERS = 6.0; // un salto mayor (teletransporte) no cuenta como caminata

    public function __construct(
        private Database $db,
        private Catalog $catalog,
        private int $dailyReward = 10,
    ) {}

    // ------------------------------------------------------------ consulta

    /**
     * Misiones activas: disponibles, no terminadas y con requisitos cumplidos.
     * Las secretas siempre avanzan, pero solo se listan con $includeSecret (la lista para el jugador no las muestra).
     * @return list<array<string,mixed>>
     */
    public function active(string $xuid, bool $includeSecret = true): array {
        $done = $this->db->completedQuests($xuid);
        $out = [];
        foreach ($this->catalog->quests() as $id => $q) {
            if (!$this->catalog->isAvailable($id) || in_array($id, $done, true)) {
                continue;
            }
            foreach (($q["requirement"]["completed_quests"] ?? []) as $r) {
                if (!in_array($r, $done, true)) {
                    continue 2;
                }
            }
            if (!$includeSecret && !empty($q["secret"])) {
                continue;
            }
            $out[] = $q;
        }
        return $out;
    }

    /** Paso actual (primero no cumplido) de una misión, o null si no hay. @return array<string,mixed>|null */
    public function currentStep(string $xuid, string $questId): ?array {
        foreach ($this->catalog->steps($questId) as $s) {
            if (!$this->db->stepDone($xuid, $questId, $s["id"])) {
                return $s;
            }
        }
        return null;
    }

    // ------------------------------------------------------------ eventos

    /** @return list<string> */
    public function onJoin(string $xuid): array {
        return $this->settle($xuid);
    }

    /** @return list<string> */
    public function onArrive(string $xuid, string $world): array {
        return $this->handle($xuid, fn(array $s): bool => $s["type"] === "arrive_in_world" && $s["world"] === $world);
    }

    /** Posición actual (tras caminar o teletransportarse). $height = bloques sobre el suelo. @return list<string> */
    public function onPosition(string $xuid, string $world, float $x, float $z, ?string $date = null, float $height = 1.0): array {
        $msgs = $this->handle($xuid, fn(array $s): bool =>
            in_array($s["type"], ["reach_location", "find_secret"], true)
            && $s["world"] === $world
            && hypot($x - $s["x"], $z - $s["z"]) <= $s["radius"]
            && $height >= ($s["min_height"] ?? 0.0));
        return array_merge($msgs, $this->dailyCheck($xuid, $world, $x, $z, $date));
    }

    /** Metros caminados entre dos eventos de movimiento. @return list<string> */
    public function onWalk(string $xuid, string $world, float $meters): array {
        if ($meters <= 0 || $meters > self::MAX_STEP_METERS) {
            return [];
        }
        $msgs = [];
        foreach ($this->active($xuid) as $q) {
            $s = $this->currentStep($xuid, $q["id"]);
            if ($s === null || $s["type"] !== "walk_distance" || $s["world"] !== $world) {
                continue;
            }
            $total = $this->db->addWalk($xuid, $q["id"], $s["id"], $meters);
            if ($total >= $s["distance"]) {
                $msgs = array_merge($msgs, $this->completeStep($xuid, $q, $s));
            }
        }
        return $msgs;
    }

    /** @return list<string> */
    public function onAnimalObserved(string $xuid, string $world, string $habitat): array {
        return $this->handle($xuid, fn(array $s): bool =>
            $s["type"] === "observe_animal" && $s["world"] === $world && $s["habitat"] === $habitat);
    }

    public function onNpcTalk(string $xuid, string $npcId, ?string $world = null): array {
        return $this->handle($xuid, fn(array $s): bool => $s["type"] === "talk_to_npc" && $s["npc"] === $npcId && ($world === null || $s["world"] === $world));
    }

    /** Evalúa los logros por condición (entrar, sellos, monedas). @return list<string> */
    public function evaluateAchievements(string $xuid): array {
        $msgs = [];
        do {
            $changed = false;
            $stamps = $this->db->stamps($xuid);
            $coins = $this->db->coins($xuid);
            foreach ($this->catalog->achievements() as $id => $a) {
                $t = $a["trigger"] ?? null;
                if ($t === null) {
                    continue;
                }
                $ok = match ($t["type"]) {
                    "join"         => true,
                    "stamp"        => in_array($t["province"] ?? "", $stamps, true),
                    "stamps_count" => count($stamps) >= (int) ($t["count"] ?? PHP_INT_MAX),
                    "coins"        => $coins >= (int) ($t["min"] ?? PHP_INT_MAX),
                    default        => false,
                };
                if ($ok) {
                    $m = $this->unlockAchievement($xuid, $id);
                    if ($m !== []) {
                        $msgs = array_merge($msgs, $m);
                        $changed = true;
                    }
                }
            }
        } while ($changed); // un logro paga monedas y puede destrabar otro
        return $msgs;
    }

    // ------------------------------------------------------------ misión del día

    /** El progreso completado es la fuente de verdad, también para partidas anteriores. */
    public function passportRewards(string $xuid): array {
        $xp = 0;
        $titles = [];
        $stamps = [];
        foreach ($this->catalog->quests() as $id => $quest) {
            if (!$this->db->questDone($xuid, $id)) {
                continue;
            }
            $reward = $quest["rewards"] ?? [];
            $xp += max(0, (int) ($reward["experience"] ?? 0));
            if (!empty($reward["title"])) {
                $titles[$this->clean((string) $reward["title"])] = true;
            }
            if (!empty($reward["stamp"])) {
                $stamps[(string) $reward["stamp"]] = true;
            }
        }
        return ["experience" => $xp, "titles" => array_keys($titles), "stamps" => array_keys($stamps)];
    }

    /** Lugar de hoy, elegido de forma determinista por fecha (hora de Buenos Aires). @return array<string,mixed>|null */
    public function daily(?string $date = null): ?array {
        $lms = $this->catalog->landmarks();
        $lms = array_values(array_filter($lms, fn($l) => $this->catalog->isBuilt($l["world"])));
        if ($lms === []) {
            return null;
        }
        $date ??= self::today();
        return $lms[crc32($date) % count($lms)] + ["date" => $date, "reward" => $this->dailyReward];
    }

    public static function today(): string {
        return (new \DateTimeImmutable("now", new \DateTimeZone("America/Argentina/Buenos_Aires")))->format("Y-m-d");
    }

    /** @return list<string> */
    private function dailyCheck(string $xuid, string $world, float $x, float $z, ?string $date): array {
        $d = $this->daily($date);
        if ($d === null || $d["world"] !== $world || hypot($x - $d["x"], $z - $d["z"]) > 12.0) {
            return [];
        }
        if ($this->db->award($xuid, $this->dailyReward, "lugar del día", "daily:" . $d["date"])) {
            return ["¡Misión del día cumplida en " . $d["name"] . "! Ganaste " . $this->dailyReward . " monedas."];
        }
        return [];
    }

    // ------------------------------------------------------------ interno

    /** Cumple, para cada misión activa, el paso actual si $matches lo acepta. @return list<string> */
    private function handle(string $xuid, \Closure $matches): array {
        $msgs = [];
        foreach ($this->active($xuid) as $q) {
            $s = $this->currentStep($xuid, $q["id"]);
            if ($s !== null && $matches($s)) {
                $msgs = array_merge($msgs, $this->completeStep($xuid, $q, $s));
            }
        }
        return array_merge($msgs, $this->settle($xuid));
    }

    /** @return list<string> */
    private function completeStep(string $xuid, array $q, array $step): array {
        if (!$this->db->markStep($xuid, $q["id"], $step["id"])) {
            return [];
        }
        $msgs = [];
        $custom = $this->stepMessage($q, $step["id"]);
        if ($custom !== null) {
            $msgs[] = $custom;
        }
        $next = $this->currentStep($xuid, $q["id"]);
        if ($next === null) {
            $msgs = array_merge($msgs, $this->finish($xuid, $q));
        }
        return $msgs;
    }

    private function stepMessage(array $q, string $stepId): ?string {
        foreach (($q["steps"] ?? []) as $s) {
            if (($s["id"] ?? null) === $stepId && !empty($s["completed_message"]) && count($q["steps"]) > 1) {
                return $this->clean((string) $s["completed_message"]);
            }
        }
        return null;
    }

    /** @return list<string> */
    private function finish(string $xuid, array $q): array {
        if (!$this->db->finishQuest($xuid, $q["id"])) {
            return [];
        }
        $msgs = [];
        $coins = (int) ($q["rewards"]["coins"] ?? 0);
        $paid = $coins > 0 && $this->db->award($xuid, $coins, "misión " . $q["id"], "quest:" . $q["id"]);
        $msgs[] = "¡Misión cumplida: " . $this->clean((string) $q["name"]) . "!" . ($paid ? " Ganaste " . $coins . " monedas." : "");
        if (!empty($q["rewards"]["achievement"])) {
            $msgs = array_merge($msgs, $this->unlockAchievement($xuid, (string) $q["rewards"]["achievement"]));
        }
        return array_merge($msgs, $this->evaluateAchievements($xuid));
    }

    /** @return list<string> */
    private function unlockAchievement(string $xuid, string $id): array {
        $a = $this->catalog->achievements()[$id] ?? null;
        if ($a === null || !$this->db->unlock($xuid, $id)) {
            return [];
        }
        $coins = (int) ($a["reward_coins"] ?? 0);
        $paid = $coins > 0 && $this->db->award($xuid, $coins, "logro " . $id, "ach:" . $id);
        return ["¡Logro desbloqueado: " . $this->clean((string) $a["name"]) . "!" . ($paid ? " +" . $coins . " monedas." : "")];
    }

    /** Pasos "claim": se cobran solos cuando se cumplen los requisitos. @return list<string> */
    private function settle(string $xuid): array {
        $msgs = [];
        do {
            $changed = false;
            foreach ($this->active($xuid) as $q) {
                $s = $this->currentStep($xuid, $q["id"]);
                if ($s !== null && $s["type"] === "claim") {
                    $m = $this->completeStep($xuid, $q, $s);
                    if ($m !== []) {
                        $msgs = array_merge($msgs, $m);
                        $changed = true;
                    }
                }
            }
        } while ($changed);
        return array_merge($msgs, $this->evaluateAchievements($xuid));
    }

    /** Quita los códigos de color y los iconos de los textos del contenido para ponerlos en el mensaje. */
    private function clean(string $s): string {
        $s = preg_replace('/§./u', '', $s) ?? $s;
        $s = preg_replace('/[\x{1F000}-\x{1FFFF}\x{2600}-\x{27BF}\x{FE0F}]/u', '', $s) ?? $s;
        return trim(preg_replace('/\s+/', ' ', $s) ?? $s);
    }

    public function cleanText(string $s): string { return $this->clean($s); }
}
