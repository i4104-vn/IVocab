<?php
declare(strict_types=1);

namespace App\Apps\Libs;

use RuntimeException;

final class Jwt
{
    /**
     * Create a JWT signer with the given secret and lifetime.
     *
     * @param string $secret HMAC secret used to sign tokens.
     * @param int $ttl Token lifetime in seconds (minimum 60).
     * @param string $issuer Expected iss claim of issued tokens.
     * @return void
     */
    public function __construct(private string $secret, private int $ttl = 3600, private string $issuer = 'ivocab')
    {
    }

    /**
     * Issue a signed HS256 token for the given subject.
     *
     * @param int|string $subject User or entity ID stored as sub claim.
     * @param array $claims Extra claims merged into the payload.
     * @return string The encoded JWT string.
     */
    public function issue(int|string $subject, array $claims = []): string
    {
        // Build header and payload parts.
        $now = time();
        $header = self::encodePart(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = self::encodePart(array_merge($claims, [
            'iss' => $this->issuer,
            'sub' => (string) $subject,
            'iat' => $now,
            'exp' => $now + max(60, $this->ttl)
        ]));

        // Sign the encoded header and payload.
        $body = $header . '.' . $payload;
        return $body . '.' . self::base64Url(hash_hmac('sha256', $body, $this->secret, true));
    }

    /**
     * Verify a token's signature, issuer, expiry and activation time.
     *
     * @param string $token The encoded JWT to verify.
     * @return array The decoded payload claims.
     * @throws RuntimeException When the token is invalid or expired.
     */
    public function verify(string $token): array
    {
        // Reject empty or oversized tokens.
        if ($token === '' || strlen($token) > 8192) {
            throw new RuntimeException('Invalid token.');
        }

        // Split token into header, payload and signature.
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            throw new RuntimeException('Invalid token.');
        }

        [$headerPart, $payloadPart, $signature] = $parts;
        $header = self::decodePart($headerPart);
        $payload = self::decodePart($payloadPart);

        // Only HS256 is supported.
        if (($header['alg'] ?? null) !== 'HS256') {
            throw new RuntimeException('Unsupported token algorithm.');
        }

        // Compare signatures in constant time.
        $expected = self::base64Url(hash_hmac('sha256', $headerPart . '.' . $payloadPart, $this->secret, true));

        if (!hash_equals($expected, $signature)) {
            throw new RuntimeException('Invalid token signature.');
        }

        // Validate issuer, required claims and expiry.
        if (($payload['iss'] ?? null) !== $this->issuer || !isset($payload['sub'], $payload['exp']) || (int) $payload['exp'] <= time()) {
            throw new RuntimeException('Expired or invalid token.');
        }

        // Reject tokens that are not yet active.
        if (isset($payload['nbf']) && (int) $payload['nbf'] > time()) {
            throw new RuntimeException('Token is not active.');
        }

        return $payload;
    }

    /**
     * Encode a claim array as a base64url JSON part.
     *
     * @param array $value Claims to encode.
     * @return string The base64url-encoded JSON.
     */
    private static function encodePart(array $value): string
    {
        return self::base64Url(json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Decode a base64url JSON part into an associative array.
     *
     * @param string $value The encoded part to decode.
     * @return array The decoded claims.
     * @throws RuntimeException When the part is not valid JSON.
     */
    private static function decodePart(string $value): array
    {
        // Base64url-decode then JSON-decode the part.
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

    /**
     * Encode raw bytes as an unpadded base64url string.
     *
     * @param string $value Raw bytes to encode.
     * @return string The base64url-encoded string.
     */
    private static function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    /**
     * Decode an unpadded base64url string back to raw bytes.
     *
     * @param string $value The base64url-encoded string.
     * @return string The decoded raw bytes.
     * @throws RuntimeException When the input is not valid base64url.
     */
    private static function base64UrlDecode(string $value): string
    {
        // Reject invalid characters before decoding.
        if ($value === '' || preg_match('/[^A-Za-z0-9_-]/', $value)) {
            throw new RuntimeException('Invalid token encoding.');
        }

        // Restore padding, then decode strictly.
        $decoded = base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4), true);

        if ($decoded === false) {
            throw new RuntimeException('Invalid token encoding.');
        }

        return $decoded;
    }
}
