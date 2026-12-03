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

    /**
     * Create a query builder for a table and model class.
     *
     * @param Connection $connection Database connection to use.
     * @param string $table Table to query.
     * @param string $modelClass Model class used for hydration.
     * @param array $fillable Columns allowed in write operations.
     * @return void
     */
    public function __construct(
        private Connection $connection,
        private string $table,
        private string $modelClass,
        private array $fillable
    ) {
    }

    /**
     * Add a WHERE clause comparing a column against a value.
     *
     * Supports the two-argument form ($column, $value) and the operator form.
     *
     * @param string $column Column name.
     * @param mixed $operatorOrValue Value, or operator when $value given.
     * @param mixed $value Comparison value when an operator is used.
     * @return self
     */
    public function where(string $column, mixed $operatorOrValue, mixed $value = null): self
    {
        // Resolve operator and value from the argument count.
        $operator = func_num_args() === 2 ? '=' : strtoupper((string) $operatorOrValue);
        $value = func_num_args() === 2 ? $operatorOrValue : $value;

        // Reject unsupported operators.
        if (!in_array($operator, ['=', '!=', '<>', '>', '>=', '<', '<=', 'LIKE'], true)) {
            throw new RuntimeException('Unsupported comparison operator.');
        }

        // Compare against NULL without a binding.
        if ($value === null) {
            if (!in_array($operator, ['=', '!=', '<>'], true)) {
                throw new RuntimeException('Null only supports equality comparisons.');
            }

            $nullOperator = $operator === '=' ? 'IS NULL' : 'IS NOT NULL';
            $this->conditions[] = $this->connection->quoteIdentifier($column) . ' ' . $nullOperator;
            return $this;
        }

        // Bind the value under a unique placeholder.
        $placeholder = 'w' . count($this->bindings);
        $this->conditions[] = $this->connection->quoteIdentifier($column) . ' ' . $operator . ' :' . $placeholder;
        $this->bindings[$placeholder] = $value;
        return $this;
    }

    /**
     * Add a WHERE column IN (...) condition.
     *
     * @param string $column Column name.
     * @param array $values Allowed values; an empty list matches nothing.
     * @return self
     */
    public function whereIn(string $column, array $values): self
    {
        // An empty list matches no rows.
        if ($values === []) {
            $this->conditions[] = '1 = 0';
            return $this;
        }

        // Bind each allowed value.
        $placeholders = [];

        foreach ($values as $value) {
            $placeholder = 'w' . count($this->bindings);
            $placeholders[] = ':' . $placeholder;
            $this->bindings[$placeholder] = $value;
        }

        $this->conditions[] = $this->connection->quoteIdentifier($column) . ' IN (' . implode(', ', $placeholders) . ')';
        return $this;
    }

    /**
     * Add OR-ed LIKE conditions across several columns.
     *
     * @param array $columns Columns to search.
     * @param string $value Substring each column must contain.
     * @return self
     */
    public function whereAnyLike(array $columns, string $value): self
    {
        if ($columns === []) {
            return $this;
        }

        // Match any column containing the value.
        $conditions = [];

        foreach ($columns as $column) {
            $placeholder = 'w' . count($this->bindings);
            $conditions[] = $this->connection->quoteIdentifier((string) $column) . ' LIKE :' . $placeholder;
            $this->bindings[$placeholder] = '%' . $value . '%';
        }

        $this->conditions[] = '(' . implode(' OR ', $conditions) . ')';
        return $this;
    }

    /**
     * Add an ORDER BY clause to the query.
     *
     * @param string $column Column to sort by.
     * @param string $direction Sort direction, ASC or DESC.
     * @return self
     */
    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        // Validate and normalize the direction.
        $direction = strtoupper($direction);

        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            throw new RuntimeException('Sort direction must be ASC or DESC.');
        }

        $this->orders[] = $this->connection->quoteIdentifier($column) . ' ' . $direction;
        return $this;
    }

    /**
     * Limit the number of returned rows, capped at 1000.
     *
     * @param int $limit Maximum row count.
     * @return self
     */
    public function limit(int $limit): self
    {
        $this->rowLimit = max(0, min(1000, $limit));
        return $this;
    }

    /**
     * Skip the given number of rows before fetching.
     *
     * @param int $offset Number of rows to skip.
     * @return self
     */
    public function offset(int $offset): self
    {
        $this->rowOffset = max(0, $offset);
        return $this;
    }

    /**
     * Execute the query and hydrate matching models.
     *
     * @return array
     */
    public function get(): array
    {
        // Build the base SELECT.
        $sql = 'SELECT * FROM ' . $this->connection->quoteIdentifier($this->table) . $this->whereSql();

        // Apply ordering and windowing.
        if ($this->orders !== []) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orders);
        }

        if ($this->rowLimit !== null) {
            $sql .= ' LIMIT ' . $this->rowLimit . ' OFFSET ' . $this->rowOffset;
        } elseif ($this->rowOffset > 0) {
            $sql .= ' LIMIT 1000000 OFFSET ' . $this->rowOffset;
        }

        // Hydrate rows into model instances.
        $modelClass = $this->modelClass;
        return array_map(fn (array $row): Model => new $modelClass($this->connection, $row), $this->connection->select($sql, $this->bindings));
    }

    /**
     * Get the first matching model, or null when none match.
     *
     * @return Model|null
     */
    public function first(): ?Model
    {
        $copy = clone $this;
        $copy->limit(1);
        return $copy->get()[0] ?? null;
    }

    /**
     * Find a model by its primary key.
     *
     * @param int|string $id Primary key value.
     * @return Model|null
     */
    public function find(int|string $id): ?Model
    {
        return (clone $this)->where('id', $id)->first();
    }

    /**
     * Count rows matching the current conditions.
     *
     * @return int
     */
    public function count(): int
    {
        $sql = 'SELECT COUNT(*) AS aggregate FROM ' . $this->connection->quoteIdentifier($this->table) . $this->whereSql();
        return (int) ($this->connection->select($sql, $this->bindings)[0]['aggregate'] ?? 0);
    }

    /**
     * Update matching rows with the given values.
     *
     * @param array $values Column values keyed by column name.
     * @return int Number of updated rows.
     */
    public function update(array $values): int
    {
        // Require conditions to avoid full-table updates.
        if ($this->conditions === []) {
            throw new RuntimeException('A condition is required for bulk updates.');
        }

        // Keep only fillable columns.
        $values = array_intersect_key($values, array_flip($this->fillable));

        if ($values === []) {
            return 0;
        }

        // Refresh the updated timestamp when tracked.
        if (in_array('updated_at', $this->fillable, true)) {
            $values['updated_at'] = date('Y-m-d H:i:s');
        }

        // Build the SET clause and its bindings.
        $sets = [];
        $bindings = [];

        foreach ($values as $column => $value) {
            $placeholder = 's' . count($bindings);
            $sets[] = $this->connection->quoteIdentifier((string) $column) . ' = :' . $placeholder;
            $bindings[$placeholder] = $value;
        }

        // Run the UPDATE statement.
        return $this->connection->execute(
            'UPDATE ' . $this->connection->quoteIdentifier($this->table) . ' SET ' . implode(', ', $sets) . $this->whereSql(),
            $bindings + $this->bindings
        );
    }

    /**
     * Delete rows matching the current conditions.
     *
     * @return int Number of deleted rows.
     */
    public function delete(): int
    {
        // Require conditions to avoid full-table deletion.
        if ($this->conditions === []) {
            throw new RuntimeException('A condition is required for bulk deletion.');
        }

        return $this->connection->execute(
            'DELETE FROM ' . $this->connection->quoteIdentifier($this->table) . $this->whereSql(),
            $this->bindings
        );
    }

    /**
     * Build the WHERE clause from accumulated conditions.
     *
     * @return string
     */
    private function whereSql(): string
    {
        return $this->conditions === [] ? '' : ' WHERE ' . implode(' AND ', $this->conditions);
    }
}
