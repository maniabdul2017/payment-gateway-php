<?php

declare(strict_types=1);

namespace EveryPay\Validators;

class PaypalValidator
{
    public function validate(array $data): void
    {
        $this->validateEmail($data['email'] ?? '');
        $this->validatePassword($data['password'] ?? '');
        $this->validateAmount($data['amount'] ?? 0);
    }

    private function validateEmail(string $email): void
    {
        if (empty($email)) {
            throw new \InvalidArgumentException('Email is required');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Invalid email address');
        }
    }

    private function validatePassword(string $password): void
    {
        if (empty($password)) {
            throw new \InvalidArgumentException('Password is required');
        }

        if (strlen($password) < 6) {
            throw new \InvalidArgumentException(
                'Password must be at least 6 characters'
            );
        }
    }

    private function validateAmount(int $amount): void
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException(
                'Amount must be greater than 0'
            );
        }
    }
}