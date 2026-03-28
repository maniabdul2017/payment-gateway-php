<?php

declare(strict_types=1);

namespace EveryPay\Tests\Unit;

use EveryPay\Contracts\ChargeRepositoryInterface;
use EveryPay\Contracts\MerchantRepositoryInterface;
use EveryPay\Model\Charge;
use EveryPay\Model\Merchant;
use EveryPay\Services\ChargeService;
use PHPUnit\Framework\TestCase;

class ChargeServiceTest extends TestCase
{
    private $chargeRepository;
    private $merchantRepository;
    private $db;
    private ChargeService $service;
    private Merchant $merchant;

    protected function setUp(): void
    {
        // Mock repositories
        $this->chargeRepository   = $this->createMock(ChargeRepositoryInterface::class);
        $this->merchantRepository = $this->createMock(MerchantRepositoryInterface::class);

        // Mock PDO
        $this->db = $this->createMock(\PDO::class);
        $this->db->method('beginTransaction')->willReturn(true);
        $this->db->method('commit')->willReturn(true);
        $this->db->method('rollBack')->willReturn(true);

        $this->service = new ChargeService(
            chargeRepository:   $this->chargeRepository,
            merchantRepository: $this->merchantRepository,
            db:                 $this->db,
        );

        // Fake merchant using fakeStripe
        $this->merchant = new Merchant(
            id:        1,
            name:      'Test Merchant',
            email:     'merchant@test.com',
            apiKey:    'test_key',
            psp:       'fakeStripe',
            createdAt: '2026-01-01 00:00:00',
        );
    }

    public function test_returns_existing_charge_on_duplicate_idempotency_key(): void
    {
        $existingCharge = new Charge(
            id:             1,
            merchantId:     1,
            idempotencyKey: 'existing-key',
            amount:         1000,
            currency:       'EUR',
            status:         'success',
            psp:            'fakeStripe',
            pspResponse:    null,
            createdAt:      '2026-01-01 00:00:00',
        );

        // Repository returns existing charge
        $this->chargeRepository
            ->method('findByIdempotencyKey')
            ->willReturn($existingCharge);

        $result = $this->service->charge($this->merchant, [
            'amount'          => 1000,
            'card_number'     => '4532015112830366',
            'cvv'             => '123',
            'expiry_month'    => '12',
            'expiry_year'     => '2027',
            'idempotency_key' => 'existing-key',
        ]);

        // Should return same charge without calling PSP again
        $this->assertSame($existingCharge, $result);
    }

    public function test_charge_saves_pending_first(): void
    {
        $pendingCharge = new Charge(
            id:             1,
            merchantId:     1,
            idempotencyKey: 'test-key',
            amount:         1000,
            currency:       'EUR',
            status:         'pending',
            psp:            'fakeStripe',
            pspResponse:    null,
            createdAt:      '2026-01-01 00:00:00',
        );

        $this->chargeRepository
            ->method('findByIdempotencyKey')
            ->willReturn(null);

        // First call saves as pending
        $this->chargeRepository
            ->expects($this->once())
            ->method('save')
            ->willReturn($pendingCharge);

        // Second call updates status
        $this->chargeRepository
            ->method('update')
            ->willReturn($pendingCharge);

        $this->service->charge($this->merchant, [
            'amount'       => 1000,
            'card_number'  => '4532015112830366',
            'cvv'          => '123',
            'expiry_month' => '12',
            'expiry_year'  => '2027',
        ]);
    }

    public function test_charge_throws_on_invalid_psp(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $invalidMerchant = new Merchant(
            id:        1,
            name:      'Test',
            email:     'test@test.com',
            apiKey:    'key',
            psp:       'unknownPSP',
            createdAt: '2026-01-01 00:00:00',
        );

        $this->chargeRepository
            ->method('findByIdempotencyKey')
            ->willReturn(null);

        $this->service->charge($invalidMerchant, [
            'amount' => 1000,
        ]);
    }
}