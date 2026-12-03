<?php
declare(strict_types=1);

namespace App\Apps\Core;

final class Env
{
    /**
     * Load environment variables from a .env-style file into the process.
     * Existing environment variables and comment lines are skipped.
     *
     * @param string $path Path to the environment file.
     * @return void
     */
    public static function load(string $path): void
    {
        // Skip when the file does not exist.
        if (!is_file($path)) {
            return;
        }

        // Parse each KEY=VALUE line from the file.
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            // Skip empty keys and variables already set.
            if ($key === '' || getenv($key) !== false) {
                continue;
            }

            // Strip surrounding quotes from the value.
            if (strlen($value) >= 2 && (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'")))) {
                $value = substr($value, 1, -1);
            }

            // Expose variable to process and $_ENV.
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }

    /**
     * Get an environment variable with an optional fallback.
     *
     * @param string $key Name of the environment variable.
     * @param string|null $fallback Value returned when the variable is unset.
     * @return string|null The variable value or the fallback.
     */
    public static function get(string $key, ?string $fallback = null): ?string
    {
        $value = $_ENV[$key] ?? getenv($key);
        return $value === false || $value === null ? $fallback : (string) $value;
    }

    /**
     * Check whether debug mode is enabled via APP_DEBUG.
     *
     * @return bool True when APP_DEBUG evaluates to true.
     */
    public static function isDebug(): bool
    {
        return filter_var(self::get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOL);
    }
}
