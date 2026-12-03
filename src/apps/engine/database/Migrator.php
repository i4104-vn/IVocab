<?php
declare(strict_types=1);

namespace App\Apps\Engine\Database;

use RuntimeException;

final class Migrator
{
    public function __construct(private Connection $connection, private Schema $schema)
    {
    }

    public function run(): array
    {
        if (!$this->schema->hasTable('migrations')) {
            $this->schema->create('migrations', static function (TableDefinition $table): void {
                $table->id()->string('migration', 190)->timestamp('executed_at')->unique('migration');
            });
        }

        $applied = array_column($this->connection->select('SELECT migration FROM migrations'), 'migration');
        $files = glob(__DIR__ . '/migrations/*.php') ?: [];
        sort($files);
        $completed = [];

        foreach ($files as $file) {
            require_once $file;
            $class = 'App\\Apps\\Engine\\Database\\Migrations\\' . basename($file, '.php');

            if (!class_exists($class)) {
                throw new RuntimeException('Migration class not found: ' . $class);
            }

            $migration = new $class();
            $name = $class;

            if (in_array($name, $applied, true)) {
                continue;
            }

            $migration->up($this->schema);
            $this->connection->insert('migrations', ['migration' => $name, 'executed_at' => date('Y-m-d H:i:s')]);
            $completed[] = $name;
        }

        return $completed;
    }
}
