<?php
declare(strict_types=1);

namespace App\Apps\Engine\Database;

final class Schema
{
    public function __construct(private Connection $connection)
    {
    }

    public function create(string $table, callable $define): void
    {
        $definition = new TableDefinition();
        $define($definition);
        $this->connection->execute(
            'CREATE TABLE IF NOT EXISTS ' . $this->connection->quoteIdentifier($table) . ' (' . $definition->toSql($this->connection) . ')'
        );
    }

    public function addColumn(string $table, callable $define): void
    {
        $definition = new TableDefinition();
        $define($definition);
        $this->connection->execute(
            'ALTER TABLE ' . $this->connection->quoteIdentifier($table)
            . ' ADD COLUMN ' . $definition->toColumnSql($this->connection)
        );
    }

    public function hasTable(string $table): bool
    {
        return $this->connection->tableExists($table);
    }

    public function hasColumn(string $table, string $column): bool
    {
        if ($this->connection->driver() === 'sqlite') {
            $columns = $this->connection->select('PRAGMA table_info(' . $this->connection->quoteIdentifier($table) . ')');
            return in_array($column, array_column($columns, 'name'), true);
        }

        if ($this->connection->driver() === 'mysql') {
            return $this->connection->select(
                'SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = :table AND column_name = :column',
                ['table' => $table, 'column' => $column]
            ) !== [];
        }

        return $this->connection->select(
            'SELECT column_name FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = :table AND column_name = :column',
            ['table' => $table, 'column' => $column]
        ) !== [];
    }
}
