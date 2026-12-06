<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Storage;

use PDO;

/**
 * Persistencia SQLite. Clave de jugador = ID estable (XUID autenticado), nunca el nombre visible.
 * Todas las recompensas pasan por award(): una (xuid, ref) solo se paga una vez.
 */
final class Database {

    private const SCHEMA_VERSION = 3;

    private PDO $pdo;

    public function __construct(string $file) {
        $this->pdo = new PDO("sqlite:" . $file);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec("PRAGMA journal_mode=WAL");
        $this->pdo->exec("PRAGMA foreign_keys=ON");
        $this->migrate();
    }

    private function migrate(): void {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS meta (k TEXT PRIMARY KEY, v TEXT NOT NULL)");
        $row = $this->pdo->query("SELECT v FROM meta WHERE k='schema_version'")->fetchColumn();
        $current = $row === false ? 0 : (int) $row;
        if ($current > self::SCHEMA_VERSION) {
            throw new \RuntimeException("La base de datos es más nueva que este plugin (v$current).");
        }
        if ($current < 1) {
            $this->pdo->beginTransaction();
            $this->pdo->exec("CREATE TABLE players (
                xuid TEXT PRIMARY KEY,
                name TEXT NOT NULL,
                coins INTEGER NOT NULL DEFAULT 0 CHECK (coins >= 0),
                first_seen INTEGER NOT NULL,
                last_seen INTEGER NOT NULL
            )");
            $this->pdo->exec("CREATE TABLE stamps (
                xuid TEXT NOT NULL REFERENCES players(xuid),
                province TEXT NOT NULL,
                ts INTEGER NOT NULL,
                PRIMARY KEY (xuid, province)
            )");
            $this->pdo->exec("CREATE TABLE ledger (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                xuid TEXT NOT NULL REFERENCES players(xuid),
                delta INTEGER NOT NULL,
                reason TEXT NOT NULL,
                ref TEXT NOT NULL,
                ts INTEGER NOT NULL,
                UNIQUE (xuid, ref)
            )");
            $this->pdo->exec("INSERT OR REPLACE INTO meta (k, v) VALUES ('schema_version', '1')");
            $this->pdo->commit();
        }
        if ($current < 2) {
            $this->pdo->beginTransaction();
            $this->pdo->exec("CREATE TABLE quest_steps (
                xuid TEXT NOT NULL REFERENCES players(xuid),
                quest_id TEXT NOT NULL,
                step_id TEXT NOT NULL,
                ts INTEGER NOT NULL,
                PRIMARY KEY (xuid, quest_id, step_id)
            )");
            $this->pdo->exec("CREATE TABLE quest_done (
                xuid TEXT NOT NULL REFERENCES players(xuid),
                quest_id TEXT NOT NULL,
                ts INTEGER NOT NULL,
                PRIMARY KEY (xuid, quest_id)
            )");
            $this->pdo->exec("CREATE TABLE achievements (
                xuid TEXT NOT NULL REFERENCES players(xuid),
                ach_id TEXT NOT NULL,
                ts INTEGER NOT NULL,
                PRIMARY KEY (xuid, ach_id)
            )");
            $this->pdo->exec("CREATE TABLE walk (
                xuid TEXT NOT NULL REFERENCES players(xuid),
                quest_id TEXT NOT NULL,
                step_id TEXT NOT NULL,
                meters REAL NOT NULL DEFAULT 0,
                PRIMARY KEY (xuid, quest_id, step_id)
            )");
            $this->pdo->exec("INSERT OR REPLACE INTO meta (k, v) VALUES ('schema_version', '2')");
            $this->pdo->commit();
        }
        if ($current < 3) {
            $this->pdo->beginTransaction();
            $this->pdo->exec("CREATE TABLE purchases (
                xuid TEXT NOT NULL REFERENCES players(xuid),
                item_id TEXT NOT NULL,
                cost INTEGER NOT NULL,
                ts INTEGER NOT NULL,
                PRIMARY KEY (xuid, item_id)
            )");
            $this->pdo->exec("INSERT OR REPLACE INTO meta (k, v) VALUES ('schema_version', '3')");
            $this->pdo->commit();
        }
    }

    /** Crea el jugador si no existe; si existe actualiza nombre y última visita. Devuelve true si es nuevo. */
    public function touchPlayer(string $xuid, string $name): bool {
        $now = time();
        $exists = $this->has($xuid);
        if ($exists) {
            $st = $this->pdo->prepare("UPDATE players SET name=?, last_seen=? WHERE xuid=?");
            $st->execute([$name, $now, $xuid]);
        } else {
            $st = $this->pdo->prepare("INSERT INTO players (xuid, name, coins, first_seen, last_seen) VALUES (?,?,0,?,?)");
            $st->execute([$xuid, $name, $now, $now]);
        }
        return !$exists;
    }

    public function has(string $xuid): bool {
        $st = $this->pdo->prepare("SELECT 1 FROM players WHERE xuid=?");
        $st->execute([$xuid]);
        return $st->fetchColumn() !== false;
    }

    public function coins(string $xuid): int {
        $st = $this->pdo->prepare("SELECT coins FROM players WHERE xuid=?");
        $st->execute([$xuid]);
        $v = $st->fetchColumn();
        return $v === false ? 0 : (int) $v;
    }

    /**
     * Paga una recompensa una sola vez por (xuid, ref). Atómico: ledger y saldo cambian juntos.
     * @return bool true si se pagó ahora; false si ya estaba pagada (o el jugador no existe).
     */
    public function award(string $xuid, int $amount, string $reason, string $ref): bool {
        if ($amount <= 0 || !$this->has($xuid)) {
            return false;
        }
        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare("INSERT OR IGNORE INTO ledger (xuid, delta, reason, ref, ts) VALUES (?,?,?,?,?)");
            $st->execute([$xuid, $amount, $reason, $ref, time()]);
            $paid = $st->rowCount() === 1;
            if ($paid) {
                $up = $this->pdo->prepare("UPDATE players SET coins = coins + ? WHERE xuid=?");
                $up->execute([$amount, $xuid]);
            }
            $this->pdo->commit();
            return $paid;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** Registra el sello. true si es la primera vez. */
    public function addStamp(string $xuid, string $province): bool {
        $st = $this->pdo->prepare("INSERT OR IGNORE INTO stamps (xuid, province, ts) VALUES (?,?,?)");
        $st->execute([$xuid, $province, time()]);
        return $st->rowCount() === 1;
    }

    /** @return list<string> */
    public function stamps(string $xuid): array {
        $st = $this->pdo->prepare("SELECT province FROM stamps WHERE xuid=? ORDER BY ts");
        $st->execute([$xuid]);
        return array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    // ---- misiones y logros (cada "marcar" devuelve true solo la primera vez)

    public function stepDone(string $xuid, string $quest, string $step): bool {
        $st = $this->pdo->prepare("SELECT 1 FROM quest_steps WHERE xuid=? AND quest_id=? AND step_id=?");
        $st->execute([$xuid, $quest, $step]);
        return $st->fetchColumn() !== false;
    }

    public function markStep(string $xuid, string $quest, string $step): bool {
        $st = $this->pdo->prepare("INSERT OR IGNORE INTO quest_steps (xuid, quest_id, step_id, ts) VALUES (?,?,?,?)");
        $st->execute([$xuid, $quest, $step, time()]);
        return $st->rowCount() === 1;
    }

    public function questDone(string $xuid, string $quest): bool {
        $st = $this->pdo->prepare("SELECT 1 FROM quest_done WHERE xuid=? AND quest_id=?");
        $st->execute([$xuid, $quest]);
        return $st->fetchColumn() !== false;
    }

    public function finishQuest(string $xuid, string $quest): bool {
        $st = $this->pdo->prepare("INSERT OR IGNORE INTO quest_done (xuid, quest_id, ts) VALUES (?,?,?)");
        $st->execute([$xuid, $quest, time()]);
        return $st->rowCount() === 1;
    }

    /** @return list<string> */
    public function completedQuests(string $xuid): array {
        $st = $this->pdo->prepare("SELECT quest_id FROM quest_done WHERE xuid=?");
        $st->execute([$xuid]);
        return array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    public function unlock(string $xuid, string $ach): bool {
        if (!$this->has($xuid)) {
            return false;
        }
        $st = $this->pdo->prepare("INSERT OR IGNORE INTO achievements (xuid, ach_id, ts) VALUES (?,?,?)");
        $st->execute([$xuid, $ach, time()]);
        return $st->rowCount() === 1;
    }

    /** @return list<string> */
    public function achievements(string $xuid): array {
        $st = $this->pdo->prepare("SELECT ach_id FROM achievements WHERE xuid=? ORDER BY ts");
        $st->execute([$xuid]);
        return array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Suma metros caminados y devuelve el total acumulado del paso. */
    public function addWalk(string $xuid, string $quest, string $step, float $meters): float {
        $st = $this->pdo->prepare("INSERT INTO walk (xuid, quest_id, step_id, meters) VALUES (?,?,?,?)
            ON CONFLICT(xuid, quest_id, step_id) DO UPDATE SET meters = meters + excluded.meters");
        $st->execute([$xuid, $quest, $step, $meters]);
        $q = $this->pdo->prepare("SELECT meters FROM walk WHERE xuid=? AND quest_id=? AND step_id=?");
        $q->execute([$xuid, $quest, $step]);
        return (float) $q->fetchColumn();
    }

    /**
     * Compra un artículo (uno por jugador). Atómico: saldo, compra y libro mayor cambian juntos.
     * @return string "ok" | "pobre" (no alcanzan las monedas) | "ya_lo_tiene" | "sin_jugador" | "precio_invalido"
     */
    public function buy(string $xuid, string $itemId, int $cost): string {
        if ($cost <= 0) {
            return "precio_invalido";
        }
        if (!$this->has($xuid)) {
            return "sin_jugador";
        }
        $this->pdo->beginTransaction();
        try {
            if ($this->owns($xuid, $itemId)) {
                $this->pdo->rollBack();
                return "ya_lo_tiene";
            }
            if ($this->coins($xuid) < $cost) {
                $this->pdo->rollBack();
                return "pobre";
            }
            $this->pdo->prepare("INSERT INTO purchases (xuid, item_id, cost, ts) VALUES (?,?,?,?)")->execute([$xuid, $itemId, $cost, time()]);
            $this->pdo->prepare("UPDATE players SET coins = coins - ? WHERE xuid=?")->execute([$cost, $xuid]);
            $this->pdo->prepare("INSERT INTO ledger (xuid, delta, reason, ref, ts) VALUES (?,?,?,?,?)")->execute([$xuid, -$cost, "compra " . $itemId, "buy:" . $itemId, time()]);
            $this->pdo->commit();
            return "ok";
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function owns(string $xuid, string $itemId): bool {
        $st = $this->pdo->prepare("SELECT 1 FROM purchases WHERE xuid=? AND item_id=?");
        $st->execute([$xuid, $itemId]);
        return $st->fetchColumn() !== false;
    }

    public function getMeta(string $key): ?string {
        $st = $this->pdo->prepare("SELECT v FROM meta WHERE k=?");
        $st->execute([$key]);
        $v = $st->fetchColumn();
        return $v === false ? null : (string) $v;
    }

    public function setMeta(string $key, string $value): void {
        $this->pdo->prepare("INSERT OR REPLACE INTO meta (k, v) VALUES (?, ?)")->execute([$key, $value]);
    }

    public function close(): void {
        $this->pdo->exec("PRAGMA wal_checkpoint(TRUNCATE)");
        unset($this->pdo);
    }
}
