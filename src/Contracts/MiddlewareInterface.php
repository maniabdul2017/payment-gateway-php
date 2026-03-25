<?php

declare(strict_types=1);

namespace EveryPay\Contracts;

use EveryPay\Http\Request;
use EveryPay\Http\Response;

interface MiddlewareInterface
{
    public function handle(Request $request, callable $next): mixed;
}