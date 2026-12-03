<?php
declare(strict_types=1);

namespace App\Apps\Engine\Database;

final class TableDefinition
{
    private array $columns = [];
    private array $uniqueConstraints = [];
    private array $foreignConstraints = [];

    public function id(): self
    {
        $this->columns[] = ['name' => 'id', 'type' => 'id'];
        return $this;
    }

    public function string(string $name, int $length = 255, bool $nullable = false): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'string', 'length' => max(1, min(4000, $length)), 'nullable' => $nullable];
        return $this;
    }

    public function text(string $name, bool $nullable = false): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'text', 'nullable' => $nullable];
        return $this;
    }

    public function integer(string $name, bool $nullable = false): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'integer', 'nullable' => $nullable];
        return $this;
    }

    public function boolean(string $name, bool $nullable = false): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'boolean', 'nullable' => $nullable];
        return $this;
    }

    public function timestamp(string $name, bool $nullable = false): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'timestamp', 'nullable' => $nullable];
        return $this;
    }

    public function timestamps(): self
    {
        return $this->timestamp('created_at')->timestamp('updated_at');
    }

    public function unique(string ...$columns): self
    {
        $this->uniqueConstraints[] = $columns;
        return $this;
    }

    public function foreign(string $column, string $table, string $target = 'id', string $onDelete = 'CASCADE'): self
    {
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

    public function toSql(Connection $connection): string
    {
        $columns = array_map(fn (array $column): string => $this->columnSql($connection, $column), $this->columns);

        foreach ($this->uniqueConstraints as $constraint) {
            $columns[] = 'UNIQUE (' . implode(', ', array_map($connection->quoteIdentifier(...), $constraint)) . ')';
        }

        foreach ($this->foreignConstraints as $constraint) {
            $columns[] = 'FOREIGN KEY (' . $connection->quoteIdentifier($constraint['column']) . ') REFERENCES '
                . $connection->quoteIdentifier($constraint['table']) . ' (' . $connection->quoteIdentifier($constraint['target']) . ')'
                . ' ON DELETE ' . $constraint['on_delete'];
        }

        return implode(', ', $columns);
    }

    public function toColumnSql(Connection $connection): string
    {
        if (count($this->columns) !== 1) {
            throw new \RuntimeException('An added column must contain exactly one column definition.');
        }

        return $this->columnSql($connection, $this->columns[0]);
    }

    private function columnSql(Connection $connection, array $column): string
    {
        $name = $connection->quoteIdentifier($column['name']);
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
        $nullable = $column['type'] === 'id' || $column['nullable'] ? '' : ' NOT NULL';
        return $name . ' ' . $type . $nullable;
    }
}
