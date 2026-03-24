<?php

declare(strict_types=1);

namespace EveryPay\Model;

class Merchant
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly string $apiKey,
        public readonly string $psp,
        public readonly string $createdAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],
            name: $data['name'],
            email: $data['email'],
            apiKey: $data['api_key'],
            psp: $data['psp'],
            createdAt: $data['created_at'],
        );
    }
}