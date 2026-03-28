<?php

declare(strict_types=1);

namespace EveryPay\Tests\Unit;

use EveryPay\Validators\CardValidator;
use PHPUnit\Framework\TestCase;

class CardValidatorTest extends TestCase
{
    private CardValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new CardValidator();
    }

    public function test_valid_card_passes_validation(): void
    {
        $this->expectNotToPerformAssertions();

        $this->validator->validate([
            'amount'       => 1000,
            'card_number'  => '4532015112830366',
            'cvv'          => '123',
            'expiry_month' => '12',
            'expiry_year'  => '2027',
        ]);
    }

    public function test_invalid_card_number_fails_luhn(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid card number');

        $this->validator->validate([
            'amount'       => 1000,
            'card_number'  => '1234567890123456',
            'cvv'          => '123',
            'expiry_month' => '12',
            'expiry_year'  => '2027',
        ]);
    }

    public function test_card_number_too_short_fails(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->validator->validate([
            'amount'       => 1000,
            'card_number'  => '12345',
            'cvv'          => '123',
            'expiry_month' => '12',
            'expiry_year'  => '2027',
        ]);
    }

    public function test_invalid_cvv_fails(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('CVV must be 3 or 4 digits');

        $this->validator->validate([
            'amount'       => 1000,
            'card_number'  => '4532015112830366',
            'cvv'          => '1',
            'expiry_month' => '12',
            'expiry_year'  => '2027',
        ]);
    }

    public function test_expired_card_fails(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Card has expired');

        $this->validator->validate([
            'amount'       => 1000,
            'card_number'  => '4532015112830366',
            'cvv'          => '123',
            'expiry_month' => '01',
            'expiry_year'  => '2020',
        ]);
    }

    public function test_invalid_expiry_month_fails(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Expiry month must be between 01 and 12');

        $this->validator->validate([
            'amount'       => 1000,
            'card_number'  => '4532015112830366',
            'cvv'          => '123',
            'expiry_month' => '13',
            'expiry_year'  => '2027',
        ]);
    }

    public function test_zero_amount_fails(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Amount must be greater than 0');

        $this->validator->validate([
            'amount'       => 0,
            'card_number'  => '4532015112830366',
            'cvv'          => '123',
            'expiry_month' => '12',
            'expiry_year'  => '2027',
        ]);
    }

    public function test_negative_amount_fails(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Amount must be greater than 0');

        $this->validator->validate([
            'amount'       => -100,
            'card_number'  => '4532015112830366',
            'cvv'          => '123',
            'expiry_month' => '12',
            'expiry_year'  => '2027',
        ]);
    }
}