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
    public function __construct(private User $users, private Jwt $jwt)
    {
    }

    public function register(mixed $name, mixed $email, mixed $password): User
    {
        $name = InputValidator::text($name, 100);
        $email = InputValidator::email($email);
        $password = InputValidator::password($password);

        if ($name === null || $email === null || $password === null) {
            throw new HttpException(422, 'Tên hoặc email chưa hợp lệ. Mật khẩu cần từ 12 ký tự và tối đa 72 byte.');
        }

        if ($this->users->query()->where('email', $email)->first() !== null) {
            throw new HttpException(409, 'Email này đã được sử dụng.');
        }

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

    public function token(User $user): string
    {
        return $this->jwt->issue((string) $user->id, ['email' => $user->email]);
    }
}
