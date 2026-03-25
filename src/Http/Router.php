<?php

declare(strict_types=1);

namespace EveryPay\Http;

use EveryPay\Http\Middleware\Pipeline;
use EveryPay\Contracts\MiddlewareInterface;

class Router
{
    private array $routes     = [];
    private array $middleware = [];

    public function post(string $path, callable $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    public function get(string $path, callable $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function addMiddleware(MiddlewareInterface $middleware): void
    {
        $this->middleware[] = $middleware;
    }

    public function dispatch(Request $request): void
    {
        $method = $request->getMethod();
        $path   = $request->getPath();

        if (!isset($this->routes[$method][$path])) {
            Response::notFound('Route not found')->send();
            return;
        }

        $handler  = $this->routes[$method][$path];
        $pipeline = new Pipeline();

        foreach ($this->middleware as $middleware) {
            $pipeline->pipe($middleware);
        }

        $response = $pipeline->run($request, $handler);
        $response->send();
    }
}