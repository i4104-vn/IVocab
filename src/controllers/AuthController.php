<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Apps\Core\Env;
use App\Apps\Core\Request;
use App\Apps\Core\Response;
use App\Apps\Helper\TokenCookie;
use App\Models\User;
use App\Services\AuthService;

final class AuthController
{
    public function __construct(private AuthService $auth)
    {
    }

    public function register(Request $request, array $parameters): Response
    {
        return $this->authenticated($this->auth->register(
            $request->input('name'),
            $request->input('email'),
            $request->input('password')
        ), 201);
    }

    public function login(Request $request, array $parameters): Response
    {
        $user = $this->auth->authenticate($request->input('email'), $request->input('password'));

        if ($user === null) {
            return Response::json(['error' => ['message' => 'Email hoặc mật khẩu không đúng.']], 401);
        }

        return $this->authenticated($user);
    }

    public function current(Request $request, array $parameters): Response
    {
        $user = $request->attribute('user');
        return Response::json(['data' => ['user' => $user instanceof User ? $user->toArray() : null]]);
    }

    public function logout(Request $request, array $parameters): Response
    {
        return Response::json(['data' => ['logged_out' => true]])
            ->withCookie(TokenCookie::NAME, '', TokenCookie::clearOptions());
    }

    private function authenticated(User $user, int $status = 200): Response
    {
        $ttl = max(60, (int) Env::get('JWT_TTL', '3600'));
        return Response::json(['data' => ['user' => $user->toArray()]], $status)
            ->withCookie(TokenCookie::NAME, $this->auth->token($user), TokenCookie::options(time() + $ttl));
    }
}
