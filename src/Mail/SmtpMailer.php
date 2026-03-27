<?php

declare(strict_types=1);

namespace EveryPay\Mail;

use EveryPay\Contracts\MailerInterface;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class SmtpMailer implements MailerInterface
{
    public function __construct(
        private readonly string $host,
        private readonly string $username,
        private readonly string $password,
        private readonly int    $port = 587,
        private readonly string $fromEmail = 'noreply@everypay.com',
        private readonly string $fromName  = 'EveryPay',
    ) {}

    public function send(
        string $to,
        string $subject,
        string $body
    ): void {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = $this->host;
            $mail->SMTPAuth   = true;
            $mail->Username   = $this->username;
            $mail->Password   = $this->password;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $this->port;

            $mail->setFrom($this->fromEmail, $this->fromName);
            $mail->addAddress($to);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;

            $mail->send();

        } catch (Exception $e) {
            throw new \RuntimeException(
                'Failed to send email: ' . $e->getMessage()
            );
        }
    }
}