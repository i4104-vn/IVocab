<?php
declare(strict_types=1);

namespace App\Apps\Engine\Database;

final class TableDefinition
{
    private array $columns = [];
    private array $uniqueConstraints = [];
    private array $foreignConstraints = [];

    /**
     * Add an auto-incrementing primary key column.
     *
     * @return self
     */
    public function id(): self
    {
        $this->columns[] = ['name' => 'id', 'type' => 'id'];
        return $this;
    }

    /**
     * Add a bounded string column.
     *
     * @param string $name Column name.
     * @param int $length Maximum length, capped between 1 and 4000.
     * @param bool $nullable Whether the column allows NULL.
     * @return self
     */
    public function string(string $name, int $length = 255, bool $nullable = false): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'string', 'length' => max(1, min(4000, $length)), 'nullable' => $nullable];
        return $this;
    }

    /**
     * Add an unbounded text column.
     *
     * @param string $name Column name.
     * @param bool $nullable Whether the column allows NULL.
     * @return self
     */
    public function text(string $name, bool $nullable = false): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'text', 'nullable' => $nullable];
        return $this;
    }

    /**
     * Add an integer column.
     *
     * @param string $name Column name.
     * @param bool $nullable Whether the column allows NULL.
     * @return self
     */
    public function integer(string $name, bool $nullable = false): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'integer', 'nullable' => $nullable];
        return $this;
    }

    /**
     * Add a boolean column.
     *
     * @param string $name Column name.
     * @param bool $nullable Whether the column allows NULL.
     * @return self
     */
    public function boolean(string $name, bool $nullable = false): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'boolean', 'nullable' => $nullable];
        return $this;
    }

    /**
     * Add a timestamp column.
     *
     * @param string $name Column name.
     * @param bool $nullable Whether the column allows NULL.
     * @return self
     */
    public function timestamp(string $name, bool $nullable = false): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'timestamp', 'nullable' => $nullable];
        return $this;
    }

    /**
     * Add created_at and updated_at timestamp columns.
     *
     * @return self
     */
    public function timestamps(): self
    {
        return $this->timestamp('created_at')->timestamp('updated_at');
    }

    /**
     * Add a unique constraint over the given columns.
     *
     * @param string ...$columns Columns forming the constraint.
     * @return self
     */
    public function unique(string ...$columns): self
    {
        $this->uniqueConstraints[] = $columns;
        return $this;
    }

    /**
     * Add a foreign key constraint with an on-delete action.
     *
     * @param string $column Source column.
     * @param string $table Referenced table.
     * @param string $target Referenced column.
     * @param string $onDelete On-delete action name.
     * @return self
     */
    public function foreign(string $column, string $table, string $target = 'id', string $onDelete = 'CASCADE'): self
    {
        // Validate and normalize the on-delete action.
        $onDelete = strtoupper($onDelete);

        if (!in_array($onDelete, ['CASCADE', 'SET NULL', 'RESTRICT', 'NO ACTION'], true)) {
            throw new \RuntimeException('Unsupported foreign key action.');
        }

        $this->foreignConstraints[] = [
            'column' => $column,
            'table' => $table,
            'target' => $target,
            'on_delete' => $onDelete
        ];
        return $this;
    }

    /**
     * Render the full column and constraint definition list.
     *
     * @param Connection $connection Connection used for quoting.
     * @return string
     */
    public function toSql(Connection $connection): string
    {
        // Render each column definition.
        $columns = array_map(fn (array $column): string => $this->columnSql($connection, $column), $this->columns);

        // Append unique constraints.
        foreach ($this->uniqueConstraints as $constraint) {
            $columns[] = 'UNIQUE (' . implode(', ', array_map($connection->quoteIdentifier(...), $constraint)) . ')';
        }

        // Append foreign key constraints.
        foreach ($this->foreignConstraints as $constraint) {
            $columns[] = 'FOREIGN KEY (' . $connection->quoteIdentifier($constraint['column']) . ') REFERENCES '
                . $connection->quoteIdentifier($constraint['table']) . ' (' . $connection->quoteIdentifier($constraint['target']) . ')'
                . ' ON DELETE ' . $constraint['on_delete'];
        }

        return implode(', ', $columns);
    }

    /**
     * Render SQL for a single added column.
     *
     * @param Connection $connection Connection used for quoting.
     * @return string
     */
    public function toColumnSql(Connection $connection): string
    {
        // Require exactly one column definition.
        if (count($this->columns) !== 1) {
            throw new \RuntimeException('An added column must contain exactly one column definition.');
        }

        return $this->columnSql($connection, $this->columns[0]);
    }

    /**
     * Render the SQL definition for one column.
     *
     * @param Connection $connection Connection used for quoting and driver rules.
     * @param array $column Column definition array.
     * @return string
     */
    private function columnSql(Connection $connection, array $column): string
    {
        // Quote the column name.
        $name = $connection->quoteIdentifier($column['name']);

        // Map the abstract type to a driver-specific type.
        $type = match ($column['type']) {
            'id' => match ($connection->driver()) {
                'mysql' => 'BIGINT AUTO_INCREMENT PRIMARY KEY',
                'pgsql' => 'BIGSERIAL PRIMARY KEY',
                default => 'INTEGER PRIMARY KEY AUTOINCREMENT'
            },
            'string' => 'VARCHAR(' . $column['length'] . ')',
            'text' => 'TEXT',
            'integer' => match ($connection->driver()) {
                'mysql', 'pgsql' => 'BIGINT',
                default => 'INTEGER'
            },
            'boolean' => match ($connection->driver()) {
                'mysql' => 'TINYINT(1)',
                'pgsql' => 'BOOLEAN',
                default => 'INTEGER'
            },
            'timestamp' => match ($connection->driver()) {
                'mysql' => 'DATETIME',
                default => 'TIMESTAMP'
            }
        };

        // Primary keys and nullable columns skip NOT NULL.
        $nullable = $column['type'] === 'id' || $column['nullable'] ? '' : ' NOT NULL';
        return $name . ' ' . $type . $nullable;
    }
}
