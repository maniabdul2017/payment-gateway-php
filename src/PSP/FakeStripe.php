<?php

declare(strict_types=1);

namespace EveryPay\PSP;

use EveryPay\Contracts\PspInterface;
use EveryPay\Validators\CardValidator;

class FakeStripe implements PspInterface
{
    private CardValidator $validator;

    public function __construct()
    {
        $this->validator = new CardValidator();
    }

    public function charge(array $data): PspResult
    {
        $this->validator->validate($data);

        if (random_int(1, 10) === 1) {
            return new PspResult(
                success: false,
                message: 'Card declined by FakeStripe',
            );
        }

        return new PspResult(
            success: true,
            message: 'Charge successful via FakeStripe',
            transactionId: 'stripe_' . uniqid(),
        );
    }
}