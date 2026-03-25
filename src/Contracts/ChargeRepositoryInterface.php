<?php

declare(strict_types=1);

namespace EveryPay\Contracts;

use EveryPay\Model\Charge;

interface ChargeRepositoryInterface
{
    public function save(Charge $charge): Charge;
    public function update(Charge $charge): Charge;
    public function findByIdempotencyKey(string $key): ?Charge;
    public function findByMerchantAndDateRange(
        int $merchantId,
        string $from,
        string $to
    ): array;
}