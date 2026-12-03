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

    public function __construct(protected Connection $connection, protected array $attributes = [])
    {
    }

    public function query(): QueryBuilder
    {
        $fillable = static::$timestamps ? array_merge(static::$fillable, ['updated_at']) : static::$fillable;
        return new QueryBuilder($this->connection, static::$table, static::class, $fillable);
    }

    public function create(array $attributes): static
    {
        $values = $this->fillableValues($attributes, true);

        if ($values === []) {
            throw new RuntimeException('No fillable values were provided.');
        }

        $id = $this->connection->insert(static::$table, $values);
        return $this->query()->find($id) ?? new static($this->connection, ['id' => $id] + $values);
    }

    public function update(array $attributes): bool
    {
        $id = $this->attributes['id'] ?? null;

        if ($id === null) {
            return false;
        }

        $values = $this->fillableValues($attributes);

        if ($values === []) {
            return false;
        }

        $updated = $this->connection->execute(
            'UPDATE ' . $this->connection->quoteIdentifier(static::$table) . ' SET '
            . implode(', ', array_map(fn (string $column): string => $this->connection->quoteIdentifier($column) . ' = :v_' . $column, array_keys($values)))
            . ' WHERE ' . $this->connection->quoteIdentifier('id') . ' = :id',
            array_combine(array_map(static fn (string $column): string => 'v_' . $column, array_keys($values)), array_values($values)) + ['id' => $id]
        );

        $this->attributes = array_merge($this->attributes, $values);
        return $updated > 0;
    }

    public function delete(): bool
    {
        $id = $this->attributes['id'] ?? null;
        return $id === null ? false : $this->connection->execute(
            'DELETE FROM ' . $this->connection->quoteIdentifier(static::$table) . ' WHERE ' . $this->connection->quoteIdentifier('id') . ' = :id',
            ['id' => $id]
        ) > 0;
    }

    public function get(string $key, mixed $fallback = null): mixed
    {
        return $this->attributes[$key] ?? $fallback;
    }

    public function toArray(): array
    {
        return $this->attributes;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function __get(string $key): mixed
    {
        return $this->get($key);
    }

    public function __isset(string $key): bool
    {
        return isset($this->attributes[$key]);
    }

    protected function fillableValues(array $attributes, bool $creating = false): array
    {
        if (static::$timestamps) {
            $now = date('Y-m-d H:i:s');
            unset($attributes['created_at'], $attributes['updated_at']);
            $attributes['updated_at'] = $now;

            if ($creating) {
                $attributes['created_at'] = $now;
            }
        }

        $allowed = static::$timestamps ? array_merge(static::$fillable, ['created_at', 'updated_at']) : static::$fillable;
        return array_intersect_key($attributes, array_flip($allowed));
    }
}
