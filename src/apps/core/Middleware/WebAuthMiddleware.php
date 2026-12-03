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
    public function __construct(private Jwt $jwt, private User $users)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie(TokenCookie::NAME);

        if ($token === null) {
            return $this->redirectToLogin($request);
        }

        try {
            $claims = $this->jwt->verify($token);
        } catch (Throwable) {
            return $this->redirectToLogin($request);
        }

        $user = $this->users->query()->find((string) $claims['sub']);

        if (!$user instanceof User) {
            return $this->redirectToLogin($request);
        }

        $request->setAttribute('user', $user);
        return $next($request);
    }

    private function redirectToLogin(Request $request): Response
    {
        $next = rawurlencode($request->path());
        return Response::redirect('/dang-nhap?next=' . $next)
            ->withCookie(TokenCookie::NAME, '', TokenCookie::clearOptions());
    }
}
