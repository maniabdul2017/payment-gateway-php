<?php

declare(strict_types=1);

namespace EveryPay\Contracts;

use EveryPay\PSP\PspResult;

interface PspInterface
{
    public function charge(array $data): PspResult;
}