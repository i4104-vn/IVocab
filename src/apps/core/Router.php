<?php
declare(strict_types=1);

namespace App\Apps\Core;

use Closure;

final class Router
{
    private array $routes = [];
    private array $prefixes = [];

    /**
     * Create a router that resolves handlers through the container.
     *
     * @param Container $container Container used to instantiate actions and middleware.
     * @return void
     */
    public function __construct(private Container $container)
    {
    }

    /**
     * Register a route that responds to GET requests.
     *
     * @param string $path Route pattern, may contain {param} placeholders.
     * @param array $action Handler as [class, method].
     * @param array $middleware Middleware class names wrapping the handler.
     * @return void
     */
    public function get(string $path, array $action, array $middleware = []): void
    {
        $this->add('GET', $path, $action, $middleware);
    }

    /**
     * Register a route that responds to POST requests.
     *
     * @param string $path Route pattern, may contain {param} placeholders.
     * @param array $action Handler as [class, method].
     * @param array $middleware Middleware class names wrapping the handler.
     * @return void
     */
    public function post(string $path, array $action, array $middleware = []): void
    {
        $this->add('POST', $path, $action, $middleware);
    }

    /**
     * Register a route that responds to PUT requests.
     *
     * @param string $path Route pattern, may contain {param} placeholders.
     * @param array $action Handler as [class, method].
     * @param array $middleware Middleware class names wrapping the handler.
     * @return void
     */
    public function put(string $path, array $action, array $middleware = []): void
    {
        $this->add('PUT', $path, $action, $middleware);
    }

    /**
     * Register a route that responds to OPTIONS requests.
     *
     * @param string $path Route pattern, may contain {param} placeholders.
     * @param array $action Handler as [class, method].
     * @param array $middleware Middleware class names wrapping the handler.
     * @return void
     */
    public function options(string $path, array $action, array $middleware = []): void
    {
        $this->add('OPTIONS', $path, $action, $middleware);
    }

    /**
     * Register a route that responds to PATCH requests.
     *
     * @param string $path Route pattern, may contain {param} placeholders.
     * @param array $action Handler as [class, method].
     * @param array $middleware Middleware class names wrapping the handler.
     * @return void
     */
    public function patch(string $path, array $action, array $middleware = []): void
    {
        $this->add('PATCH', $path, $action, $middleware);
    }

    /**
     * Register a route that responds to DELETE requests.
     *
     * @param string $path Route pattern, may contain {param} placeholders.
     * @param array $action Handler as [class, method].
     * @param array $middleware Middleware class names wrapping the handler.
     * @return void
     */
    public function delete(string $path, array $action, array $middleware = []): void
    {
        $this->add('DELETE', $path, $action, $middleware);
    }

    /**
     * Register routes under a shared path prefix.
     * The prefix is pushed before registering and popped afterwards.
     *
     * @param string $prefix Prefix appended to every route in the group.
     * @param Closure $register Callback receiving this router.
     * @return void
     */
    public function group(string $prefix, Closure $register): void
    {
        // Push prefix, register routes, then restore previous prefix.
        $this->prefixes[] = $this->currentPrefix() . '/' . trim($prefix, '/');

        try {
            $register($this);
        } finally {
            array_pop($this->prefixes);
        }
    }

    /**
     * Match the request against registered routes and run the pipeline.
     * Returns 404 when no path matches and 405 when only the method differs.
     *
     * @param Request $request The incoming request to dispatch.
     * @return Response The response produced by the matched handler.
     */
    public function dispatch(Request $request): Response
    {
        // Find first route matching path and method.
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

            // Wrap handler with middleware in reverse order.
            $parameters = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            $handler = fn (Request $current): Response => $this->invoke($route['action'], $current, $parameters);

            foreach (array_reverse($route['middleware']) as $middlewareClass) {
                $next = $handler;
                $handler = fn (Request $current): Response => $this->container->get($middlewareClass)->handle($current, $next);
            }

            // Run pipeline; strip body for HEAD requests.
            $response = $handler($request);
            return $request->method() === 'HEAD' ? $response->withoutBody() : $response;
        }

        // Path matched but method did not: return 405 with Allow header.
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

        // No path matched: return JSON or HTML 404.
        return $request->isApi()
            ? Response::json(['error' => ['message' => 'Not found.']], 404)
            : Response::html('<!doctype html><html lang="vi"><meta charset="utf-8"><title>404</title><h1>Không tìm thấy trang</h1>', 404);
    }

    /**
     * Compile a route path into a regex pattern and store it.
     * {param} placeholders become named capture groups.
     *
     * @param string $method HTTP method the route responds to.
     * @param string $path Route path, optionally with {param} placeholders.
     * @param array $action Handler as [class, method].
     * @param array $middleware Middleware class names wrapping the handler.
     * @return void
     */
    private function add(string $method, string $path, array $action, array $middleware): void
    {
        // Merge route path with the current group prefix.
        $fullPath = rtrim($this->currentPrefix() . '/' . trim($path, '/'), '/');
        $fullPath = $fullPath === '' ? '/' : $fullPath;
        $tokens = preg_split('/(\{[A-Za-z_][A-Za-z0-9_]*\})/', $fullPath, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $pattern = '';

        // Convert each token into a regex fragment.
        foreach ($tokens as $token) {
            if (preg_match('/^\{([A-Za-z_][A-Za-z0-9_]*)\}$/D', $token, $match)) {
                $pattern .= '(?P<' . $match[1] . '>[^/]+)';
                continue;
            }

            $pattern .= preg_quote($token, '#');
        }

        // Append compiled route to the route table.
        $this->routes[] = [
            'method' => $method,
            'pattern' => '#^' . $pattern . '/?$#',
            'action' => $action,
            'middleware' => $middleware
        ];
    }

    /**
     * Get the prefix of the innermost active route group.
     *
     * @return string Current prefix, or an empty string when outside groups.
     */
    private function currentPrefix(): string
    {
        return $this->prefixes === [] ? '' : end($this->prefixes);
    }

    /**
     * Call a route action and normalize its return value to a response.
     * Non-Response returns are wrapped in a JSON data response.
     *
     * @param array $action Handler as [class, method].
     * @param Request $request The request passed to the handler.
     * @param array $parameters Captured path parameters.
     * @return Response The handler's response.
     */
    private function invoke(array $action, Request $request, array $parameters): Response
    {
        // Resolve controller and call its action method.
        [$class, $method] = $action;
        $response = $this->container->get($class)->{$method}($request, $parameters);
        return $response instanceof Response ? $response : Response::json(['data' => $response]);
    }
}
