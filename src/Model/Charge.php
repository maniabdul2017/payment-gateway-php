<?php

declare(strict_types=1);

namespace EveryPay\Model;

class Charge
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $merchantId,
        public readonly string $idempotencyKey,
        public readonly int $amount,
        public readonly string $currency,
        public readonly string $status,
        public readonly string $psp,
        public readonly ?string $pspResponse,
        public readonly ?string $createdAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: isset($data['id']) ? (int) $data['id'] : null,
            merchantId: (int) $data['merchant_id'],
            idempotencyKey: $data['idempotency_key'],
            amount: (int) $data['amount'],
            currency: $data['currency'] ?? 'EUR',
            status: $data['status'],
            psp: $data['psp'],
            pspResponse: $data['psp_response'] ?? null,
            createdAt: $data['created_at'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'id'               => $this->id,
            'merchant_id'      => $this->merchantId,
            'idempotency_key'  => $this->idempotencyKey,
            'amount'           => $this->amount,
            'currency'         => $this->currency,
            'status'           => $this->status,
            'psp'              => $this->psp,
            'psp_response'     => $this->pspResponse,
            'created_at'       => $this->createdAt,
        ];
    }
}