<?php
declare(strict_types=1);

namespace App\Apps\Engine\Database;

final class Schema
{
    /**
     * Create a schema helper bound to a connection.
     *
     * @param Connection $connection Database connection to use.
     * @return void
     */
    public function __construct(private Connection $connection)
    {
    }

    /**
     * Create a table if it does not already exist.
     *
     * @param string $table Table name.
     * @param callable $define Callback receiving a TableDefinition.
     * @return void
     */
    public function create(string $table, callable $define): void
    {
        $definition = new TableDefinition();
        $define($definition);
        $this->connection->execute(
            'CREATE TABLE IF NOT EXISTS ' . $this->connection->quoteIdentifier($table) . ' (' . $definition->toSql($this->connection) . ')'
        );
    }

    /**
     * Add a single column to an existing table.
     *
     * @param string $table Table name.
     * @param callable $define Callback describing the column to add.
     * @return void
     */
    public function addColumn(string $table, callable $define): void
    {
        $definition = new TableDefinition();
        $define($definition);
        $this->connection->execute(
            'ALTER TABLE ' . $this->connection->quoteIdentifier($table)
            . ' ADD COLUMN ' . $definition->toColumnSql($this->connection)
        );
    }

    /**
     * Check whether a table exists.
     *
     * @param string $table Table name.
     * @return bool
     */
    public function hasTable(string $table): bool
    {
        return $this->connection->tableExists($table);
    }

    /**
     * Check whether a column exists in a table.
     *
     * @param string $table Table name.
     * @param string $column Column name.
     * @return bool
     */
    public function hasColumn(string $table, string $column): bool
    {
        // SQLite exposes columns through PRAGMA table_info.
        if ($this->connection->driver() === 'sqlite') {
            $columns = $this->connection->select('PRAGMA table_info(' . $this->connection->quoteIdentifier($table) . ')');
            return in_array($column, array_column($columns, 'name'), true);
        }

        // Query the MySQL information schema.
        if ($this->connection->driver() === 'mysql') {
            return $this->connection->select(
                'SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = :table AND column_name = :column',
                ['table' => $table, 'column' => $column]
            ) !== [];
        }

        // Fall back to the PostgreSQL catalog.
        return $this->connection->select(
            'SELECT column_name FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = :table AND column_name = :column',
            ['table' => $table, 'column' => $column]
        ) !== [];
    }
}
