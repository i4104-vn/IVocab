<?php
declare(strict_types=1);

use App\Apps\Core\Middleware\AuthMiddleware;
use App\Apps\Core\Middleware\OptionalAuthMiddleware;
use App\Apps\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\HealthController;
use App\Controllers\PackageController;

return static function (Router $router): void {
    $router->group('/api/v2', static function (Router $router): void {
        $router->get('/health', [HealthController::class, 'show']);

        $router->group('/auth', static function (Router $router): void {
            $router->post('/register', [AuthController::class, 'register']);
            $router->post('/login', [AuthController::class, 'login']);
            $router->post('/logout', [AuthController::class, 'logout']);
            $router->get('/me', [AuthController::class, 'current'], [AuthMiddleware::class]);
        });

        $router->get('/dashboard', [PackageController::class, 'dashboard'], [AuthMiddleware::class]);
        $router->get('/explore', [PackageController::class, 'explore'], [OptionalAuthMiddleware::class]);
        $router->get('/explore/{id}', [PackageController::class, 'preview'], [OptionalAuthMiddleware::class]);

        $router->group('/packages', static function (Router $router): void {
            $auth = [AuthMiddleware::class];
            $router->get('/', [PackageController::class, 'index'], $auth);
            $router->post('/', [PackageController::class, 'create'], $auth);
            $router->get('/categories', [PackageController::class, 'categories'], $auth);
            $router->get('/{id}', [PackageController::class, 'show'], $auth);
            $router->patch('/{id}', [PackageController::class, 'update'], $auth);
            $router->delete('/{id}', [PackageController::class, 'delete'], $auth);
            $router->post('/{id}/save', [PackageController::class, 'save'], $auth);
            $router->post('/{id}/words', [PackageController::class, 'createWord'], $auth);
            $router->patch('/{id}/words/{wordId}', [PackageController::class, 'updateWord'], $auth);
            $router->delete('/{id}/words/{wordId}', [PackageController::class, 'deleteWord'], $auth);
        });
    });
};
