<?php
declare(strict_types=1);

namespace App\Models;

use App\Apps\Engine\Database\Model;

final class VocabularyWord extends Model
{
    protected static string $table = 'vocabulary_words';
    protected static array $fillable = ['package_id', 'term', 'part_of_speech', 'level', 'pronunciation', 'meaning', 'example', 'example_translation', 'position', 'is_learned'];

    /**
     * Convert word attributes to a normalized array.
     *
     * @return array Word attributes with defaults applied.
     */
    public function toArray(): array
    {
        $attributes = parent::toArray();
        $value = $attributes['is_learned'] ?? false;
        $attributes['is_learned'] = in_array($value, [true, 1, '1', 't', 'true', 'yes', 'on'], true);
        $attributes['part_of_speech'] ??= 'Từ vựng';
        $attributes['level'] ??= 'Mới';
        $attributes['pronunciation'] ??= '';
        $attributes['example_translation'] ??= '';
        return $attributes;
    }
}
