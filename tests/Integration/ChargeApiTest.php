<?php

declare(strict_types=1);

namespace EveryPay\Tests\Integration;

use EveryPay\Repository\SQLiteMerchantRepository;
use EveryPay\Repository\SQLiteChargeRepository;
use EveryPay\Services\ChargeService;
use EveryPay\Factories\PspFactory;
use PHPUnit\Framework\TestCase;

class ChargeApiTest extends TestCase
{
    private \PDO $db;
    private SQLiteMerchantRepository $merchantRepository;
    private SQLiteChargeRepository $chargeRepository;
    private ChargeService $chargeService;

    protected function setUp(): void
    {
        // Use in-memory SQLite for tests — no file created
        $this->db = new \PDO('sqlite::memory:');
        $this->db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);

        // Run migrations on in-memory DB
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS merchants (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL,
                api_key TEXT NOT NULL UNIQUE,
                psp TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS charges (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                merchant_id INTEGER NOT NULL,
                idempotency_key TEXT NOT NULL UNIQUE,
                amount INTEGER NOT NULL,
                currency TEXT NOT NULL DEFAULT 'EUR',
                status TEXT NOT NULL,
                psp TEXT NOT NULL,
                psp_response TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (merchant_id) REFERENCES merchants(id)
            );

            INSERT INTO merchants (name, email, api_key, psp) VALUES
            ('Test Merchant Stripe', 'stripe@test.com', 'test_stripe_key', 'fakeStripe'),
            ('Test Merchant Paypal', 'paypal@test.com', 'test_paypal_key', 'fakePaypal');
        ");

        $this->merchantRepository = new SQLiteMerchantRepository($this->db);
        $this->chargeRepository   = new SQLiteChargeRepository($this->db);

        $this->chargeService = new ChargeService(
            chargeRepository:   $this->chargeRepository,
            merchantRepository: $this->merchantRepository,
            db:                 $this->db,
        );
    }

    public function test_stripe_charge_saves_to_database(): void
    {
        $merchant = $this->merchantRepository->findByApiKey('test_stripe_key');
        $this->assertNotNull($merchant);

        $charge = $this->chargeService->charge($merchant, [
            'amount'       => 1000,
            'currency'     => 'EUR',
            'card_number'  => '4532015112830366',
            'cvv'          => '123',
            'expiry_month' => '12',
            'expiry_year'  => '2027',
        ]);

        $this->assertNotNull($charge->id);
        $this->assertEquals(1000, $charge->amount);
        $this->assertEquals('EUR', $charge->currency);
        $this->assertEquals('fakeStripe', $charge->psp);
        $this->assertContains($charge->status, ['success', 'failed']);
    }

    public function test_paypal_charge_saves_to_database(): void
    {
        $merchant = $this->merchantRepository->findByApiKey('test_paypal_key');
        $this->assertNotNull($merchant);

        $charge = $this->chargeService->charge($merchant, [
            'amount'   => 2000,
            'currency' => 'EUR',
            'email'    => 'customer@test.com',
            'password' => 'secret123',
        ]);

        $this->assertNotNull($charge->id);
        $this->assertEquals(2000, $charge->amount);
        $this->assertEquals('fakePaypal', $charge->psp);
        $this->assertContains($charge->status, ['success', 'failed']);
    }

    public function test_idempotency_returns_same_charge(): void
    {
        $merchant = $this->merchantRepository->findByApiKey('test_stripe_key');

        $data = [
            'amount'          => 1000,
            'currency'        => 'EUR',
            'card_number'     => '4532015112830366',
            'cvv'             => '123',
            'expiry_month'    => '12',
            'expiry_year'     => '2027',
            'idempotency_key' => 'unique-test-key-123',
        ];

        $first  = $this->chargeService->charge($merchant, $data);
        $second = $this->chargeService->charge($merchant, $data);

        // Must return same charge ID
        $this->assertEquals($first->id, $second->id);
    }

    public function test_merchant_not_found_by_wrong_api_key(): void
    {
        $merchant = $this->merchantRepository->findByApiKey('wrong_key');
        $this->assertNull($merchant);
    }

    public function test_invalid_card_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $merchant = $this->merchantRepository->findByApiKey('test_stripe_key');

        $this->chargeService->charge($merchant, [
            'amount'       => 1000,
            'card_number'  => '1234567890123456',
            'cvv'          => '123',
            'expiry_month' => '12',
            'expiry_year'  => '2027',
        ]);
    }

    public function test_charges_retrieved_by_date_range(): void
    {
        $merchant = $this->merchantRepository->findByApiKey('test_stripe_key');

        // Create a charge
        $this->chargeService->charge($merchant, [
            'amount'       => 1000,
            'currency'     => 'EUR',
            'card_number'  => '4532015112830366',
            'cvv'          => '123',
            'expiry_month' => '12',
            'expiry_year'  => '2027',
        ]);

        $charges = $this->chargeService->getChargesForReport(
            merchantId: $merchant->id,
            from:       date('Y-m-d 00:00:00', strtotime('-1 day')),
            to:         date('Y-m-d 23:59:59'),
        );

        $this->assertNotEmpty($charges);
        $this->assertEquals(1000, $charges[0]->amount);
    }
}