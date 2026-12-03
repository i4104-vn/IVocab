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
    /**
     * Create a new auth controller with its service.
     *
     * @param AuthService $auth Service handling registration and login.
     */
    public function __construct(private AuthService $auth)
    {
    }

    /**
     * Register a new user and sign them in immediately.
     *
     * @param Request $request Incoming request with name, email, and password.
     * @param array $parameters Route parameters from the URL.
     * @return Response JSON response with the new user and token cookie.
     */
    public function register(Request $request, array $parameters): Response
    {
        // Create the account, then return an authenticated response.
        return $this->authenticated($this->auth->register(
            $request->input('name'),
            $request->input('email'),
            $request->input('password')
        ), 201);
    }

    /**
     * Authenticate a user and issue a session cookie on success.
     *
     * @param Request $request Incoming request with email and password.
     * @param array $parameters Route parameters from the URL.
     * @return Response JSON response with the user, or 401 on failure.
     */
    public function login(Request $request, array $parameters): Response
    {
        $user = $this->auth->authenticate($request->input('email'), $request->input('password'));

        if ($user === null) {
            return Response::json(['error' => ['message' => 'Email hoặc mật khẩu không đúng.']], 401);
        }

        return $this->authenticated($user);
    }

    /**
     * Return the currently authenticated user, if any.
     *
     * @param Request $request Incoming request carrying the authenticated user.
     * @param array $parameters Route parameters from the URL.
     * @return Response JSON response with the user or null.
     */
    public function current(Request $request, array $parameters): Response
    {
        $user = $request->attribute('user');
        return Response::json(['data' => ['user' => $user instanceof User ? $user->toArray() : null]]);
    }

    /**
     * Log out the user by clearing the auth token cookie.
     *
     * @param Request $request Incoming HTTP request.
     * @param array $parameters Route parameters from the URL.
     * @return Response JSON response confirming the logout.
     */
    public function logout(Request $request, array $parameters): Response
    {
        return Response::json(['data' => ['logged_out' => true]])
            ->withCookie(TokenCookie::NAME, '', TokenCookie::clearOptions());
    }

    /**
     * Build a login response carrying a fresh JWT cookie.
     *
     * @param User $user User being authenticated.
     * @param int $status HTTP status code for the response.
     * @return Response JSON response with user data and token cookie.
     */
    private function authenticated(User $user, int $status = 200): Response
    {
        $ttl = max(60, (int) Env::get('JWT_TTL', '3600'));
        return Response::json(['data' => ['user' => $user->toArray()]], $status)
            ->withCookie(TokenCookie::NAME, $this->auth->token($user), TokenCookie::options(time() + $ttl));
    }
}
