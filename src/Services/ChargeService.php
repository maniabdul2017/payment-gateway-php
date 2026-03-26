<?php

declare(strict_types=1);

namespace EveryPay\Services;

use EveryPay\Contracts\ChargeRepositoryInterface;
use EveryPay\Contracts\MerchantRepositoryInterface;
use EveryPay\Factories\PspFactory;
use EveryPay\Model\Charge;
use EveryPay\Model\Merchant;

class ChargeService
{
    public function __construct(
        private readonly ChargeRepositoryInterface   $chargeRepository,
        private readonly MerchantRepositoryInterface $merchantRepository,
        private readonly \PDO                        $db,
    ) {}

    public function charge(Merchant $merchant, array $data): Charge
    {
        // Step 1: Check idempotency
        $idempotencyKey = $data['idempotency_key']
            ?? $this->generateIdempotencyKey($merchant->id, $data);

        $existingCharge = $this->chargeRepository->findByIdempotencyKey($idempotencyKey);
        if ($existingCharge !== null) {
            return $existingCharge;
        }

        // Step 2: Create PSP instance
        $psp = PspFactory::create($merchant->psp);

        // ─────────────────────────────────────────────────────────────
        // PHASE 1: Always save as PENDING first
        // We always want a record even if PSP fails
        // ─────────────────────────────────────────────────────────────
        $this->db->beginTransaction();
        try {
            $charge = $this->chargeRepository->save(
                new Charge(
                    id:             null,
                    merchantId:     $merchant->id,
                    idempotencyKey: $idempotencyKey,
                    amount:         (int) $data['amount'],
                    currency:       $data['currency'] ?? 'EUR',
                    status:         'pending',
                    psp:            $merchant->psp,
                    pspResponse:    null,
                    createdAt:      null,
                )
            );
            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw new \RuntimeException(
                'Failed to create charge record: ' . $e->getMessage()
            );
        }

        // ─────────────────────────────────────────────────────────────
        // PHASE 2: Call PSP + update status
        // If this fails → record stays PENDING → can be investigated
        // ─────────────────────────────────────────────────────────────
        $this->db->beginTransaction();
        try {
            $pspResult = $psp->charge($data);

            $updatedCharge = new Charge(
                id:             $charge->id,
                merchantId:     $charge->merchantId,
                idempotencyKey: $charge->idempotencyKey,
                amount:         $charge->amount,
                currency:       $charge->currency,
                status:         $pspResult->success ? 'success' : 'failed',
                psp:            $charge->psp,
                pspResponse:    json_encode([
                    'message'        => $pspResult->message,
                    'transaction_id' => $pspResult->transactionId,
                ]),
                createdAt:      $charge->createdAt,
            );

            $finalCharge = $this->chargeRepository->update($updatedCharge);
            $this->db->commit();

            return $finalCharge;

        } catch (\Exception $e) {
            $this->db->rollBack();

            // Phase 2 failed — save as failed in its own transaction
            // so we always have a record
            $this->saveAsFailed($charge, $e->getMessage());

            throw $e;
        }
    }

    public function getChargesForReport(
        int $merchantId,
        string $from,
        string $to
    ): array {
        return $this->chargeRepository->findByMerchantAndDateRange(
            $merchantId,
            $from,
            $to
        );
    }

    private function saveAsFailed(Charge $charge, string $reason): void
    {
        try {
            $this->db->beginTransaction();

            $this->chargeRepository->update(
                new Charge(
                    id:             $charge->id,
                    merchantId:     $charge->merchantId,
                    idempotencyKey: $charge->idempotencyKey,
                    amount:         $charge->amount,
                    currency:       $charge->currency,
                    status:         'failed',
                    psp:            $charge->psp,
                    pspResponse:    json_encode([
                        'message'        => 'System error: ' . $reason,
                        'transaction_id' => null,
                    ]),
                    createdAt:      $charge->createdAt,
                )
            );

            $this->db->commit();

        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log('Failed to update charge status: ' . $e->getMessage());
        }
    }

    private function generateIdempotencyKey(int $merchantId, array $data): string
    {
        return hash('sha256', $merchantId . json_encode($data) . microtime());
    }
}