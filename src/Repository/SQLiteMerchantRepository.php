<?php

declare(strict_types=1);

namespace EveryPay\Repository;

use EveryPay\Contracts\MerchantRepositoryInterface;
use EveryPay\Model\Merchant;

class SQLiteMerchantRepository implements MerchantRepositoryInterface
{
    public function __construct(
        private readonly \PDO $db
    ) {}

    public function findByApiKey(string $apiKey): ?Merchant
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM merchants WHERE api_key = :api_key LIMIT 1'
        );

        $stmt->execute([':api_key' => $apiKey]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return Merchant::fromArray($row);
    }

    public function findById(int $id): ?Merchant
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM merchants WHERE id = :id LIMIT 1'
        );

        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return Merchant::fromArray($row);
    }
}