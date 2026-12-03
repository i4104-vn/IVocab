<?php
declare(strict_types=1);

namespace App\Apps\Engine\Database\Migrations;

use App\Apps\Engine\Database\MigrationInterface;
use App\Apps\Engine\Database\Schema;
use App\Apps\Engine\Database\TableDefinition;

final class ExtendVocabularyDataAndActivity implements MigrationInterface
{
    /**
     * Extend vocabulary tables and add activity tracking tables.
     *
     * @param Schema $schema Schema helper used to alter and create tables.
     * @return void
     */
    public function up(Schema $schema): void
    {
        // Describe optional columns to add when missing.
        $columns = [
            'vocabulary_packages' => [
                'level' => static fn (TableDefinition $table): TableDefinition => $table->string('level', 60, true)
            ],
            'vocabulary_words' => [
                'part_of_speech' => static fn (TableDefinition $table): TableDefinition => $table->string('part_of_speech', 80, true),
                'level' => static fn (TableDefinition $table): TableDefinition => $table->string('level', 20, true),
                'pronunciation' => static fn (TableDefinition $table): TableDefinition => $table->string('pronunciation', 180, true),
                'example_translation' => static fn (TableDefinition $table): TableDefinition => $table->text('example_translation', true)
            ]
        ];

        // Add each missing column.
        foreach ($columns as $tableName => $definitions) {
            foreach ($definitions as $column => $define) {
                if (!$schema->hasColumn($tableName, $column)) {
                    $schema->addColumn($tableName, $define);
                }
            }
        }

        // Create the package saves table.
        $schema->create('vocabulary_package_saves', static function (TableDefinition $table): void {
            $table->id()
                ->integer('user_id')
                ->integer('source_package_id')
                ->integer('copy_package_id')
                ->timestamps()
                ->unique('user_id', 'source_package_id')
                ->foreign('user_id', 'users')
                ->foreign('source_package_id', 'vocabulary_packages')
                ->foreign('copy_package_id', 'vocabulary_packages');
        });

        // Create the daily study activity table.
        $schema->create('vocabulary_study_activity', static function (TableDefinition $table): void {
            $table->id()
                ->integer('user_id')
                ->integer('package_id')
                ->integer('word_id')
                ->string('studied_on', 10)
                ->timestamps()
                ->unique('user_id', 'word_id', 'studied_on')
                ->foreign('user_id', 'users')
                ->foreign('package_id', 'vocabulary_packages')
                ->foreign('word_id', 'vocabulary_words');
        });
    }
}
