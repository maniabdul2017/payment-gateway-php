<?php

declare(strict_types=1);

namespace EveryPay\Http\Middleware;

use EveryPay\Contracts\MiddlewareInterface;
use EveryPay\Contracts\MerchantRepositoryInterface;
use EveryPay\Http\Request;
use EveryPay\Http\Response;

class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly MerchantRepositoryInterface $merchantRepository,
    ) {}

    public function handle(Request $request, callable $next): mixed
    {
        $apiKey = $request->getHeader('x-api-key');

        if ($apiKey === null) {
            return Response::unauthorized('Missing API key');
        }

        $merchant = $this->merchantRepository->findByApiKey($apiKey);

        if ($merchant === null) {
            return Response::unauthorized('Invalid API key');
        }

        $request->setMerchant($merchant);

        return $next($request);
    }
}