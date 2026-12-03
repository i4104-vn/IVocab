<?php
declare(strict_types=1);

namespace App\Apps\Engine\Database;

use RuntimeException;

final class QueryBuilder
{
    private array $conditions = [];
    private array $bindings = [];
    private array $orders = [];
    private ?int $rowLimit = null;
    private int $rowOffset = 0;

    public function __construct(
        private Connection $connection,
        private string $table,
        private string $modelClass,
        private array $fillable
    ) {
    }

    public function where(string $column, mixed $operatorOrValue, mixed $value = null): self
    {
        $operator = func_num_args() === 2 ? '=' : strtoupper((string) $operatorOrValue);
        $value = func_num_args() === 2 ? $operatorOrValue : $value;

        if (!in_array($operator, ['=', '!=', '<>', '>', '>=', '<', '<=', 'LIKE'], true)) {
            throw new RuntimeException('Unsupported comparison operator.');
        }

        if ($value === null) {
            if (!in_array($operator, ['=', '!=', '<>'], true)) {
                throw new RuntimeException('Null only supports equality comparisons.');
            }

            $nullOperator = $operator === '=' ? 'IS NULL' : 'IS NOT NULL';
            $this->conditions[] = $this->connection->quoteIdentifier($column) . ' ' . $nullOperator;
            return $this;
        }

        $placeholder = 'w' . count($this->bindings);
        $this->conditions[] = $this->connection->quoteIdentifier($column) . ' ' . $operator . ' :' . $placeholder;
        $this->bindings[$placeholder] = $value;
        return $this;
    }

    public function whereIn(string $column, array $values): self
    {
        if ($values === []) {
            $this->conditions[] = '1 = 0';
            return $this;
        }

        $placeholders = [];

        foreach ($values as $value) {
            $placeholder = 'w' . count($this->bindings);
            $placeholders[] = ':' . $placeholder;
            $this->bindings[$placeholder] = $value;
        }

        $this->conditions[] = $this->connection->quoteIdentifier($column) . ' IN (' . implode(', ', $placeholders) . ')';
        return $this;
    }

    public function whereAnyLike(array $columns, string $value): self
    {
        if ($columns === []) {
            return $this;
        }

        $conditions = [];

        foreach ($columns as $column) {
            $placeholder = 'w' . count($this->bindings);
            $conditions[] = $this->connection->quoteIdentifier((string) $column) . ' LIKE :' . $placeholder;
            $this->bindings[$placeholder] = '%' . $value . '%';
        }

        $this->conditions[] = '(' . implode(' OR ', $conditions) . ')';
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $direction = strtoupper($direction);

        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            throw new RuntimeException('Sort direction must be ASC or DESC.');
        }

        $this->orders[] = $this->connection->quoteIdentifier($column) . ' ' . $direction;
        return $this;
    }

    public function limit(int $limit): self
    {
        $this->rowLimit = max(0, min(1000, $limit));
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->rowOffset = max(0, $offset);
        return $this;
    }

    public function get(): array
    {
        $sql = 'SELECT * FROM ' . $this->connection->quoteIdentifier($this->table) . $this->whereSql();

        if ($this->orders !== []) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orders);
        }

        if ($this->rowLimit !== null) {
            $sql .= ' LIMIT ' . $this->rowLimit . ' OFFSET ' . $this->rowOffset;
        } elseif ($this->rowOffset > 0) {
            $sql .= ' LIMIT 1000000 OFFSET ' . $this->rowOffset;
        }

        $modelClass = $this->modelClass;
        return array_map(fn (array $row): Model => new $modelClass($this->connection, $row), $this->connection->select($sql, $this->bindings));
    }

    public function first(): ?Model
    {
        $copy = clone $this;
        $copy->limit(1);
        return $copy->get()[0] ?? null;
    }

    public function find(int|string $id): ?Model
    {
        return (clone $this)->where('id', $id)->first();
    }

    public function count(): int
    {
        $sql = 'SELECT COUNT(*) AS aggregate FROM ' . $this->connection->quoteIdentifier($this->table) . $this->whereSql();
        return (int) ($this->connection->select($sql, $this->bindings)[0]['aggregate'] ?? 0);
    }

    public function update(array $values): int
    {
        if ($this->conditions === []) {
            throw new RuntimeException('A condition is required for bulk updates.');
        }

        $values = array_intersect_key($values, array_flip($this->fillable));

        if ($values === []) {
            return 0;
        }

        if (in_array('updated_at', $this->fillable, true)) {
            $values['updated_at'] = date('Y-m-d H:i:s');
        }

        $sets = [];
        $bindings = [];

        foreach ($values as $column => $value) {
            $placeholder = 's' . count($bindings);
            $sets[] = $this->connection->quoteIdentifier((string) $column) . ' = :' . $placeholder;
            $bindings[$placeholder] = $value;
        }

        return $this->connection->execute(
            'UPDATE ' . $this->connection->quoteIdentifier($this->table) . ' SET ' . implode(', ', $sets) . $this->whereSql(),
            $bindings + $this->bindings
        );
    }

    public function delete(): int
    {
        if ($this->conditions === []) {
            throw new RuntimeException('A condition is required for bulk deletion.');
        }

        return $this->connection->execute(
            'DELETE FROM ' . $this->connection->quoteIdentifier($this->table) . $this->whereSql(),
            $this->bindings
        );
    }

    private function whereSql(): string
    {
        return $this->conditions === [] ? '' : ' WHERE ' . implode(' AND ', $this->conditions);
    }
}
