<?php

declare(strict_types=1);

namespace EveryPay\PSP;

use EveryPay\Contracts\PspInterface;
use EveryPay\Validators\PaypalValidator;

class FakePaypal implements PspInterface
{
    private PaypalValidator $validator;

    public function __construct()
    {
        $this->validator = new PaypalValidator();
    }

    public function charge(array $data): PspResult
    {
        $this->validator->validate($data);

        if (random_int(1, 10) === 1) {
            return new PspResult(
                success: false,
                message: 'Payment declined by FakePaypal',
            );
        }

        return new PspResult(
            success: true,
            message: 'Charge successful via FakePaypal',
            transactionId: 'paypal_' . uniqid(),
        );
    }
}