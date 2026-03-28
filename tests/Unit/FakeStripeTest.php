<?php

declare(strict_types=1);

namespace EveryPay\Tests\Unit;

use EveryPay\PSP\FakeStripe;
use EveryPay\PSP\PspResult;
use PHPUnit\Framework\TestCase;

class FakeStripeTest extends TestCase
{
    private FakeStripe $stripe;

    protected function setUp(): void
    {
        $this->stripe = new FakeStripe();
    }

    public function test_charge_returns_psp_result(): void
    {
        $result = $this->stripe->charge([
            'amount'       => 1000,
            'card_number'  => '4532015112830366',
            'cvv'          => '123',
            'expiry_month' => '12',
            'expiry_year'  => '2027',
        ]);

        $this->assertInstanceOf(PspResult::class, $result);
        $this->assertIsBool($result->success);
        $this->assertNotEmpty($result->message);
    }

    public function test_successful_charge_has_transaction_id(): void
    {
        // Run multiple times to get a success
        $result = null;
        for ($i = 0; $i < 20; $i++) {
            $result = $this->stripe->charge([
                'amount'       => 1000,
                'card_number'  => '4532015112830366',
                'cvv'          => '123',
                'expiry_month' => '12',
                'expiry_year'  => '2027',
            ]);
            if ($result->success) break;
        }

        if ($result->success) {
            $this->assertStringStartsWith('stripe_', $result->transactionId);
        }

        $this->assertInstanceOf(PspResult::class, $result);
    }

    public function test_missing_card_number_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->stripe->charge([
            'amount'       => 1000,
            'cvv'          => '123',
            'expiry_month' => '12',
            'expiry_year'  => '2027',
        ]);
    }

    public function test_invalid_card_number_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid card number');

        $this->stripe->charge([
            'amount'       => 1000,
            'card_number'  => '1234567890123456',
            'cvv'          => '123',
            'expiry_month' => '12',
            'expiry_year'  => '2027',
        ]);
    }

    public function test_expired_card_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Card has expired');

        $this->stripe->charge([
            'amount'       => 1000,
            'card_number'  => '4532015112830366',
            'cvv'          => '123',
            'expiry_month' => '01',
            'expiry_year'  => '2020',
        ]);
    }

    public function test_invalid_cvv_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('CVV must be 3 or 4 digits');

        $this->stripe->charge([
            'amount'       => 1000,
            'card_number'  => '4532015112830366',
            'cvv'          => '1',
            'expiry_month' => '12',
            'expiry_year'  => '2027',
        ]);
    }

    public function test_zero_amount_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Amount must be greater than 0');

        $this->stripe->charge([
            'amount'       => 0,
            'card_number'  => '4532015112830366',
            'cvv'          => '123',
            'expiry_month' => '12',
            'expiry_year'  => '2027',
        ]);
    }
}