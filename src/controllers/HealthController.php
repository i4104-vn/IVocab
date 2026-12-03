<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Apps\Core\Request;
use App\Apps\Core\Response;

final class HealthController
{
    public function show(Request $request, array $parameters): Response
    {
        return Response::json(['data' => ['status' => 'ok', 'api' => 'v2']]);
    }
}
