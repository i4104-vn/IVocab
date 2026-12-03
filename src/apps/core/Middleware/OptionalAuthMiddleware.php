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

final class OptionalAuthMiddleware implements MiddlewareInterface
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
     * Attach the authenticated user when a valid token is present.
     * Missing or invalid tokens are ignored and the pipeline continues
     * without a user attribute.
     *
     * @param Request $request The current request being handled.
     * @param Closure $next Invokes the rest of the middleware pipeline.
     * @return Response The pipeline result for the request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Continue without a user when no token is sent.
        $token = $request->cookie(TokenCookie::NAME);

        if ($token === null) {
            return $next($request);
        }

        // Ignore invalid tokens and continue anonymously.
        try {
            $claims = $this->jwt->verify($token);
        } catch (Throwable) {
            return $next($request);
        }

        // Attach user when the token subject resolves.
        $user = $this->users->query()->find((string) $claims['sub']);

        if ($user instanceof User) {
            $request->setAttribute('user', $user);
        }

        return $next($request);
    }
}
