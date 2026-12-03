<?php
declare(strict_types=1);

$root = __DIR__;
$composerAutoload = $root . '/vendor/autoload.php';

if (is_file($composerAutoload)) {
    require $composerAutoload;
}

spl_autoload_register(static function (string $class) use ($root): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }

    $parts = explode('\\', substr($class, 4));
    $name = array_pop($parts);
    $directory = strtolower(implode('/', $parts));
    $directory = $directory === 'apps/core/middleware' ? 'apps/core/Middleware' : $directory;
    $file = $root . '/src/' . ($directory === '' ? '' : $directory . '/') . $name . '.php';

    if (is_file($file)) {
        require $file;
    }
});

App\Apps\Core\Env::load($root . '/.env');
date_default_timezone_set(App\Apps\Core\Env::get('APP_TIMEZONE', 'UTC'));

$container = new App\Apps\Core\Container();
$container->singleton(App\Apps\Engine\Database\Connection::class, static function (): App\Apps\Engine\Database\Connection {
    return App\Apps\Engine\Database\Connection::fromConfig([
        'driver' => App\Apps\Core\Env::get('DB_CONNECTION', 'sqlite'),
        'database' => App\Apps\Core\Env::get('DB_DATABASE', 'storage/database.sqlite'),
        'host' => App\Apps\Core\Env::get('DB_HOST', '127.0.0.1'),
        'port' => App\Apps\Core\Env::get('DB_PORT', ''),
        'name' => App\Apps\Core\Env::get('DB_NAME', ''),
        'user' => App\Apps\Core\Env::get('DB_USER', ''),
        'password' => App\Apps\Core\Env::get('DB_PASSWORD', '')
    ]);
});
$container->singleton(App\Apps\Libs\Jwt::class, static function (): App\Apps\Libs\Jwt {
    $secret = App\Apps\Core\Env::get('JWT_SECRET', '');

    if (strlen($secret) < 32 || str_starts_with($secret, 'replace-with-')) {
        throw new RuntimeException('JWT_SECRET must contain at least 32 characters.');
    }

    return new App\Apps\Libs\Jwt($secret, (int) App\Apps\Core\Env::get('JWT_TTL', '3600'));
});
$container->singleton(App\Apps\Engine\Views\View::class, static fn (): App\Apps\Engine\Views\View => new App\Apps\Engine\Views\View($root . '/src/views'));

$router = new App\Apps\Core\Router($container);
$container->instance(App\Apps\Core\Router::class, $router);
(require $root . '/src/routers/web.php')($router);
(require $root . '/src/routers/api.php')($router);

return new App\Apps\Core\Application($container, $router);
