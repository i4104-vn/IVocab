<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Apps\Core\Request;
use App\Apps\Core\Response;
use App\Apps\Engine\Views\View;

final class HomeController
{
    public function __construct(private View $views)
    {
    }

    public function index(Request $request, array $parameters): Response
    {
        return Response::html($this->views->render('pages/dashboard', [
            'title' => 'Tổng quan · IVocab',
            'page' => 'dashboard',
            'activeNav' => 'dashboard'
        ]));
    }
}
