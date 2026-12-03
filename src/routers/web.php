<?php
declare(strict_types=1);

use App\Apps\Core\Router;
use App\Apps\Core\Middleware\WebAuthMiddleware;
use App\Controllers\HomeController;
use App\Controllers\PageController;

return static function (Router $router): void {
    $auth = [WebAuthMiddleware::class];
    $router->get('/', [HomeController::class, 'index'], $auth);
    $router->get('/kham-pha', [PageController::class, 'browse'], $auth);
    $router->get('/thu-vien', [PageController::class, 'library'], $auth);
    $router->get('/bo-tu/tao', [PageController::class, 'createPackage'], $auth);
    $router->get('/bo-tu/{id}/sua', [PageController::class, 'editPackage'], $auth);
    $router->get('/bo-tu/{id}', [PageController::class, 'words'], $auth);
    $router->get('/hoc', [PageController::class, 'session'], $auth);
    $router->get('/hoc/{id}', [PageController::class, 'session'], $auth);
    $router->get('/dang-nhap', [PageController::class, 'login']);
    $router->get('/dang-ky', [PageController::class, 'signup']);
};
