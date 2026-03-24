<?php

declare(strict_types=1);

namespace EveryPay\Validators;

class CardValidator
{
    public function validate(array $data): void
    {
        $this->validateCardNumber($data['card_number'] ?? '');
        $this->validateCvv($data['cvv'] ?? '');
        $this->validateExpiry(
            $data['expiry_month'] ?? '',
            $data['expiry_year'] ?? ''
        );
        $this->validateAmount($data['amount'] ?? 0);
    }

    private function validateCardNumber(string $number): void
    {
        // Remove spaces
        $number = str_replace(' ', '', $number);

        if (!preg_match('/^\d{13,19}$/', $number)) {
            throw new \InvalidArgumentException(
                'Card number must be between 13 and 19 digits'
            );
        }

        if (!$this->passesLuhnCheck($number)) {
            throw new \InvalidArgumentException(
                'Invalid card number'
            );
        }
    }

    private function passesLuhnCheck(string $number): bool
    {
        $sum = 0;
        $alternate = false;

        for ($i = strlen($number) - 1; $i >= 0; $i--) {
            $digit = (int) $number[$i];

            if ($alternate) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }

            $sum += $digit;
            $alternate = !$alternate;
        }

        return $sum % 10 === 0;
    }

    private function validateCvv(string $cvv): void
    {
        if (!preg_match('/^\d{3,4}$/', $cvv)) {
            throw new \InvalidArgumentException(
                'CVV must be 3 or 4 digits'
            );
        }
    }

    private function validateExpiry(string $month, string $year): void
    {
        if (!preg_match('/^(0[1-9]|1[0-2])$/', $month)) {
            throw new \InvalidArgumentException(
                'Expiry month must be between 01 and 12'
            );
        }

        if (!preg_match('/^\d{4}$/', $year)) {
            throw new \InvalidArgumentException(
                'Expiry year must be 4 digits'
            );
        }

        $expiry = \DateTime::createFromFormat(
            'Y-m',
            $year . '-' . $month
        );

        $now = new \DateTime();
        $now->modify('first day of this month');

        if ($expiry < $now) {
            throw new \InvalidArgumentException(
                'Card has expired'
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