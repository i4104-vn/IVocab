<?php
declare(strict_types=1);

namespace App\Apps\Engine\Database;

use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

final class Connection
{
    private function __construct(private PDO $pdo, private string $driver)
    {
    }

    public static function fromConfig(array $config): self
    {
        $driver = strtolower((string) ($config['driver'] ?? 'sqlite'));
        $root = dirname(__DIR__, 4);

        if ($driver === 'sqlite') {
            $database = (string) ($config['database'] ?? 'storage/database.sqlite');
            $database = $database === ':memory:' || str_starts_with($database, 'file:') || self::isAbsolutePath($database)
                ? $database
                : $root . DIRECTORY_SEPARATOR . $database;
            $directory = dirname($database);

            if ($database !== ':memory:' && !str_starts_with($database, 'file:') && !is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
                throw new RuntimeException('Unable to create the SQLite storage directory.');
            }

            $dsn = 'sqlite:' . $database;
        }

        if ($driver === 'mysql') {
            $port = trim((string) ($config['port'] ?? ''));
            $dsn = 'mysql:host=' . ($config['host'] ?? '127.0.0.1')
                . ($port === '' ? '' : ';port=' . $port)
                . ';dbname=' . ($config['name'] ?? '') . ';charset=utf8mb4';
        }

        if ($driver === 'pgsql') {
            $port = trim((string) ($config['port'] ?? ''));
            $dsn = 'pgsql:host=' . ($config['host'] ?? '127.0.0.1')
                . ($port === '' ? '' : ';port=' . $port)
                . ';dbname=' . ($config['name'] ?? '');
        }

        if (!in_array($driver, ['sqlite', 'mysql', 'pgsql'], true)) {
            throw new RuntimeException('DB_CONNECTION must be sqlite, mysql or pgsql.');
        }

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ];

        if ($driver === 'mysql') {
            $options[PDO::ATTR_EMULATE_PREPARES] = false;
        }

        try {
            $pdo = new PDO($dsn, (string) ($config['user'] ?? ''), (string) ($config['password'] ?? ''), $options);
            if ($driver === 'sqlite') {
                $pdo->exec('PRAGMA foreign_keys = ON');
            }
        } catch (PDOException $exception) {
            throw new RuntimeException('Unable to connect to the configured database.', 0, $exception);
        }

        return new self($pdo, $driver);
    }

    public function driver(): string
    {
        return $this->driver;
    }

    public function quoteIdentifier(string $identifier): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $identifier)) {
            throw new RuntimeException('Invalid database identifier.');
        }

        return $this->driver === 'mysql' ? '`' . $identifier . '`' : '"' . $identifier . '"';
    }

    public function select(string $statement, array $bindings = []): array
    {
        return $this->prepareAndExecute($statement, $bindings)->fetchAll();
    }

    public function execute(string $statement, array $bindings = []): int
    {
        $query = $this->prepareAndExecute($statement, $bindings);
        return $query->rowCount();
    }

    public function insert(string $table, array $values): int|string
    {
        if ($values === []) {
            throw new RuntimeException('Cannot insert an empty record.');
        }

        $columns = array_keys($values);
        $quoted = array_map($this->quoteIdentifier(...), $columns);
        $placeholders = array_map(static fn (int $index): string => ':v' . $index, array_keys(array_values($values)));
        $statement = 'INSERT INTO ' . $this->quoteIdentifier($table)
            . ' (' . implode(', ', $quoted) . ') VALUES (' . implode(', ', $placeholders) . ')';

        if ($this->driver === 'pgsql') {
            $statement .= ' RETURNING ' . $this->quoteIdentifier('id');
            return (string) $this->select($statement, self::indexedBindings($values))[0]['id'];
        }

        $this->execute($statement, self::indexedBindings($values));
        return (string) $this->pdo->lastInsertId();
    }

    public function tableExists(string $table): bool
    {
        if ($this->driver === 'sqlite') {
            return $this->select("SELECT name FROM sqlite_master WHERE type = 'table' AND name = :name", ['name' => $table]) !== [];
        }

        if ($this->driver === 'mysql') {
            return $this->select('SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :name', ['name' => $table]) !== [];
        }

        return $this->select('SELECT to_regclass(:name) AS table_name', ['name' => $table])[0]['table_name'] !== null;
    }

    public function transaction(callable $callback): mixed
    {
        $this->pdo->beginTransaction();

        try {
            $result = $callback($this);
            $this->pdo->commit();
            return $result;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    private static function indexedBindings(array $values): array
    {
        $bindings = [];

        foreach (array_values($values) as $index => $value) {
            $bindings['v' . $index] = $value;
        }

        return $bindings;
    }

    private function prepareAndExecute(string $statement, array $bindings): PDOStatement
    {
        $query = $this->pdo->prepare($statement);

        foreach ($bindings as $key => $value) {
            if (!is_scalar($value) && $value !== null) {
                throw new RuntimeException('Database values must be scalar.');
            }

            $parameter = is_int($key) ? $key + 1 : ':' . ltrim((string) $key, ':');
            $type = match (true) {
                $value === null => PDO::PARAM_NULL,
                is_bool($value) => PDO::PARAM_BOOL,
                is_int($value) => PDO::PARAM_INT,
                default => PDO::PARAM_STR
            };
            $query->bindValue($parameter, $value, $type);
        }

        $query->execute();
        return $query;
    }

    private static function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/')
            || str_starts_with($path, '\\\\')
            || (strlen($path) >= 3 && ctype_alpha($path[0]) && $path[1] === ':' && in_array($path[2], ['\\', '/'], true));
    }
}
