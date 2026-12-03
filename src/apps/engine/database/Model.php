<?php
declare(strict_types=1);

namespace App\Apps\Engine\Database;

use JsonSerializable;
use RuntimeException;

abstract class Model implements JsonSerializable
{
    protected static string $table = '';
    protected static array $fillable = [];
    protected static bool $timestamps = true;

    /**
     * Create a model bound to a connection with initial attributes.
     *
     * @param Connection $connection Database connection to use.
     * @param array $attributes Initial attribute values.
     * @return void
     */
    public function __construct(protected Connection $connection, protected array $attributes = [])
    {
    }

    /**
     * Create a query builder scoped to this model's table.
     *
     * @return QueryBuilder
     */
    public function query(): QueryBuilder
    {
        $fillable = static::$timestamps ? array_merge(static::$fillable, ['updated_at']) : static::$fillable;
        return new QueryBuilder($this->connection, static::$table, static::class, $fillable);
    }

    /**
     * Insert a new record and return the hydrated model.
     *
     * @param array $attributes Fillable attribute values.
     * @return static
     */
    public function create(array $attributes): static
    {
        // Keep only fillable columns.
        $values = $this->fillableValues($attributes, true);

        if ($values === []) {
            throw new RuntimeException('No fillable values were provided.');
        }

        // Insert and hydrate the stored row.
        $id = $this->connection->insert(static::$table, $values);
        return $this->query()->find($id) ?? new static($this->connection, ['id' => $id] + $values);
    }

    /**
     * Update the current record with the given attributes.
     *
     * @param array $attributes Fillable attribute values.
     * @return bool
     */
    public function update(array $attributes): bool
    {
        // Require an existing primary key.
        $id = $this->attributes['id'] ?? null;

        if ($id === null) {
            return false;
        }

        // Keep only fillable columns.
        $values = $this->fillableValues($attributes);

        if ($values === []) {
            return false;
        }

        // Run the UPDATE statement by primary key.
        $updated = $this->connection->execute(
            'UPDATE ' . $this->connection->quoteIdentifier(static::$table) . ' SET '
            . implode(', ', array_map(fn (string $column): string => $this->connection->quoteIdentifier($column) . ' = :v_' . $column, array_keys($values)))
            . ' WHERE ' . $this->connection->quoteIdentifier('id') . ' = :id',
            array_combine(array_map(static fn (string $column): string => 'v_' . $column, array_keys($values)), array_values($values)) + ['id' => $id]
        );

        // Merge updated values into the model.
        $this->attributes = array_merge($this->attributes, $values);
        return $updated > 0;
    }

    /**
     * Delete the current record by primary key.
     *
     * @return bool
     */
    public function delete(): bool
    {
        $id = $this->attributes['id'] ?? null;
        return $id === null ? false : $this->connection->execute(
            'DELETE FROM ' . $this->connection->quoteIdentifier(static::$table) . ' WHERE ' . $this->connection->quoteIdentifier('id') . ' = :id',
            ['id' => $id]
        ) > 0;
    }

    /**
     * Get an attribute value, falling back to a default.
     *
     * @param string $key Attribute name.
     * @param mixed $fallback Value returned when the attribute is missing.
     * @return mixed
     */
    public function get(string $key, mixed $fallback = null): mixed
    {
        return $this->attributes[$key] ?? $fallback;
    }

    /**
     * Get all model attributes as an array.
     *
     * @return array
     */
    public function toArray(): array
    {
        return $this->attributes;
    }

    /**
     * Get the array representation used for JSON encoding.
     *
     * @return array
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Read an attribute when accessed as a property.
     *
     * @param string $key Property name.
     * @return mixed
     */
    public function __get(string $key): mixed
    {
        return $this->get($key);
    }

    /**
     * Check whether an attribute exists when using isset().
     *
     * @param string $key Attribute name.
     * @return bool
     */
    public function __isset(string $key): bool
    {
        return isset($this->attributes[$key]);
    }

    /**
     * Filter attributes down to the model's fillable columns.
     *
     * Refreshes timestamp columns automatically when they are enabled.
     *
     * @param array $attributes Candidate attribute values.
     * @param bool $creating Whether the record is being created.
     * @return array
     */
    protected function fillableValues(array $attributes, bool $creating = false): array
    {
        // Refresh timestamps on every save.
        if (static::$timestamps) {
            $now = date('Y-m-d H:i:s');
            unset($attributes['created_at'], $attributes['updated_at']);
            $attributes['updated_at'] = $now;

            if ($creating) {
                $attributes['created_at'] = $now;
            }
        }

        // Keep only keys allowed for this model.
        $allowed = static::$timestamps ? array_merge(static::$fillable, ['created_at', 'updated_at']) : static::$fillable;
        return array_intersect_key($attributes, array_flip($allowed));
    }
}
