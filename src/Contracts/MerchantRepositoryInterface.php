<?php

declare(strict_types=1);

namespace EveryPay\Contracts;

use EveryPay\Model\Merchant;

interface MerchantRepositoryInterface
{
    public function findByApiKey(string $apiKey): ?Merchant;
    public function findById(int $id): ?Merchant;
}