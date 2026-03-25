<?php

declare(strict_types=1);

namespace EveryPay\Http\Middleware;

use EveryPay\Contracts\MiddlewareInterface;
use EveryPay\Http\Request;
use EveryPay\Http\Response;

class JsonMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): mixed
    {
        if (in_array($request->getMethod(), ['POST', 'PUT', 'PATCH'])) {
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

            if (!str_contains($contentType, 'application/json')) {
                return Response::error(
                    'Content-Type must be application/json',
                    415
                );
            }
        }

        header('Content-Type: application/json');

        return $next($request);
    }
}