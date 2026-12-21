<?php
declare(strict_types=1);

namespace Denors\Http;

final readonly class Response
{
    public const SECURITY_HEADERS = [
        'Cache-Control' => 'no-store',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'same-origin',
        'X-Frame-Options' => 'DENY',
        'Content-Security-Policy' => "default-src 'self'; script-src 'self'; object-src 'none'; "
            . "form-action 'self'; frame-ancestors 'none'; base-uri 'none'",
    ];

    /** @param array<string, string> $headers */
    public function __construct(
        public string $body,
        public int $status = 200,
        public array $headers = [],
    ) {}

    public function send(bool $head = false): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        if (!$head) {
            echo $this->body;
        }
    }
}
