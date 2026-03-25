<?php

declare(strict_types=1);

namespace EveryPay\Repository;

use EveryPay\Contracts\ChargeRepositoryInterface;
use EveryPay\Model\Charge;

class SQLiteChargeRepository implements ChargeRepositoryInterface
{
    public function __construct(
        private readonly \PDO $db
    ) {}

    public function save(Charge $charge): Charge
    {
        $stmt = $this->db->prepare('
            INSERT INTO charges 
                (merchant_id, idempotency_key, amount, currency, status, psp, psp_response)
            VALUES 
                (:merchant_id, :idempotency_key, :amount, :currency, :status, :psp, :psp_response)
        ');

        $stmt->execute([
            ':merchant_id'     => $charge->merchantId,
            ':idempotency_key' => $charge->idempotencyKey,
            ':amount'          => $charge->amount,
            ':currency'        => $charge->currency,
            ':status'          => $charge->status,
            ':psp'             => $charge->psp,
            ':psp_response'    => $charge->pspResponse,
        ]);

        return Charge::fromArray([
            'id'               => (int) $this->db->lastInsertId(),
            'merchant_id'      => $charge->merchantId,
            'idempotency_key'  => $charge->idempotencyKey,
            'amount'           => $charge->amount,
            'currency'         => $charge->currency,
            'status'           => $charge->status,
            'psp'              => $charge->psp,
            'psp_response'     => $charge->pspResponse,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
    }

    public function update(Charge $charge): Charge
    {
        $stmt = $this->db->prepare('
            UPDATE charges 
            SET 
                status       = :status,
                psp_response = :psp_response
            WHERE id = :id
        ');

        $stmt->execute([
            ':status'       => $charge->status,
            ':psp_response' => $charge->pspResponse,
            ':id'           => $charge->id,
        ]);

        return $charge;
    }

    public function findByIdempotencyKey(string $key): ?Charge
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM charges WHERE idempotency_key = :key LIMIT 1'
        );

        $stmt->execute([':key' => $key]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return Charge::fromArray($row);
    }

    public function findByMerchantAndDateRange(
        int $merchantId,
        string $from,
        string $to
    ): array {
        $stmt = $this->db->prepare('
            SELECT * FROM charges
            WHERE 
                merchant_id = :merchant_id
                AND created_at BETWEEN :from AND :to
            ORDER BY created_at DESC
        ');

        $stmt->execute([
            ':merchant_id' => $merchantId,
            ':from'        => $from,
            ':to'          => $to,
        ]);

        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return array_map(
            fn(array $row) => Charge::fromArray($row),
            $rows
        );
    }
}
