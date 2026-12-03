<?php
declare(strict_types=1);

namespace App\Apps\Helper;

use App\Apps\Core\Env;

final class TokenCookie
{
    public const NAME = 'ivocab_access';

    /**
     * Build cookie options for the access token.
     * Secure flag defaults to on in production, off otherwise.
     *
     * @param int $expires Unix timestamp when the cookie expires.
     * @return array Options accepted by setcookie().
     */
    public static function options(int $expires): array
    {
        // Determine secure flag from env with production default.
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

    /**
     * Build options that immediately expire the access token cookie.
     *
     * @return array Options that clear the cookie.
     */
    public static function clearOptions(): array
    {
        return self::options(1);
    }
}
