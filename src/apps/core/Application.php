<?php
declare(strict_types=1);

namespace App\Apps\Core;

use App\Utils\HttpException;
use Throwable;

final class Application
{
    public function __construct(private Container $container, private Router $router)
    {
    }

    public function container(): Container
    {
        return $this->container;
    }

    public function run(): void
    {
        try {
            $request = Request::fromGlobals();
        } catch (HttpException $exception) {
            $request = $this->failedRequest();
            $this->secure($this->errorResponse($request, $exception->getMessage(), $exception->status()))->send();
            return;
        } catch (Throwable $exception) {
            error_log((string) $exception);
            $request = $this->failedRequest();
            $message = Env::isDebug() ? $exception->getMessage() : 'An unexpected error occurred.';
            $this->secure($this->errorResponse($request, $message, 500))->send();
            return;
        }

        $this->handle($request)->send();
    }

    public function handle(Request $request): Response
    {
        try {
            if ($request->isApi() && $request->isMutation() && !$request->sameOrigin()) {
                throw new HttpException(403, 'Cross-origin request rejected.');
            }

            $response = $this->router->dispatch($request);
        } catch (HttpException $exception) {
            $response = $this->errorResponse($request, $exception->getMessage(), $exception->status());
        } catch (Throwable $exception) {
            error_log((string) $exception);
            $message = Env::isDebug() ? $exception->getMessage() : 'An unexpected error occurred.';
            $response = $this->errorResponse($request, $message, 500);
        }

        return $this->secure($response);
    }

    private function secure(Response $response): Response
    {
        return $response
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('X-Frame-Options', 'DENY')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->withHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->withHeader('Content-Security-Policy', "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'");
    }

    private function failedRequest(): Request
    {
        $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
        return new Request(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), $path, [], [], [], [], $_SERVER);
    }

    private function errorResponse(Request $request, string $message, int $status): Response
    {
        if ($request->isApi()) {
            return Response::json(['error' => ['message' => $message]], $status);
        }

        $safe = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return Response::html('<!doctype html><html lang="vi"><meta charset="utf-8"><title>Lỗi</title><h1>' . $safe . '</h1>', $status);
    }
}
