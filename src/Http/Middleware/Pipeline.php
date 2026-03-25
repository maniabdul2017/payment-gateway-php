<?php

declare(strict_types=1);

namespace EveryPay\Http\Middleware;

use EveryPay\Contracts\MiddlewareInterface;
use EveryPay\Http\Request;
use EveryPay\Http\Response;

class Pipeline
{
    private array $middlewares = [];

    public function pipe(MiddlewareInterface $middleware): self
    {
        $this->middlewares[] = $middleware;
        return $this;
    }

    public function run(Request $request, callable $handler): Response
    {
        $pipeline = array_reduce(
            array_reverse($this->middlewares),
            fn(callable $next, MiddlewareInterface $middleware) =>
                fn(Request $req) => $middleware->handle($req, $next),
            $handler
        );

        return $pipeline($request);
    }
}