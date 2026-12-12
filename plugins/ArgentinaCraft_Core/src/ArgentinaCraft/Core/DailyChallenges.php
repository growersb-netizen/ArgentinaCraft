<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core;

use ArgentinaCraft\Core\Storage\Database;
use ArgentinaCraft\Core\Storage\PlayerId;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat as TF;
use pocketmine\world\sound\XpLevelUpSound;

/**
 * Desafíos del día: cada jugador tiene 3 desafíos nuevos por día (hora de Argentina), elegidos al azar pero fijos
 * para ese día. Cada uno paga monedas; hacer los 3 paga un premio extra que crece si venís varios días seguidos.
 * El progreso se guarda en la tabla meta con la fecha en la clave, así cada día empieza de cero.
 */
final class DailyChallenges {

    /** id => [texto, meta, monedas, evento, cuenta distintos] */
    public const POOL = [
        "monstruos" => ["Vencé a 10 monstruos en las Catacumbas", 10, 30, "monstruo", false],
        "rey" => ["Vencé al jefe final de una mazmorra", 1, 50, "jefe", false],
        "provincias" => ["Visitá 3 provincias distintas", 3, 30, "provincia", true],
        "personajes" => ["Hablá con 5 personajes distintos", 5, 25, "personaje", true],
        "penales" => ["Hacé 3 goles en los penales de La Bombonera", 3, 30, "gol", false],
        "circuito" => ["Llegá a la meta de un circuito de karting", 1, 25, "circuito", false],
        "juegos" => ["Subite a 2 juegos o atracciones", 2, 25, "juego", false],
        "caminar" => ["Caminá 800 bloques", 800, 20, "caminar", false],
        "mimos" => ["Hacele mimos a tu mascota", 3, 15, "mimo", false],
        "castillo" => ["Visitá el Castillo y las Minas", 1, 15, "castillo", false],
    ];
    private const PER_DAY = 3;
    private const ALL_BONUS = 50;
    private const STREAK_STEP = 10;
    private const STREAK_MAX = 50;

    /** @var array<string, float> pasos de caminata todavía sin guardar */
    private array $walked = [];

    /**
     * @param \Closure(Player): ?string $activePet
     * @param \Closure(Player): void $celebrate
     */
    public function __construct(private Database $db, private \Closure $activePet, private \Closure $celebrate) {
    }

    public static function today(): string {
        return (new \DateTimeImmutable("now", new \DateTimeZone("America/Argentina/Buenos_Aires")))->format("Ymd");
    }

    // ------------------------------------------------------------ lógica por id (se prueba sin servidor)

    /** @return list<string> los 3 desafíos de ese día para ese jugador */
    public function pick(string $id, bool $hasPet, string $day): array {
        $saved = $this->db->getMeta("desafio:" . $day . ":" . $id);
        if ($saved !== null) {
            return array_values(array_filter(explode(",", $saved), static fn(string $c): bool => isset(self::POOL[$c])));
        }
        $pool = array_keys(self::POOL);
        if (!$hasPet) {
            $pool = array_values(array_diff($pool, ["mimos"]));
        }
        // mezcla fija para ese jugador y ese día
        usort($pool, static fn(string $a, string $b): int => crc32($day . $id . $a) <=> crc32($day . $id . $b));
        $picked = array_slice($pool, 0, self::PER_DAY);
        $this->db->setMeta("desafio:" . $day . ":" . $id, implode(",", $picked));
        return $picked;
    }

    public function progress(string $id, string $challenge, string $day): int {
        return (int) ($this->db->getMeta("desafio:" . $day . ":" . $id . ":" . $challenge) ?? "0");
    }

    /**
     * Suma progreso a los desafíos de ese día que esperan este evento. $detail cuenta cosas distintas (provincias, personajes).
     * @return list<array{0: string, 1: string, 2?: int}> avisos: ["avance", texto, n/meta], ["cumplido", texto, monedas], ["todos", "", premio], ["racha", "", días]
     */
    public function advance(string $id, string $event, int $amount, string $detail, bool $hasPet, string $day): array {
        $notes = [];
        if ($amount <= 0) {
            return $notes;
        }
        foreach ($this->pick($id, $hasPet, $day) as $challenge) {
            [$text, $goal, $coins, $wants, $distinct] = self::POOL[$challenge];
            if ($wants !== $event) {
                continue;
            }
            $key = "desafio:" . $day . ":" . $id . ":" . $challenge;
            $have = (int) ($this->db->getMeta($key) ?? "0");
            if ($have >= $goal) {
                continue;
            }
            $add = $amount;
            if ($distinct) {
                $seen = $key . ":" . $detail;
                if ($detail === "" || $this->db->getMeta($seen) !== null) {
                    continue;
                }
                $this->db->setMeta($seen, "1");
                $add = 1;
            }
            $now = min($goal, $have + $add);
            $this->db->setMeta($key, (string) $now);
            if ($now < $goal) {
                if ($goal > 1 && ($event !== "caminar" || intdiv($now, 100) !== intdiv($have, 100))) {
                    $notes[] = ["avance", $text, $now, $goal];
                }
                continue;
            }
            $paid = $this->db->award($id, $coins, "Desafío: " . $text, "desafio:" . $day . ":" . $challenge);
            $notes[] = ["cumplido", $text, $paid ? $coins : 0];
            $left = 0;
            foreach ($this->pick($id, $hasPet, $day) as $c) {
                if ($this->progress($id, $c, $day) < self::POOL[$c][1]) {
                    $left++;
                }
            }
            if ($left > 0) {
                $notes[] = ["faltan", "", $left];
                continue;
            }
            $streak = $this->bumpStreak($id, $day);
            $bonus = self::ALL_BONUS + min(self::STREAK_MAX, ($streak - 1) * self::STREAK_STEP);
            if ($this->db->award($id, $bonus, "Los 3 desafíos del día", "desafio:" . $day . ":todos")) {
                $notes[] = ["todos", "", $bonus, $streak];
            }
        }
        return $notes;
    }

    private function bumpStreak(string $id, string $day): int {
        $last = $this->db->getMeta("desafios:ultimo:" . $id);
        if ($last === $day) {
            return (int) ($this->db->getMeta("desafios:racha:" . $id) ?? "1");
        }
        $date = \DateTimeImmutable::createFromFormat("!Ymd", $day, new \DateTimeZone("America/Argentina/Buenos_Aires"));
        $yesterday = $date === false ? "" : $date->modify("-1 day")->format("Ymd");
        $streak = $last !== null && $last === $yesterday ? (int) ($this->db->getMeta("desafios:racha:" . $id) ?? "0") + 1 : 1;
        $this->db->setMeta("desafios:racha:" . $id, (string) $streak);
        $this->db->setMeta("desafios:ultimo:" . $id, $day);
        return $streak;
    }

    // ------------------------------------------------------------ jugadores

    /** @return list<string> */
    public function todayFor(Player $player): array {
        return $this->pick(PlayerId::of($player), ($this->activePet)($player) !== null, self::today());
    }

    public function record(Player $player, string $event, int $amount = 1, string $detail = ""): void {
        $notes = $this->advance(PlayerId::of($player), $event, $amount, $detail, ($this->activePet)($player) !== null, self::today());
        foreach ($notes as $note) {
            match ($note[0]) {
                "avance" => $player->sendTip(TF::GOLD . "Desafío: " . TF::WHITE . $note[1] . " " . TF::YELLOW . $note[2] . "/" . $note[3]),
                "cumplido" => $this->celebrateOne($player, $note[1], $note[2]),
                "faltan" => $player->sendMessage(TF::YELLOW . "Te " . ($note[2] === 1 ? "queda 1 desafío" : "quedan " . $note[2] . " desafíos")
                    . " de hoy. Miralos en el menú: Desafíos de hoy."),
                "todos" => $this->celebrateAll($player, $note[2], $note[3]),
                default => null,
            };
        }
    }

    private function celebrateOne(Player $player, string $text, int $coins): void {
        $player->sendTitle(TF::GOLD . "¡Desafío cumplido!", TF::WHITE . $text, 5, 50, 10);
        $player->sendMessage(TF::GOLD . "¡Desafío cumplido! " . TF::WHITE . $text . ($coins > 0 ? TF::GOLD . " +" . $coins . " monedas." : ""));
        $player->getWorld()->addSound($player->getPosition(), new XpLevelUpSound(20), [$player]);
    }

    private function celebrateAll(Player $player, int $bonus, int $streak): void {
        $player->sendMessage(TF::GOLD . "¡Hiciste los 3 desafíos de hoy! +" . $bonus . " monedas de premio.");
        $player->sendMessage(TF::AQUA . ($streak > 1
            ? "Llevás " . $streak . " días seguidos. ¡Volvé mañana y el premio es más grande!"
            : "Volvé mañana: si los hacés varios días seguidos, el premio crece."));
        ($this->celebrate)($player);
    }

    /** La caminata llega de a pedacitos: se junta y se guarda de a 20 bloques. */
    public function walk(Player $player, float $blocks): void {
        $id = PlayerId::of($player);
        $this->walked[$id] = ($this->walked[$id] ?? 0.0) + $blocks;
        if ($this->walked[$id] >= 20) {
            $whole = (int) floor($this->walked[$id]);
            $this->walked[$id] -= $whole;
            $this->record($player, "caminar", $whole);
        }
    }

    public function forget(Player $player): void {
        unset($this->walked[PlayerId::of($player)]);
    }

    /** @return list<string> líneas para mostrar en el menú */
    public function lines(Player $player): array {
        $lines = [];
        $done = 0;
        $id = PlayerId::of($player);
        $day = self::today();
        foreach ($this->todayFor($player) as $c) {
            [$text, $goal, $coins] = self::POOL[$c];
            $have = $this->progress($id, $c, $day);
            if ($have >= $goal) {
                $done++;
                $lines[] = "§a✔ " . $text . " (+" . $coins . " monedas)";
            } else {
                $lines[] = "§f• " . $text . " §e" . $have . "/" . $goal . " §7(+" . $coins . " monedas)";
            }
        }
        $streak = (int) ($this->db->getMeta("desafios:racha:" . $id) ?? "0");
        $lines[] = "";
        $lines[] = $done === self::PER_DAY ? "§a¡Hiciste todos los de hoy! Mañana hay desafíos nuevos."
            : "§6Si hacés los 3, ganás " . (self::ALL_BONUS + min(self::STREAK_MAX, $streak * self::STREAK_STEP)) . " monedas de premio extra.";
        if ($streak > 0) {
            $lines[] = "§bDías seguidos con los 3 desafíos: " . $streak;
        }
        $lines[] = "§7Cada día a la medianoche aparecen 3 desafíos nuevos.";
        return $lines;
    }
}
