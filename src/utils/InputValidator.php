<?php
declare(strict_types=1);

namespace App\Utils;

final class InputValidator
{
    /**
     * Validate a trimmed, non-empty text value against a length limit.
     *
     * @param mixed $value Raw value expected to be a string.
     * @param int $maxLength Maximum number of characters allowed.
     * @return string|null Validated text, or null when invalid.
     */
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

    /**
     * Validate an email address and normalize it to lowercase.
     *
     * @param mixed $value Raw value expected to be an email.
     * @return string|null Lowercased valid email, or null when invalid.
     */
    public static function email(mixed $value): ?string
    {
        $email = self::text($value, 254);
        return $email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) ? strtolower($email) : null;
    }

    /**
     * Validate a password against length and strength rules.
     *
     * @param mixed $value Raw password candidate.
     * @return string|null Valid password, or null when out of range.
     */
    public static function password(mixed $value): ?string
    {
        if (!is_string($value) || strlen($value) > 72 || preg_match_all('/./us', $value, $characters) === false || count($characters[0]) < 12) {
            return null;
        }

        return $value;
    }
}
