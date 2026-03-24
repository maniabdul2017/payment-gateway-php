<?php

declare(strict_types=1);

namespace EveryPay\PSP;

class PspResult
{
    public function __construct(
        public readonly bool $success,
        public readonly string $message,
        public readonly ?string $transactionId = null,
    ) {}
}