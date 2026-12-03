<?php
declare(strict_types=1);

namespace App\Apps\Core;

use App\Utils\HttpException;
use Throwable;

final class Application
{
    /**
     * Create application wired with its container and router.
     *
     * @param Container $container Service container used for dependency resolution.
     * @param Router $router Router that dispatches incoming requests.
     * @return void
     */
    public function __construct(private Container $container, private Router $router)
    {
    }

    /**
     * Get the service container used by this application.
     *
     * @return Container The application container instance.
     */
    public function container(): Container
    {
        return $this->container;
    }

    /**
     * Build the request from globals and send the final response.
     * Errors during request creation are converted into error responses.
     *
     * @return void
     */
    public function run(): void
    {
        // Build request from PHP globals.
        try {
            $request = Request::fromGlobals();
        } catch (HttpException $exception) {
            // Send error response for malformed request.
            $request = $this->failedRequest();
            $this->secure($this->errorResponse($request, $exception->getMessage(), $exception->status()))->send();
            return;
        } catch (Throwable $exception) {
            // Log unexpected failure and send generic error.
            error_log((string) $exception);
            $request = $this->failedRequest();
            $message = Env::isDebug() ? $exception->getMessage() : 'An unexpected error occurred.';
            $this->secure($this->errorResponse($request, $message, 500))->send();
            return;
        }

        // Dispatch request and send response.
        $this->handle($request)->send();
    }

    /**
     * Route the request and return a secured response.
     * Cross-origin mutations are rejected and failures become error responses.
     *
     * @param Request $request The request to route.
     * @return Response The secured response for the request.
     */
    public function handle(Request $request): Response
    {
        // Reject cross-origin mutation requests.
        try {
            if ($request->isApi() && $request->isMutation() && !$request->sameOrigin()) {
                throw new HttpException(403, 'Cross-origin request rejected.');
            }

            // Dispatch to matched route handler.
            $response = $this->router->dispatch($request);
        } catch (HttpException $exception) {
            // Convert HTTP exceptions into error responses.
            $response = $this->errorResponse($request, $exception->getMessage(), $exception->status());
        } catch (Throwable $exception) {
            // Log unexpected failure and return generic error.
            error_log((string) $exception);
            $message = Env::isDebug() ? $exception->getMessage() : 'An unexpected error occurred.';
            $response = $this->errorResponse($request, $message, 500);
        }

        // Apply security headers before returning.
        return $this->secure($response);
    }

    /**
     * Attach standard security headers to the response.
     *
     * @param Response $response The response to harden.
     * @return Response The same response with security headers applied.
     */
    private function secure(Response $response): Response
    {
        // Set hardening headers (CSP, framing, referrer, permissions).
        return $response
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('X-Frame-Options', 'DENY')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->withHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->withHeader('Content-Security-Policy', "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'");
    }

    /**
     * Build a fallback request from server globals.
     * Used when the real request could not be created.
     *
     * @return Request A minimal request built from $_SERVER.
     */
    private function failedRequest(): Request
    {
        // Parse path and method from server globals.
        $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
        return new Request(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), $path, [], [], [], [], $_SERVER);
    }

    /**
     * Build a user-facing error response for the request.
     * API requests receive JSON; other requests receive an HTML page.
     *
     * @param Request $request The request being answered.
     * @param string $message The error message to display.
     * @param int $status The HTTP status code for the response.
     * @return Response The formatted error response.
     */
    private function errorResponse(Request $request, string $message, int $status): Response
    {
        // Return JSON error for API requests.
        if ($request->isApi()) {
            return Response::json(['error' => ['message' => $message]], $status);
        }

        // Escape message and return HTML error page otherwise.
        $safe = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return Response::html('<!doctype html><html lang="vi"><meta charset="utf-8"><title>Lỗi</title><h1>' . $safe . '</h1>', $status);
    }
}
