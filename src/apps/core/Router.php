<?php
declare(strict_types=1);

namespace App\Apps\Core;

use Closure;

final class Router
{
    private array $routes = [];
    private array $prefixes = [];

    public function __construct(private Container $container)
    {
    }

    public function get(string $path, array $action, array $middleware = []): void
    {
        $this->add('GET', $path, $action, $middleware);
    }

    public function post(string $path, array $action, array $middleware = []): void
    {
        $this->add('POST', $path, $action, $middleware);
    }

    public function put(string $path, array $action, array $middleware = []): void
    {
        $this->add('PUT', $path, $action, $middleware);
    }

    public function options(string $path, array $action, array $middleware = []): void
    {
        $this->add('OPTIONS', $path, $action, $middleware);
    }

    public function patch(string $path, array $action, array $middleware = []): void
    {
        $this->add('PATCH', $path, $action, $middleware);
    }

    public function delete(string $path, array $action, array $middleware = []): void
    {
        $this->add('DELETE', $path, $action, $middleware);
    }

    public function group(string $prefix, Closure $register): void
    {
        $this->prefixes[] = $this->currentPrefix() . '/' . trim($prefix, '/');

        try {
            $register($this);
        } finally {
            array_pop($this->prefixes);
        }
    }

    public function dispatch(Request $request): Response
    {
        $pathMatched = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $request->path(), $matches)) {
                continue;
            }

            $pathMatched = true;
            $methodMatches = $route['method'] === $request->method()
                || ($request->method() === 'HEAD' && $route['method'] === 'GET');

            if (!$methodMatches) {
                continue;
            }

            $parameters = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            $handler = fn (Request $current): Response => $this->invoke($route['action'], $current, $parameters);

            foreach (array_reverse($route['middleware']) as $middlewareClass) {
                $next = $handler;
                $handler = fn (Request $current): Response => $this->container->get($middlewareClass)->handle($current, $next);
            }

            $response = $handler($request);
            return $request->method() === 'HEAD' ? $response->withoutBody() : $response;
        }

        if ($pathMatched) {
            $allowed = array_values(array_unique(array_map(
                static fn (array $route): string => $route['method'],
                array_filter($this->routes, static fn (array $route): bool => preg_match($route['pattern'], $request->path()) === 1)
            )));

            if (in_array('GET', $allowed, true)) {
                $allowed[] = 'HEAD';
            }

            return Response::json(['error' => ['message' => 'Method not allowed.']], 405)
                ->withHeader('Allow', implode(', ', array_unique($allowed)));
        }

        return $request->isApi()
            ? Response::json(['error' => ['message' => 'Not found.']], 404)
            : Response::html('<!doctype html><html lang="vi"><meta charset="utf-8"><title>404</title><h1>Không tìm thấy trang</h1>', 404);
    }

    private function add(string $method, string $path, array $action, array $middleware): void
    {
        $fullPath = $this->currentPrefix() . '/' . trim($path, '/');
        $fullPath = $fullPath === '' ? '/' : $fullPath;
        $tokens = preg_split('/(\{[A-Za-z_][A-Za-z0-9_]*\})/', $fullPath, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $pattern = '';

        foreach ($tokens as $token) {
            if (preg_match('/^\{([A-Za-z_][A-Za-z0-9_]*)\}$/D', $token, $match)) {
                $pattern .= '(?P<' . $match[1] . '>[^/]+)';
                continue;
            }

            $pattern .= preg_quote($token, '#');
        }

        $this->routes[] = [
            'method' => $method,
            'pattern' => '#^' . $pattern . '/?$#',
            'action' => $action,
            'middleware' => $middleware
        ];
    }

    private function currentPrefix(): string
    {
        return $this->prefixes === [] ? '' : end($this->prefixes);
    }

    private function invoke(array $action, Request $request, array $parameters): Response
    {
        [$class, $method] = $action;
        $response = $this->container->get($class)->{$method}($request, $parameters);
        return $response instanceof Response ? $response : Response::json(['data' => $response]);
    }
}
