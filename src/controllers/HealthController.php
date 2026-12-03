<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Apps\Core\Request;
use App\Apps\Core\Response;

final class HealthController
{
    /**
     * Report the API health status for monitoring checks.
     *
     * @param Request $request Incoming HTTP request.
     * @param array $parameters Route parameters from the URL.
     * @return Response JSON response with the health status.
     */
    public function show(Request $request, array $parameters): Response
    {
        return Response::json(['data' => ['status' => 'ok', 'api' => 'v2']]);
    }
}
