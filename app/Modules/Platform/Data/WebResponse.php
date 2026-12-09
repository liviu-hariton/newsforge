<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/** What PublicWeb fetched: the final address, after redirects, and the answer. */
final readonly class WebResponse
{
    /** @param array<string, string> $headers lower-case names, first value */
    public function __construct(
        public string $url,
        public int $status,
        public array $headers,
        public string $body = '',
        public ?string $path = null,
    ) {}

    public function ok(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    /** @return array<mixed>|null the body as JSON, when it is a JSON array or object */
    public function json(): ?array
    {
        $data = json_decode($this->body, true);

        return is_array($data) ? $data : null;
    }
}
