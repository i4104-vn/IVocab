<?php
declare(strict_types=1);

namespace App\Apps\Engine\Database\Migrations;

use App\Apps\Engine\Database\MigrationInterface;
use App\Apps\Engine\Database\Schema;
use App\Apps\Engine\Database\TableDefinition;

final class CreateCoreTables implements MigrationInterface
{
    /**
     * Create the core users, packages, and words tables.
     *
     * @param Schema $schema Schema helper used to create tables.
     * @return void
     */
    public function up(Schema $schema): void
    {
        $schema->create('users', static function (TableDefinition $table): void {
            $table->id()->string('name')->string('email')->string('password_hash')->timestamps()->unique('email');
        });

        $schema->create('vocabulary_packages', static function (TableDefinition $table): void {
            $table->id()->integer('user_id')->string('title')->text('description', true)->string('category', 100)->boolean('is_public')->timestamps()->foreign('user_id', 'users');
        });

        $schema->create('vocabulary_words', static function (TableDefinition $table): void {
            $table->id()->integer('package_id')->string('term')->text('meaning')->text('example', true)->integer('position')->boolean('is_learned')->timestamps()->foreign('package_id', 'vocabulary_packages');
        });
    }
}
