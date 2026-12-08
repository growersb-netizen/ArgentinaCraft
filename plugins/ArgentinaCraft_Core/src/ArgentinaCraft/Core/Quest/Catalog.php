<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Quest;

/**
 * Catálogo de misiones y logros, leído de content/*.json y validado contra content/worlds/layout.json.
 * Sin dependencias de PocketMine: se puede probar sin servidor.
 *
 * Una misión es "disponible" solo si su mundo está construido y todos sus pasos se pueden resolver
 * (por ejemplo, un paso talk_to_npc con un NPC que todavía no existe la deja NO disponible).
 */
final class Catalog {

    public const STEP_TYPES = ["arrive_in_world", "reach_location", "talk_to_npc", "find_secret", "walk_distance", "claim", "observe_animal"];

    /** @var array<string,array<string,mixed>> */
    private array $quests = [];
    /** @var array<string,array<string,mixed>> */
    private array $achievements = [];
    /** @var list<string> */
    private array $errors = [];
    /** @var list<string> */
    private array $warnings = [];
    /** @var array<string,string> motivo por el que una misión no está disponible */
    private array $unavailable = [];
    /** @var array<string,list<array<string,mixed>>> pasos normalizados por misión */
    private array $resolved = [];

    /**
     * @param array<string,array<string,mixed>> $questDocs provincia => documento quests.json
     * @param array<string,mixed> $achDoc documento achievements.json
     * @param array<string,mixed> $layout layout.json
     */
    public function __construct(array $questDocs, array $achDoc, private array $layout) {
        foreach (($achDoc["achievements"] ?? []) as $a) {
            if (!isset($a["id"])) {
                $this->errors[] = "logro sin id";
                continue;
            }
            if (isset($this->achievements[$a["id"]])) {
                $this->errors[] = "logro duplicado: " . $a["id"];
            }
            $this->achievements[$a["id"]] = $a;
        }
        foreach ($questDocs as $province => $doc) {
            foreach (($doc["quests"] ?? []) as $q) {
                $q["province"] = (string) ($q["province"] ?? $province);
                if (!isset($q["id"])) {
                    $this->errors[] = "misión sin id en $province";
                    continue;
                }
                if (isset($this->quests[$q["id"]])) {
                    $this->errors[] = "misión duplicada: " . $q["id"];
                    continue;
                }
                $this->quests[$q["id"]] = $q;
            }
        }
        foreach ($this->quests as $id => $q) {
            $this->validate($id, $q);
        }
        foreach ($this->achievements as $id => $a) {
            $t = $a["trigger"]["type"] ?? null;
            if ($t !== null && !in_array($t, ["join", "stamp", "stamps_count", "coins"], true)) {
                $this->errors[] = "logro $id: trigger desconocido '$t'";
            }
        }
    }

    private function validate(string $id, array $q): void {
        $steps = $q["steps"] ?? [];
        if (!is_array($steps) || $steps === []) {
            $this->unavailable[$id] = "sin pasos";
            $this->errors[] = "misión $id: sin pasos";
            return;
        }
        foreach (["chain_next"] as $ref) {
            if (!empty($q[$ref]) && !isset($this->quests[$q[$ref]])) {
                $this->errors[] = "misión $id: $ref apunta a '" . $q[$ref] . "' que no existe";
            }
        }
        foreach (($q["requirement"]["completed_quests"] ?? []) as $r) {
            if (!isset($this->quests[$r])) {
                $this->errors[] = "misión $id: requiere '$r' que no existe";
            }
        }
        $ach = $q["rewards"]["achievement"] ?? null;
        if ($ach !== null && !isset($this->achievements[$ach])) {
            $this->errors[] = "misión $id: logro '$ach' no existe";
        }
        foreach (array_keys($q["rewards"] ?? []) as $k) {
            if (!in_array($k, ["coins", "achievement", "experience", "title", "stamp"], true)) {
                $this->warnings[] = "misión $id: la recompensa '$k' todavía no se entrega";
            }
        }

        $world = $q["province"];
        $seen = [];
        $resolved = [];
        $reason = null;
        foreach ($steps as $s) {
            $sid = (string) ($s["id"] ?? "");
            $type = (string) ($s["type"] ?? "");
            if ($sid === "" || isset($seen[$sid])) {
                $this->errors[] = "misión $id: paso sin id o repetido ('$sid')";
                $reason = "paso inválido";
                continue;
            }
            $seen[$sid] = true;
            if (!in_array($type, self::STEP_TYPES, true)) {
                $this->errors[] = "misión $id/$sid: tipo de paso desconocido '$type'";
                $reason = "tipo de paso desconocido";
                continue;
            }
            $norm = $this->resolveStep($id, $sid, $type, $s, $world, $reason);
            if ($norm !== null) {
                $resolved[] = $norm;
            }
        }
        if (!$this->isBuilt($world)) {
            $reason ??= "el mundo $world todavía no está construido";
        }
        $this->resolved[$id] = $resolved;
        if ($reason !== null) {
            $this->unavailable[$id] = $reason;
        }
    }

    /** @return array<string,mixed>|null */
    private function resolveStep(string $qid, string $sid, string $type, array $s, string $world, ?string &$reason): ?array {
        $base = ["id" => $sid, "type" => $type, "world" => (string) ($s["world"] ?? $world), "description" => (string) ($s["description"] ?? ""), "hint" => (string) ($s["hint"] ?? "")];
        switch ($type) {
            case "arrive_in_world":
                return $base;
            case "claim":
                return $base;
            case "walk_distance":
                $d = (float) ($s["distance"] ?? 0);
                if ($d <= 0) {
                    $this->errors[] = "misión $qid/$sid: distance inválida";
                    $reason = "paso inválido";
                    return null;
                }
                return $base + ["distance" => $d];
            case "observe_animal":
                $id = (string) ($s["habitat"] ?? "");
                foreach ($this->layout[$base["world"]]["habitats"] ?? [] as $habitat) {
                    if ($habitat["id"] === $id) {
                        return $base + ["habitat" => $id];
                    }
                }
                $this->errors[] = "misión $qid/$sid: hábitat '$id' no existe en el mundo";
                $reason = "hábitat sin resolver";
                return null;
            case "talk_to_npc":
                $npc = (string) ($s["npc_id"] ?? "");
                if (!$this->npcExists($npc)) {
                    $reason ??= "el NPC '$npc' todavía no existe";
                    return null;
                }
                return $base + ["npc" => $npc];
            case "reach_location":
            case "find_secret":
                $area = $this->area($s, $base["world"], $type);
                if ($area === null) {
                    $this->errors[] = "misión $qid/$sid: no se puede resolver la ubicación";
                    $reason = "ubicación sin resolver";
                    return null;
                }
                return $base + $area;
        }
        return null;
    }

    /** @return array{x:float,z:float,radius:float,min_height:float}|null */
    private function area(array $s, string $world, string $type): ?array {
        if ($type === "find_secret") {
            $sec = $this->layout[$world]["secrets"][$s["secret_id"] ?? ""] ?? null;
            return $sec === null ? null : ["x" => (float) $sec["x"], "z" => (float) $sec["z"], "radius" => (float) ($sec["radius"] ?? 3), "min_height" => 0.0];
        }
        if (isset($s["landmark"])) {
            $lm = $this->landmark((string) $s["landmark"]);
            if ($lm === null) {
                return null;
            }
            return ["x" => $lm["x"], "z" => $lm["z"], "radius" => (float) ($s["radius"] ?? 12), "min_height" => (float) ($s["min_height"] ?? 0)];
        }
        if (isset($s["location"]["x"], $s["location"]["z"])) {
            return ["x" => (float) $s["location"]["x"], "z" => (float) $s["location"]["z"], "radius" => (float) ($s["location"]["radius"] ?? 12), "min_height" => (float) ($s["min_height"] ?? 0)];
        }
        return null;
    }

    /** Punto de llegada de un landmark (usa "visit" si existe). @return array{world:string,name:string,x:float,z:float}|null */
    public function landmark(string $key): ?array {
        foreach ($this->layout as $world => $cfg) {
            if (is_array($cfg) && isset($cfg["landmarks"][$key])) {
                $l = $cfg["landmarks"][$key];
                return ["world" => (string) $world, "name" => (string) $l["name"],
                        "x" => (float) ($l["visit"][0] ?? $l["x"]), "z" => (float) ($l["visit"][1] ?? $l["z"])];
            }
        }
        return null;
    }

    public function npcExists(string $id): bool {
        foreach ($this->layout as $cfg) {
            foreach ((is_array($cfg) ? ($cfg["npcs"] ?? []) : []) as $n) {
                if (($n["id"] ?? null) === $id) {
                    return true;
                }
            }
        }
        return false;
    }

    public function isBuilt(string $world): bool {
        return isset($this->layout[$world]["spawn"]);
    }

    /** @return list<array{world:string,name:string,x:float,z:float,key:string}> landmarks de mundos construidos, en orden estable */
    public function landmarks(): array {
        $out = [];
        foreach ($this->layout as $world => $cfg) {
            foreach ((is_array($cfg) ? ($cfg["landmarks"] ?? []) : []) as $key => $_) {
                $lm = $this->landmark((string) $key);
                if ($lm !== null) {
                    $out[] = $lm + ["key" => (string) $key];
                }
            }
        }
        usort($out, fn($a, $b) => strcmp($a["key"], $b["key"]));
        return $out;
    }

    /** @return array<string,array<string,mixed>> */
    public function quests(): array { return $this->quests; }

    /** @return array<string,array<string,mixed>> */
    public function achievements(): array { return $this->achievements; }

    /** @return list<array<string,mixed>> */
    public function steps(string $questId): array { return $this->resolved[$questId] ?? []; }

    public function unavailableReason(string $questId): ?string { return $this->unavailable[$questId] ?? null; }

    public function isAvailable(string $questId): bool { return isset($this->quests[$questId]) && !isset($this->unavailable[$questId]); }

    /** @return list<string> */
    public function errors(): array { return $this->errors; }

    /** @return list<string> */
    public function warnings(): array { return $this->warnings; }
}
