<?php
declare(strict_types=1);

namespace App\Apps\Libs;

use RuntimeException;

final class Jwt
{
    public function __construct(private string $secret, private int $ttl = 3600, private string $issuer = 'ivocab')
    {
    }

    public function issue(int|string $subject, array $claims = []): string
    {
        $now = time();
        $header = self::encodePart(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = self::encodePart(array_merge($claims, [
            'iss' => $this->issuer,
            'sub' => (string) $subject,
            'iat' => $now,
            'exp' => $now + max(60, $this->ttl)
        ]));
        $body = $header . '.' . $payload;
        return $body . '.' . self::base64Url(hash_hmac('sha256', $body, $this->secret, true));
    }

    public function verify(string $token): array
    {
        if ($token === '' || strlen($token) > 8192) {
            throw new RuntimeException('Invalid token.');
        }

        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            throw new RuntimeException('Invalid token.');
        }

        [$headerPart, $payloadPart, $signature] = $parts;
        $header = self::decodePart($headerPart);
        $payload = self::decodePart($payloadPart);

        if (($header['alg'] ?? null) !== 'HS256') {
            throw new RuntimeException('Unsupported token algorithm.');
        }

        $expected = self::base64Url(hash_hmac('sha256', $headerPart . '.' . $payloadPart, $this->secret, true));

        if (!hash_equals($expected, $signature)) {
            throw new RuntimeException('Invalid token signature.');
        }

        if (($payload['iss'] ?? null) !== $this->issuer || !isset($payload['sub'], $payload['exp']) || (int) $payload['exp'] <= time()) {
            throw new RuntimeException('Expired or invalid token.');
        }

        if (isset($payload['nbf']) && (int) $payload['nbf'] > time()) {
            throw new RuntimeException('Token is not active.');
        }

        return $payload;
    }

    private static function encodePart(array $value): string
    {
        return self::base64Url(json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    private static function decodePart(string $value): array
    {
        $decoded = self::base64UrlDecode($value);

        try {
            $data = json_decode($decoded, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new RuntimeException('Invalid token payload.', 0, $exception);
        }

        if (!is_array($data)) {
            throw new RuntimeException('Invalid token payload.');
        }

        return $data;
    }

    private static function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $value): string
    {
        if ($value === '' || preg_match('/[^A-Za-z0-9_-]/', $value)) {
            throw new RuntimeException('Invalid token encoding.');
        }

        $decoded = base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4), true);

        if ($decoded === false) {
            throw new RuntimeException('Invalid token encoding.');
        }

        return $decoded;
    }
}
