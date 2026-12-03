<?php
declare(strict_types=1);

namespace App\Apps\Core;

final class Response
{
    private array $headers = [];
    private array $cookies = [];

    /**
     * Create a response with the given body and status code.
     *
     * @param string $body Raw response body.
     * @param int $status HTTP status code.
     * @return void
     */
    public function __construct(private string $body = '', private int $status = 200)
    {
    }

    /**
     * Create a JSON response with proper content type headers.
     *
     * @param array $payload Data to encode as JSON.
     * @param int $status HTTP status code.
     * @return self The JSON response.
     */
    public static function json(array $payload, int $status = 200): self
    {
        $response = new self(json_encode($payload, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), $status);
        return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withHeader('Cache-Control', 'no-store');
    }

    /**
     * Create an HTML response with the proper content type header.
     *
     * @param string $content HTML markup to send.
     * @param int $status HTTP status code.
     * @return self The HTML response.
     */
    public static function html(string $content, int $status = 200): self
    {
        return (new self($content, $status))->withHeader('Content-Type', 'text/html; charset=utf-8');
    }

    /**
     * Create a redirect response pointing at the given location.
     *
     * @param string $location URL or path to redirect to.
     * @param int $status Redirect status code (default 302).
     * @return self The redirect response.
     */
    public static function redirect(string $location, int $status = 302): self
    {
        return (new self('', $status))->withHeader('Location', $location);
    }

    /**
     * Set a header on the response (fluent, mutates in place).
     * Header names or values containing CRLF are rejected.
     *
     * @param string $name Header name.
     * @param string $value Header value.
     * @return self The same response instance.
     */
    public function withHeader(string $name, string $value): self
    {
        if (preg_match('/[\r\n]/', $name . $value)) {
            throw new \InvalidArgumentException('Invalid response header.');
        }

        $this->headers[$name] = $value;
        return $this;
    }

    /**
     * Queue a cookie to be sent with the response.
     *
     * @param string $name Cookie name.
     * @param string $value Cookie value.
     * @param array $options setcookie() options (path, expiry, flags...).
     * @return self The same response instance.
     */
    public function withCookie(string $name, string $value, array $options = []): self
    {
        $this->cookies[] = [$name, $value, $options];
        return $this;
    }

    /**
     * Clone the response with an empty body (used for HEAD requests).
     *
     * @return self A clone without its body.
     */
    public function withoutBody(): self
    {
        $response = clone $this;
        $response->body = '';
        return $response;
    }

    /**
     * Send the response: status line, headers, cookies and body.
     *
     * @return void
     */
    public function send(): void
    {
        // Send status code first.
        http_response_code($this->status);

        // Send queued headers.
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value, true);
        }

        // Send queued cookies.
        foreach ($this->cookies as [$name, $value, $options]) {
            setcookie($name, $value, $options);
        }

        // Output the body.
        echo $this->body;
    }
}
