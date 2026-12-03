<?php
declare(strict_types=1);

namespace App\Apps\Core;

final class Response
{
    private array $headers = [];
    private array $cookies = [];

    public function __construct(private string $body = '', private int $status = 200)
    {
    }

    public static function json(array $payload, int $status = 200): self
    {
        $response = new self(json_encode($payload, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), $status);
        return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withHeader('Cache-Control', 'no-store');
    }

    public static function html(string $content, int $status = 200): self
    {
        return (new self($content, $status))->withHeader('Content-Type', 'text/html; charset=utf-8');
    }

    public static function redirect(string $location, int $status = 302): self
    {
        return (new self('', $status))->withHeader('Location', $location);
    }

    public function withHeader(string $name, string $value): self
    {
        if (preg_match('/[\r\n]/', $name . $value)) {
            throw new \InvalidArgumentException('Invalid response header.');
        }

        $this->headers[$name] = $value;
        return $this;
    }

    public function withCookie(string $name, string $value, array $options = []): self
    {
        $this->cookies[] = [$name, $value, $options];
        return $this;
    }

    public function withoutBody(): self
    {
        $response = clone $this;
        $response->body = '';
        return $response;
    }

    public function send(): void
    {
        http_response_code($this->status);

        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value, true);
        }

        foreach ($this->cookies as [$name, $value, $options]) {
            setcookie($name, $value, $options);
        }

        echo $this->body;
    }
}
