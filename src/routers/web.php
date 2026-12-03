<?php
declare(strict_types=1);

use App\Apps\Core\Router;
use App\Controllers\HomeController;
use App\Controllers\PageController;

return static function (Router $router): void {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/kham-pha', [PageController::class, 'browse']);
    $router->get('/thu-vien', [PageController::class, 'library']);
    $router->get('/bo-tu/tao', [PageController::class, 'createPackage']);
    $router->get('/bo-tu/{id}/sua', [PageController::class, 'editPackage']);
    $router->get('/bo-tu/{id}', [PageController::class, 'words']);
    $router->get('/hoc/{id}', [PageController::class, 'session']);
    $router->get('/dang-nhap', [PageController::class, 'login']);
    $router->get('/dang-ky', [PageController::class, 'signup']);
};
