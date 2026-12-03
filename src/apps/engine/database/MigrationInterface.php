<?php
declare(strict_types=1);

namespace App\Apps\Engine\Database;

interface MigrationInterface
{
    public function up(Schema $schema): void;
}
