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
        private readonly ChargeRepositoryInterface $chargeRepository,
        private readonly MerchantRepositoryInterface $merchantRepository,
    ) {}

    public function charge(Merchant $merchant, array $data): Charge
    {
        // Step 1: Check idempotency — prevent duplicate charges
        $idempotencyKey = $data['idempotency_key'] ?? $this->generateIdempotencyKey($merchant->id, $data);
        
        $existingCharge = $this->chargeRepository->findByIdempotencyKey($idempotencyKey);
        if ($existingCharge !== null) {
            return $existingCharge;
        }

        // Step 2: Create PSP instance based on merchant config
        $psp = PspFactory::create($merchant->psp);

        // Step 3: Save charge as PENDING first (before calling PSP)
        $charge = $this->chargeRepository->save(
            new Charge(
                id: null,
                merchantId: $merchant->id,
                idempotencyKey: $idempotencyKey,
                amount: (int) $data['amount'],
                currency: $data['currency'] ?? 'EUR',
                status: 'pending',
                psp: $merchant->psp,
                pspResponse: null,
                createdAt: null,
            )
        );

        try {
            // Step 4: Call PSP
            $pspResult = $psp->charge($data);

            // Step 5: Update charge with PSP result
            $updatedCharge = new Charge(
                id: $charge->id,
                merchantId: $charge->merchantId,
                idempotencyKey: $charge->idempotencyKey,
                amount: $charge->amount,
                currency: $charge->currency,
                status: $pspResult->success ? 'success' : 'failed',
                psp: $charge->psp,
                pspResponse: json_encode([
                    'message'        => $pspResult->message,
                    'transaction_id' => $pspResult->transactionId,
                ]),
                createdAt: $charge->createdAt,
            );

            return $this->chargeRepository->update($updatedCharge);

        } catch (\Exception $e) {
            // Step 6: If anything goes wrong — mark as failed, never leave pending
            $failedCharge = new Charge(
                id: $charge->id,
                merchantId: $charge->merchantId,
                idempotencyKey: $charge->idempotencyKey,
                amount: $charge->amount,
                currency: $charge->currency,
                status: 'failed',
                psp: $charge->psp,
                pspResponse: json_encode([
                    'message' => $e->getMessage(),
                ]),
                createdAt: $charge->createdAt,
            );

            $this->chargeRepository->update($failedCharge);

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

    private function generateIdempotencyKey(int $merchantId, array $data): string
    {
        return hash('sha256', $merchantId . json_encode($data) . microtime());
    }
}