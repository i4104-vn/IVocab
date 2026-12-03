<?php
declare(strict_types=1);

namespace App\Models;

use App\Apps\Engine\Database\Model;

final class VocabularyPackageSave extends Model
{
    protected static string $table = 'vocabulary_package_saves';
    protected static array $fillable = ['user_id', 'source_package_id', 'copy_package_id'];
}
