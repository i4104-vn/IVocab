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
    /**
     * Create middleware with a JWT helper and user repository.
     *
     * @param Jwt $jwt Helper used to verify access tokens.
     * @param User $users Repository used to look up users.
     * @return void
     */
    public function __construct(private Jwt $jwt, private User $users)
    {
    }

    /**
     * Require a valid access token before continuing.
     * Rejects the request with 401 when the token or user is missing,
     * otherwise attaches the authenticated user to the request.
     *
     * @param Request $request The current request being handled.
     * @param Closure $next Invokes the rest of the middleware pipeline.
     * @return Response The 401 response or the pipeline result.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Read access token from cookie.
        $token = $request->cookie(TokenCookie::NAME);

        if ($token === null) {
            return Response::json(['error' => ['message' => 'Authentication required.']], 401);
        }

        // Verify token signature and claims.
        try {
            $claims = $this->jwt->verify($token);
        } catch (Throwable) {
            return Response::json(['error' => ['message' => 'Authentication required.']], 401);
        }

        // Load user referenced by the token subject.
        $user = $this->users->query()->find((string) $claims['sub']);

        if ($user === null) {
            return Response::json(['error' => ['message' => 'Authentication required.']], 401);
        }

        // Attach user and continue the pipeline.
        $request->setAttribute('user', $user);
        return $next($request);
    }
}
