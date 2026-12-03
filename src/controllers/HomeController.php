<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Apps\Core\Request;
use App\Apps\Core\Response;
use App\Apps\Engine\Views\View;

final class HomeController
{
    /**
     * Create a new home controller with a view renderer.
     *
     * @param View $views Template renderer used to build pages.
     */
    public function __construct(private View $views)
    {
    }

    /**
     * Render the dashboard home page for the signed-in user.
     *
     * @param Request $request Incoming HTTP request.
     * @param array $parameters Route parameters from the URL.
     * @return Response HTML response for the dashboard.
     */
    public function index(Request $request, array $parameters): Response
    {
        return Response::html($this->views->render('pages/dashboard', [
            'title' => 'Tổng quan · IVocab',
            'page' => 'dashboard',
            'activeNav' => 'dashboard'
        ]));
    }
}
