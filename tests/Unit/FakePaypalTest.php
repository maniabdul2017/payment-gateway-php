<?php

declare(strict_types=1);

namespace EveryPay\Tests\Unit;

use EveryPay\PSP\FakePaypal;
use EveryPay\PSP\PspResult;
use PHPUnit\Framework\TestCase;

class FakePaypalTest extends TestCase
{
    private FakePaypal $paypal;

    protected function setUp(): void
    {
        $this->paypal = new FakePaypal();
    }

    public function test_charge_returns_psp_result(): void
    {
        $result = $this->paypal->charge([
            'amount'   => 1000,
            'email'    => 'customer@example.com',
            'password' => 'secret123',
        ]);

        $this->assertInstanceOf(PspResult::class, $result);
        $this->assertIsBool($result->success);
        $this->assertNotEmpty($result->message);
    }

    public function test_successful_charge_has_transaction_id(): void
    {
        $result = null;
        for ($i = 0; $i < 20; $i++) {
            $result = $this->paypal->charge([
                'amount'   => 1000,
                'email'    => 'customer@example.com',
                'password' => 'secret123',
            ]);
            if ($result->success) break;
        }

        if ($result->success) {
            $this->assertStringStartsWith('paypal_', $result->transactionId);
        }

        $this->assertInstanceOf(PspResult::class, $result);
    }

    public function test_missing_email_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Email is required');

        $this->paypal->charge([
            'amount'   => 1000,
            'password' => 'secret123',
        ]);
    }

    public function test_invalid_email_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid email address');

        $this->paypal->charge([
            'amount'   => 1000,
            'email'    => 'not-an-email',
            'password' => 'secret123',
        ]);
    }

    public function test_missing_password_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Password is required');

        $this->paypal->charge([
            'amount' => 1000,
            'email'  => 'customer@example.com',
        ]);
    }

    public function test_short_password_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Password must be at least 6 characters');

        $this->paypal->charge([
            'amount'   => 1000,
            'email'    => 'customer@example.com',
            'password' => '123',
        ]);
    }

    public function test_zero_amount_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Amount must be greater than 0');

        $this->paypal->charge([
            'amount'   => 0,
            'email'    => 'customer@example.com',
            'password' => 'secret123',
        ]);
    }
}