<?php

declare(strict_types=1);

namespace EveryPay\Mail;

use EveryPay\Contracts\MailerInterface;

class LogMailer implements MailerInterface
{
    public function send(
        string $to,
        string $subject,
        string $body
    ): void {
        // Create unique filename per email
        // Format: 2026-03-22_14-30-00_merchant@example.com.log
        $filename = sprintf(
            '%s_%s.log',
            date('Y-m-d_H-i-s'),
            preg_replace('/[^a-zA-Z0-9]/', '_', $to)
        );

        $logPath = __DIR__ . '/../../storage/logs/' . $filename;

        $content = sprintf(
            "TO      : %s\nSUBJECT : %s\nDATE    : %s\n%s\n%s\n",
            $to,
            $subject,
            date('Y-m-d H:i:s'),
            str_repeat('=', 60),
            $body,
        );

        // Create logs directory if it doesn't exist
        $logsDir = __DIR__ . '/../../storage/logs/';
        if (!is_dir($logsDir)) {
            mkdir($logsDir, 0777, true);
        }

        file_put_contents($logPath, $content);

        echo "Email logged to: storage/logs/{$filename}\n";
    }
}