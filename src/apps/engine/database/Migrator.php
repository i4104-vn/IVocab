<?php
declare(strict_types=1);

namespace App\Apps\Engine\Database;

use RuntimeException;

final class Migrator
{
    /**
     * Create a migrator bound to a connection and schema.
     *
     * @param Connection $connection Connection used to record migrations.
     * @param Schema $schema Schema helper passed to migrations.
     * @return void
     */
    public function __construct(private Connection $connection, private Schema $schema)
    {
    }

    /**
     * Apply all pending migration files in order.
     *
     * @return array Names of migrations applied during this run.
     */
    public function run(): array
    {
        // Ensure the migrations bookkeeping table exists.
        if (!$this->schema->hasTable('migrations')) {
            $this->schema->create('migrations', static function (TableDefinition $table): void {
                $table->id()->string('migration', 190)->timestamp('executed_at')->unique('migration');
            });
        }

        // Load applied names and pending migration files.
        $applied = array_column($this->connection->select('SELECT migration FROM migrations'), 'migration');
        $files = glob(__DIR__ . '/migrations/*.php') ?: [];
        sort($files);
        $completed = [];

        foreach ($files as $file) {
            // Load the migration class from its file.
            require_once $file;
            $class = 'App\\Apps\\Engine\\Database\\Migrations\\' . basename($file, '.php');

            if (!class_exists($class)) {
                throw new RuntimeException('Migration class not found: ' . $class);
            }

            $migration = new $class();
            $name = $class;

            // Skip migrations already recorded.
            if (in_array($name, $applied, true)) {
                continue;
            }

            // Run the migration and record it.
            $migration->up($this->schema);
            $this->connection->insert('migrations', ['migration' => $name, 'executed_at' => date('Y-m-d H:i:s')]);
            $completed[] = $name;
        }

        return $completed;
    }
}
