<?php
declare(strict_types=1);

namespace App\Apps\Helper;

use App\Apps\Core\Env;

final class TokenCookie
{
    public const NAME = 'ivocab_access';

    public static function options(int $expires): array
    {
        $secure = Env::get('COOKIE_SECURE');
        $secure = $secure === null
            ? Env::get('APP_ENV', 'local') === 'production'
            : filter_var($secure, FILTER_VALIDATE_BOOL);

        return [
            'expires' => $expires,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax'
        ];
    }

    public static function clearOptions(): array
    {
        return self::options(1);
    }
}
