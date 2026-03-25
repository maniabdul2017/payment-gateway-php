<?php

declare(strict_types=1);

namespace EveryPay\Http;

class Response
{
    private int $statusCode;
    private array $headers = [];
    private mixed $body;

    public function __construct(
        mixed $body = null,
        int $statusCode = 200,
        array $headers = []
    ) {
        $this->body       = $body;
        $this->statusCode = $statusCode;
        $this->headers    = array_merge(
            ['Content-Type' => 'application/json'],
            $headers
        );
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getBody(): mixed
    {
        return $this->body;
    }

    public function send(): void
    {
        http_response_code($this->statusCode);

        foreach ($this->headers as $name => $value) {
            header("{$name}: {$value}");
        }

        if ($this->body !== null) {
            echo json_encode($this->body, JSON_PRETTY_PRINT);
        }
    }

    // ─── Static factories ────────────────────────────────────────────

    public static function success(
        mixed $data,
        int $statusCode = 200
    ): self {
        return new self(
            body: [
                'success' => true,
                'data'    => $data,
            ],
            statusCode: $statusCode,
        );
    }

    public static function created(mixed $data): self
    {
        return self::success($data, 201);
    }

    public static function error(
        string $message,
        int $statusCode = 400,
        ?array $errors = null
    ): self {
        $body = [
            'success' => false,
            'error'   => $message,
        ];

        if ($errors !== null) {
            $body['errors'] = $errors;
        }

        return new self(
            body: $body,
            statusCode: $statusCode,
        );
    }

    public static function notFound(string $message = 'Not found'): self
    {
        return self::error($message, 404);
    }

    public static function unauthorized(string $message = 'Unauthorized'): self
    {
        return self::error($message, 401);
    }

    public static function validationError(string $message): self
    {
        return self::error($message, 422);
    }

    public static function serverError(
        string $message = 'Internal server error'
    ): self {
        return new self(
            body: [
                'success' => false,
                'error'   => $message,
            ],
            statusCode: 500,
        );
    }
}
