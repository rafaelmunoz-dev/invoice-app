<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Minimal router for a REST API with route parameters like /api/clients/{id}.
 */
final class Router
{
    /** @var array<int, array{method: string, pattern: string, handler: callable}> */
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function put(string $path, callable $handler): void
    {
        $this->add('PUT', $path, $handler);
    }

    public function patch(string $path, callable $handler): void
    {
        $this->add('PATCH', $path, $handler);
    }

    public function delete(string $path, callable $handler): void
    {
        $this->add('DELETE', $path, $handler);
    }

    private function add(string $method, string $path, callable $handler): void
    {
        $this->routes[] = [
            'method' => $method,
            'pattern' => self::compile($path),
            'handler' => $handler,
        ];
    }

    /**
     * Turn "/api/clients/{id}" into a regular expression with a named group.
     * Only digits are allowed, so "/api/clients/abc" never reaches a controller.
     */
    public static function compile(string $path): string
    {
        $pattern = preg_replace('#\{([a-z_]+)\}#', '(?P<$1>[0-9]+)', rtrim($path, '/') ?: '/');

        return '#^' . $pattern . '$#';
    }

    /**
     * Find the matching route.
     * "status" is 404 when no path matches and 405 when the path exists but not with this method
     * (e.g. DELETE on a list), so the client gets a clear answer.
     *
     * @return array{status: int, handler?: callable, params?: array<string, string>}
     */
    public function match(string $method, string $uri): array
    {
        $path = rtrim(parse_url($uri, PHP_URL_PATH) ?: '/', '/') ?: '/';
        $pathExists = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }

            $pathExists = true;

            if ($route['method'] === $method) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                return ['status' => 200, 'handler' => $route['handler'], 'params' => $params];
            }
        }

        return ['status' => $pathExists ? 405 : 404];
    }

    public function dispatch(string $method, string $uri): void
    {
        $route = $this->match($method, $uri);

        if ($route['status'] === 404) {
            Response::error('Not found.', 404);
        }
        if ($route['status'] === 405) {
            Response::error('Method not allowed.', 405);
        }

        ($route['handler'])(...array_map('intval', array_values($route['params'])));
    }
}
