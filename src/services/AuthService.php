<?php
declare(strict_types=1);

namespace App\Services;

use App\Apps\Libs\Jwt;
use App\Models\User;
use App\Utils\HttpException;
use App\Utils\InputValidator;
use PDOException;

final class AuthService
{
    /**
     * Create a new authentication service.
     *
     * @param User $users User model used for account lookups and creates.
     * @param Jwt $jwt Token issuer used to sign JWTs.
     */
    public function __construct(private User $users, private Jwt $jwt)
    {
    }

    /**
     * Register a new user after validating their input.
     *
     * @param mixed $name Display name, 1-100 characters.
     * @param mixed $email Unique email address.
     * @param mixed $password Plain password, 12-72 bytes.
     * @return User Newly created user.
     */
    public function register(mixed $name, mixed $email, mixed $password): User
    {
        // Validate and normalize the submitted fields.
        $name = InputValidator::text($name, 100);
        $email = InputValidator::email($email);
        $password = InputValidator::password($password);

        // Reject the request when any field is invalid.
        if ($name === null || $email === null || $password === null) {
            throw new HttpException(422, 'Tên hoặc email chưa hợp lệ. Mật khẩu cần từ 12 ký tự và tối đa 72 byte.');
        }

        // Check for an existing account with this email.
        if ($this->users->query()->where('email', $email)->first() !== null) {
            throw new HttpException(409, 'Email này đã được sử dụng.');
        }

        // Persist the user and map duplicate-key errors to a conflict.
        try {
            return $this->users->create([
                'name' => $name,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT)
            ]);
        } catch (PDOException $exception) {
            if (in_array((string) $exception->getCode(), ['23000', '23505'], true)) {
                throw new HttpException(409, 'Email này đã được sử dụng.');
            }

            throw $exception;
        }
    }

    /**
     * Authenticate a user by verifying their email and password.
     *
     * @param mixed $email Email address to look up.
     * @param mixed $password Plain password to verify.
     * @return User|null Authenticated user, or null when credentials fail.
     */
    public function authenticate(mixed $email, mixed $password): ?User
    {
        $email = InputValidator::email($email);

        if ($email === null || !is_string($password) || $password === '' || strlen($password) > 72) {
            return null;
        }

        $user = $this->users->query()->where('email', $email)->first();

        if ($user === null || !password_verify($password, (string) $user->password_hash)) {
            return null;
        }

        if (password_needs_rehash((string) $user->password_hash, PASSWORD_DEFAULT)) {
            $user->update(['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        }

        return $user;
    }

    /**
     * Issue a signed JWT for the given user.
     *
     * @param User $user User the token is issued for.
     * @return string Encoded JWT string.
     */
    public function token(User $user): string
    {
        return $this->jwt->issue((string) $user->id, ['email' => $user->email]);
    }
}
