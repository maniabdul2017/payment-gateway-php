<?php

declare(strict_types=1);

namespace EveryPay\Http;

use EveryPay\Model\Merchant;

class Request
{
    private array $body;
    private array $headers;
    private ?Merchant $merchant = null;

    public function __construct()
    {
        $this->body    = $this->parseBody();
        $this->headers = $this->parseHeaders();
    }

    public function getMethod(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public function getPath(): string
    {

        $uri = $_SERVER['REQUEST_URI'] ?? '/';


        $path = parse_url($uri, PHP_URL_PATH);


        $path = str_replace('/index.php', '', $path ?? '/');

        return rtrim($path, '/') ?: '/';
    }

    public function getBody(): array
    {
        return $this->body;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $default;
    }

    public function getHeader(string $key): ?string
    {
        return $this->headers[strtolower($key)] ?? null;
    }

    public function setMerchant(Merchant $merchant): void
    {
        $this->merchant = $merchant;
    }

    public function getMerchant(): ?Merchant
    {
        return $this->merchant;
    }

    private function parseBody(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            return json_decode($raw, true) ?? [];
        }

        return $_POST ?? [];
    }

    private function parseHeaders(): array
    {
        $headers = [];
        foreach (getallheaders() as $name => $value) {
            $headers[strtolower($name)] = $value;
        }
        return $headers;
    }
}
