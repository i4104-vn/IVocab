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

final class WebAuthMiddleware implements MiddlewareInterface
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
     * Require a valid session for page requests.
     * Missing, invalid or unresolved tokens redirect the browser to the
     * login page; valid sessions attach the user and continue.
     *
     * @param Request $request The current request being handled.
     * @param Closure $next Invokes the rest of the middleware pipeline.
     * @return Response The login redirect or the pipeline result.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Redirect to login when no token is sent.
        $token = $request->cookie(TokenCookie::NAME);

        if ($token === null) {
            return $this->redirectToLogin($request);
        }

        // Redirect when the token fails verification.
        try {
            $claims = $this->jwt->verify($token);
        } catch (Throwable) {
            return $this->redirectToLogin($request);
        }

        // Redirect when the token subject has no user.
        $user = $this->users->query()->find((string) $claims['sub']);

        if (!$user instanceof User) {
            return $this->redirectToLogin($request);
        }

        // Attach user and continue the pipeline.
        $request->setAttribute('user', $user);
        return $next($request);
    }

    /**
     * Redirect the browser to the login page, remembering the next path.
     * Also clears the access cookie so stale tokens are removed.
     *
     * @param Request $request The request that failed authentication.
     * @return Response The redirect response.
     */
    private function redirectToLogin(Request $request): Response
    {
        // Encode current path as the post-login destination.
        $next = rawurlencode($request->path());
        return Response::redirect('/dang-nhap?next=' . $next)
            ->withCookie(TokenCookie::NAME, '', TokenCookie::clearOptions());
    }
}
