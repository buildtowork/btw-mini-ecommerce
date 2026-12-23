<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Database;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Forward-only SQL migration runner.
 *
 * - Applies `database/migrations/*.sql` in filename order.
 * - Tracks applied files in the `migrations` table.
 * - Refuses destructive statements (DROP TABLE, TRUNCATE, unqualified DELETE)
 *   so live data cannot be wiped by a migration.
 * - Migration files must be idempotent (CREATE TABLE IF NOT EXISTS, INSERT IGNORE)
 *   because MySQL commits DDL statements immediately.
 */
final class Migrator
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $directory,
    ) {
    }

    public function ensureTable(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                migration VARCHAR(191) NOT NULL,
                applied_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY migrations_migration_unique (migration)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /**
     * @return list<string>
     */
    public function applied(): array
    {
        $this->ensureTable();
        $stmt = $this->pdo->query('SELECT migration FROM migrations ORDER BY migration ASC');
        if ($stmt === false) {
            return [];
        }

        return array_map(
            static fn (array $row): string => (string) $row['migration'],
            $stmt->fetchAll()
        );
    }

    /**
     * @return list<string>
     */
    public function available(): array
    {
        $files = glob(rtrim($this->directory, '/\\') . '/*.sql');
        if ($files === false) {
            return [];
        }
        $names = array_map(static fn (string $file): string => basename($file), $files);
        sort($names, SORT_STRING);

        return array_values($names);
    }

    /**
     * @return list<string>
     */
    public function pending(): array
    {
        $applied = $this->applied();

        return array_values(array_diff($this->available(), $applied));
    }

    /**
     * @param (callable(string): void)|null $onApplied
     *
     * @return list<string> migrations applied during this run
     */
    public function migrate(?callable $onApplied = null): array
    {
        $appliedNow = [];

        foreach ($this->pending() as $file) {
            $path = rtrim($this->directory, '/\\') . '/' . $file;
            $sql = file_get_contents($path);
            if ($sql === false) {
                throw new RuntimeException('Cannot read migration: ' . $file);
            }

            $statements = $this->splitStatements($sql);
            if ($statements === []) {
                throw new RuntimeException('Migration has no SQL statements: ' . $file);
            }
            foreach ($statements as $index => $statement) {
                if ($this->isDestructive($statement)) {
                    throw new RuntimeException(sprintf(
                        'Migration %s statement #%d looks destructive (DROP/TRUNCATE/rename/unqualified DELETE). Refused for safety; apply it manually after an explicit approval and a backup.',
                        $file,
                        $index + 1
                    ));
                }
            }

            try {
                foreach ($statements as $statement) {
                    $this->pdo->exec($statement);
                }
                $stmt = $this->pdo->prepare('INSERT INTO migrations (migration, applied_at) VALUES (:migration, :applied_at)');
                $stmt->execute(['migration' => $file, 'applied_at' => date('Y-m-d H:i:s')]);
            } catch (Throwable $e) {
                throw new RuntimeException('Migration failed (' . $file . '): ' . $e->getMessage(), 0, $e);
            }

            $appliedNow[] = $file;
            if ($onApplied !== null) {
                $onApplied($file);
            }
        }

        return $appliedNow;
    }

    private function isDestructive(string $statement): bool
    {
        $normalized = preg_replace('/\s+/', ' ', trim($statement)) ?? $statement;
        if (preg_match('/\b(DROP\s+(TABLE|DATABASE|SCHEMA)|TRUNCATE|RENAME\s+TABLE)\b/i', $normalized) === 1) {
            return true;
        }
        if (preg_match('/\bDELETE\s+FROM\b/i', $normalized) === 1 && preg_match('/\bWHERE\b/i', $normalized) !== 1) {
            return true;
        }

        return false;
    }

    /**
     * Split a migration file into statements. Every statement ends with `;` at
     * the end of a line. Line comments start with `--` or `#`.
     *
     * @return list<string>
     */
    private function splitStatements(string $sql): array
    {
        $sql = preg_replace('/\/\*.*?\*\//s', '', $sql) ?? $sql;
        $lines = preg_split('/\R/', $sql);
        if ($lines === false) {
            return [];
        }

        $statements = [];
        $buffer = '';
        foreach ($lines as $line) {
            $trimmed = ltrim($line);
            if (str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#')) {
                continue;
            }
            $buffer .= $line . "\n";
            if (str_ends_with(rtrim($line), ';')) {
                $statement = rtrim(trim($buffer), ';');
                if ($statement !== '') {
                    $statements[] = $statement;
                }
                $buffer = '';
            }
        }
        $remaining = trim($buffer);
        if ($remaining !== '') {
            $statements[] = rtrim($remaining, ';');
        }

        return $statements;
    }
}
