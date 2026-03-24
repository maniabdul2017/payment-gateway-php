<?php

declare(strict_types=1);

namespace EveryPay\Factories;

use EveryPay\Contracts\PspInterface;
use EveryPay\PSP\FakeStripe;
use EveryPay\PSP\FakePaypal;

class PspFactory
{
    public static function create(string $psp): PspInterface
    {
        return match($psp) {
            'fakeStripe' => new FakeStripe(),
            'fakePaypal' => new FakePaypal(),
            default      => throw new \InvalidArgumentException(
                "Unknown PSP: {$psp}"
            ),
        };
    }
}
