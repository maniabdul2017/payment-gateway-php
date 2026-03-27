<?php

declare(strict_types=1);

namespace EveryPay\Contracts;

interface MailerInterface
{
    public function send(
        string $to,
        string $subject,
        string $body
    ): void;
}