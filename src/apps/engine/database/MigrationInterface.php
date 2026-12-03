<?php
declare(strict_types=1);

namespace App\Apps\Engine\Database;

interface MigrationInterface
{
    /**
     * Apply the migration's schema changes.
     *
     * @param Schema $schema Schema helper used to alter tables.
     * @return void
     */
    public function up(Schema $schema): void;
}
