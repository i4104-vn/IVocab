<?php
declare(strict_types=1);

namespace App\Apps\Core;

use Closure;

interface MiddlewareInterface
{
    /**
     * Process the request and pass it to the next handler.
     * Implementations may short-circuit with their own response.
     *
     * @param Request $request The current request being handled.
     * @param Closure $next Invokes the rest of the middleware pipeline.
     * @return Response The response for the request.
     */
    public function handle(Request $request, Closure $next): Response;
}
