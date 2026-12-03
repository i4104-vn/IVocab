<?php
declare(strict_types=1);

$application = require dirname(__DIR__) . '/bootstrap.php';
$command = $argv[1] ?? 'help';

if ($command === 'migrate') {
    $migrations = $application->container()->get(App\Apps\Engine\Database\Migrator::class)->run();
    echo $migrations === [] ? "No migrations to run.\n" : implode("\n", $migrations) . "\n";
    exit(0);
}

if ($command === 'seed') {
    $application->container()->get(App\Apps\Engine\Database\Migrator::class)->run();
    $result = $application->container()->get(App\Apps\Engine\Database\Seeders\DemoSeeder::class)->run();
    echo 'Demo account: ' . $result['demo_user'] . "\n";
    echo 'Demo password: ' . $result['demo_password'] . "\n";
    echo 'New public packages: ' . $result['new_public_packages'] . "\n";
    echo 'Library packages: ' . $result['library_packages'] . "\n";
    exit(0);
}

echo "Usage: php bin/console.php migrate|seed\n";
