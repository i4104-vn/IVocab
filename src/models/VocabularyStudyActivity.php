<?php
declare(strict_types=1);

namespace App\Models;

use App\Apps\Engine\Database\Model;

final class VocabularyStudyActivity extends Model
{
    protected static string $table = 'vocabulary_study_activity';
    protected static array $fillable = ['user_id', 'package_id', 'word_id', 'studied_on'];
}
