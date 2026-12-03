<?php
declare(strict_types=1);

namespace App\Apps\Core\Middleware;

use App\Apps\Core\MiddlewareInterface;
use App\Apps\Core\Request;
use App\Apps\Core\Response;
use App\Apps\Helper\TokenCookie;
use App\Apps\Libs\Jwt;
use App\Models\User;
use Closure;
use Throwable;

final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(private Jwt $jwt, private User $users)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie(TokenCookie::NAME);

        if ($token === null) {
            return Response::json(['error' => ['message' => 'Authentication required.']], 401);
        }

        try {
            $claims = $this->jwt->verify($token);
        } catch (Throwable) {
            return Response::json(['error' => ['message' => 'Authentication required.']], 401);
        }

        $user = $this->users->query()->find((string) $claims['sub']);

        if ($user === null) {
            return Response::json(['error' => ['message' => 'Authentication required.']], 401);
        }

        $request->setAttribute('user', $user);
        return $next($request);
    }
}
