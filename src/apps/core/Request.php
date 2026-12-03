<?php
declare(strict_types=1);

namespace App\Apps\Core;

use App\Utils\HttpException;

final class Request
{
    private array $attributes = [];

    public function __construct(
        private string $method,
        private string $path,
        private array $headers,
        private array $query,
        private array $body,
        private array $cookies,
        private array $server
    ) {
    }

    public static function fromGlobals(): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $headers = function_exists('getallheaders') ? (getallheaders() ?: []) : [];

        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
                $headers[$name] = $value;
            }
        }

        $maxBytes = max(0, (int) Env::get('MAX_REQUEST_BYTES', '1048576'));
        $rawBody = file_get_contents('php://input', false, null, 0, $maxBytes + 1) ?: '';

        if (strlen($rawBody) > $maxBytes) {
            throw new HttpException(413, 'Request body is too large.');
        }

        $body = $_POST;
        $contentType = strtolower((string) ($headers['Content-Type'] ?? $headers['content-type'] ?? ''));

        if (str_contains($contentType, 'application/json') && $rawBody !== '') {
            try {
                $decoded = json_decode($rawBody, false, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                throw new HttpException(400, 'Invalid JSON body.');
            }

            if (!$decoded instanceof \stdClass) {
                throw new HttpException(400, 'JSON body must be an object.');
            }

            $body = (array) $decoded;
        }

        return new self($method, self::normalizePath($path), self::normalizeHeaders($headers), $_GET, $body, $_COOKIE, $_SERVER);
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function header(string $name, ?string $fallback = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $fallback;
    }

    public function input(string $key, mixed $fallback = null): mixed
    {
        return $this->body[$key] ?? $fallback;
    }

    public function allInput(): array
    {
        return $this->body;
    }

    public function query(string $key, mixed $fallback = null): mixed
    {
        return $this->query[$key] ?? $fallback;
    }

    public function cookie(string $key, ?string $fallback = null): ?string
    {
        $value = $this->cookies[$key] ?? $fallback;
        return is_scalar($value) ? (string) $value : $fallback;
    }

    public function setAttribute(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    public function attribute(string $key, mixed $fallback = null): mixed
    {
        return $this->attributes[$key] ?? $fallback;
    }

    public function isApi(): bool
    {
        return str_starts_with($this->path, '/api/');
    }

    public function isMutation(): bool
    {
        return in_array($this->method, ['POST', 'PUT', 'PATCH', 'DELETE'], true);
    }

    public function sameOrigin(): bool
    {
        $fetchSite = strtolower((string) $this->header('sec-fetch-site', ''));

        if ($fetchSite !== '' && $fetchSite !== 'same-origin') {
            return false;
        }

        $origin = $this->header('origin');

        if ($origin === null) {
            return true;
        }

        $originParts = parse_url($origin);

        if (!is_array($originParts) || array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($originParts)) !== []
            || !in_array($originParts['path'] ?? '', ['', '/'], true)) {
            return false;
        }

        $originScheme = strtolower((string) ($originParts['scheme'] ?? ''));
        $originHost = strtolower((string) ($originParts['host'] ?? ''));
        $originPort = $originParts['port'] ?? null;
        $requestScheme = !empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off' ? 'https' : 'http';
        $requestHostHeader = (string) ($this->server['HTTP_HOST'] ?? '');
        $requestHost = strtolower((string) parse_url($requestScheme . '://' . $requestHostHeader, PHP_URL_HOST));
        $requestPort = parse_url($requestScheme . '://' . $requestHostHeader, PHP_URL_PORT)
            ?? (isset($this->server['SERVER_PORT']) ? (int) $this->server['SERVER_PORT'] : ($requestScheme === 'https' ? 443 : 80));
        $originPort ??= $originScheme === 'https' ? 443 : 80;

        return is_string($originHost)
            && is_string($originScheme)
            && in_array($originScheme, ['http', 'https'], true)
            && $originScheme === $requestScheme
            && $originHost !== ''
            && $originHost === $requestHost
            && $originPort === $requestPort;
    }

    private static function normalizePath(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path === '/' ? '/' : rtrim($path, '/');
    }

    private static function normalizeHeaders(array $headers): array
    {
        $normalized = [];

        foreach ($headers as $name => $value) {
            $normalized[strtolower((string) $name)] = (string) $value;
        }

        return $normalized;
    }
}
