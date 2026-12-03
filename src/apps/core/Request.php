<?php
declare(strict_types=1);

namespace App\Apps\Core;

use App\Utils\HttpException;

final class Request
{
    private array $attributes = [];

    /**
     * Create a request from its raw parts.
     *
     * @param string $method HTTP method (GET, POST, ...).
     * @param string $path Normalized request path.
     * @param array $headers Lowercased request headers.
     * @param array $query Query string parameters.
     * @param array $body Parsed request body.
     * @param array $cookies Request cookies.
     * @param array $server Server environment variables.
     * @return void
     */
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

    /**
     * Build a request from PHP superglobals.
     * Reads method, path, headers and body, and enforces the body size limit.
     *
     * @return self The request built from the current PHP globals.
     */
    public static function fromGlobals(): self
    {
        // Parse method, path and headers from globals.
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $headers = function_exists('getallheaders') ? (getallheaders() ?: []) : [];

        // Collect HTTP_* headers from $_SERVER.
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
                $headers[$name] = $value;
            }
        }

        // Read raw body and enforce size limit.
        $maxBytes = max(0, (int) Env::get('MAX_REQUEST_BYTES', '1048576'));
        $rawBody = file_get_contents('php://input', false, null, 0, $maxBytes + 1) ?: '';

        if (strlen($rawBody) > $maxBytes) {
            throw new HttpException(413, 'Request body is too large.');
        }

        // Decode JSON body when content type matches.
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

        // Assemble normalized request object.
        return new self($method, self::normalizePath($path), self::normalizeHeaders($headers), $_GET, $body, $_COOKIE, $_SERVER);
    }

    /**
     * Get the HTTP method of the request.
     *
     * @return string Uppercase HTTP method name.
     */
    public function method(): string
    {
        return $this->method;
    }

    /**
     * Get the normalized path of the request.
     *
     * @return string Request path without query string.
     */
    public function path(): string
    {
        return $this->path;
    }

    /**
     * Get a request header value by name.
     *
     * @param string $name Header name (case-insensitive).
     * @param string|null $fallback Value returned when the header is missing.
     * @return string|null The header value or the fallback.
     */
    public function header(string $name, ?string $fallback = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $fallback;
    }

    /**
     * Get a value from the parsed request body.
     *
     * @param string $key Body field name.
     * @param mixed $fallback Value returned when the field is missing.
     * @return mixed The field value or the fallback.
     */
    public function input(string $key, mixed $fallback = null): mixed
    {
        return $this->body[$key] ?? $fallback;
    }

    /**
     * Get all parsed body inputs.
     *
     * @return array The complete body array.
     */
    public function allInput(): array
    {
        return $this->body;
    }

    /**
     * Get a query string parameter by key.
     *
     * @param string $key Query parameter name.
     * @param mixed $fallback Value returned when the parameter is missing.
     * @return mixed The parameter value or the fallback.
     */
    public function query(string $key, mixed $fallback = null): mixed
    {
        return $this->query[$key] ?? $fallback;
    }

    /**
     * Get a cookie value by key.
     *
     * @param string $key Cookie name.
     * @param string|null $fallback Value returned when the cookie is missing.
     * @return string|null The cookie value or the fallback.
     */
    public function cookie(string $key, ?string $fallback = null): ?string
    {
        $value = $this->cookies[$key] ?? $fallback;
        return is_scalar($value) ? (string) $value : $fallback;
    }

    /**
     * Attach an attribute to the request (e.g. the authenticated user).
     *
     * @param string $key Attribute name.
     * @param mixed $value Value to store.
     * @return void
     */
    public function setAttribute(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    /**
     * Get a previously stored request attribute.
     *
     * @param string $key Attribute name.
     * @param mixed $fallback Value returned when the attribute is missing.
     * @return mixed The attribute value or the fallback.
     */
    public function attribute(string $key, mixed $fallback = null): mixed
    {
        return $this->attributes[$key] ?? $fallback;
    }

    /**
     * Check whether the request targets an API endpoint.
     *
     * @return bool True when the path starts with /api/.
     */
    public function isApi(): bool
    {
        return str_starts_with($this->path, '/api/');
    }

    /**
     * Check whether the request method mutates data.
     *
     * @return bool True for POST, PUT, PATCH or DELETE.
     */
    public function isMutation(): bool
    {
        return in_array($this->method, ['POST', 'PUT', 'PATCH', 'DELETE'], true);
    }

    /**
     * Check whether the request comes from the same origin.
     * Compares the Origin/Sec-Fetch-Site headers against the request host.
     *
     * @return bool True when the request is same-origin or carries no origin.
     */
    public function sameOrigin(): bool
    {
        // Trust browser fetch metadata when present.
        $fetchSite = strtolower((string) $this->header('sec-fetch-site', ''));

        if ($fetchSite !== '' && $fetchSite !== 'same-origin') {
            return false;
        }

        $origin = $this->header('origin');

        if ($origin === null) {
            return true;
        }

        // Parse and validate the origin URL structure.
        $originParts = parse_url($origin);

        if (!is_array($originParts) || array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($originParts)) !== []
            || !in_array($originParts['path'] ?? '', ['', '/'], true)) {
            return false;
        }

        // Compare origin scheme, host and port with the request.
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

    /**
     * Normalize a request path to leading slash, no trailing slash.
     *
     * @param string $path Raw path from the URI.
     * @return string The normalized path.
     */
    private static function normalizePath(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path === '/' ? '/' : rtrim($path, '/');
    }

    /**
     * Normalize header names to lowercase and values to strings.
     *
     * @param array $headers Raw headers keyed by name.
     * @return array Headers keyed by lowercase name.
     */
    private static function normalizeHeaders(array $headers): array
    {
        $normalized = [];

        foreach ($headers as $name => $value) {
            $normalized[strtolower((string) $name)] = (string) $value;
        }

        return $normalized;
    }
}
