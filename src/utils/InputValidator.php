<?php
declare(strict_types=1);

namespace App\Utils;

final class InputValidator
{
    public static function text(mixed $value, int $maxLength = 255): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);
        if (preg_match_all('/./us', $value, $characters) === false) {
            return null;
        }

        return $value === '' || count($characters[0]) > $maxLength ? null : $value;
    }

    public static function email(mixed $value): ?string
    {
        $email = self::text($value, 254);
        return $email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) ? strtolower($email) : null;
    }

    public static function password(mixed $value): ?string
    {
        if (!is_string($value) || strlen($value) > 72 || preg_match_all('/./us', $value, $characters) === false || count($characters[0]) < 12) {
            return null;
        }

        return $value;
    }
}
