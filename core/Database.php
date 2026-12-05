<?php
declare(strict_types=1);

namespace Core;

use PDO;
use PDOStatement;

/**
 * Thin PDO wrapper. EVERY query is a real (server-side) prepared statement.
 * Use positional "?" placeholders (named placeholders cannot be repeated when
 * native prepares are on).
 */
final class Database
{
    private static ?self $instance = null;
    private PDO $pdo;

    private function __construct()
    {
        $c   = App::config('database');
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $c['host'], (int)$c['port'], $c['database'], $c['charset'] ?? 'utf8mb4');
        try {
            $this->pdo = new PDO($dsn, $c['username'], $c['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (\PDOException $e) {
            // Never leak credentials / host details to the browser.
            Logger::error('DB connection failed: ' . $e->getMessage());
            throw new \RuntimeException('Database connection failed.');
        }
        $this->pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        // Keep MySQL NOW()/CURRENT_TIMESTAMP in the same zone as PHP
        $offset = (new \DateTimeImmutable('now', new \DateTimeZone((string)App::config('app.timezone', 'UTC'))))->format('P');
        $this->pdo->exec("SET time_zone = '" . $offset . "'");
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    public function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        foreach (array_values($params) as $i => $v) {
            $type = match (true) {
                is_int($v)  => PDO::PARAM_INT,
                is_bool($v) => PDO::PARAM_BOOL,
                $v === null => PDO::PARAM_NULL,
                default     => PDO::PARAM_STR,
            };
            $stmt->bindValue($i + 1, $v, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    public function fetchAll(string $sql, array $params = []): array { return $this->query($sql, $params)->fetchAll(); }

    public function fetch(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public function fetchColumn(string $sql, array $params = []): mixed
    {
        $v = $this->query($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    /** Executes a write statement, returns affected rows. */
    public function execute(string $sql, array $params = []): int { return $this->query($sql, $params)->rowCount(); }

    public function lastInsertId(): int { return (int)$this->pdo->lastInsertId(); }

    public function beginTransaction(): void { $this->pdo->beginTransaction(); }
    public function rollBack(): void { if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); } }

    public function inTransaction(): bool { return $this->pdo->inTransaction(); }

    /** Run $fn atomically; commits on success, rolls back and rethrows on failure. */
    public function transaction(callable $fn): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $fn($this); // already inside a transaction (nested call)
        }
        $this->pdo->beginTransaction();
        try {
            $result = $fn($this);
            $this->pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Builds "?,?,?" for IN (...) lists. */
    public static function placeholders(array $values): string
    {
        return implode(',', array_fill(0, count($values), '?'));
    }
}
