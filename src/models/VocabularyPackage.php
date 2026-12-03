<?php
declare(strict_types=1);

namespace App\Models;

use App\Apps\Engine\Database\Model;
use App\Apps\Engine\Database\QueryBuilder;

final class VocabularyPackage extends Model
{
    protected static string $table = 'vocabulary_packages';
    protected static array $fillable = ['user_id', 'title', 'description', 'category', 'level', 'is_public'];

    /**
     * Convert package attributes to a normalized array.
     *
     * @return array Package attributes with defaults applied.
     */
    public function toArray(): array
    {
        $attributes = parent::toArray();
        $value = $attributes['is_public'] ?? false;
        $attributes['is_public'] = in_array($value, [true, 1, '1', 't', 'true', 'yes', 'on'], true);
        $attributes['level'] ??= 'Mọi trình độ';
        return $attributes;
    }

    /**
     * Get the words of this package ordered by position.
     *
     * @return QueryBuilder Query builder scoped to this package.
     */
    public function words(): QueryBuilder
    {
        return (new VocabularyWord($this->connection))->query()->where('package_id', (int) $this->id)->orderBy('position');
    }
}
