<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

use Carbon\CarbonImmutable;

/** A call an outside service made to us, exactly as it arrived (stored before anything acts on it). */
final readonly class IncomingWebhook
{
    /**
     * @param  array<string, string>  $headers  lower-case names
     * @param  array<string, mixed>  $query
     */
    public function __construct(
        public int $id,
        public DriverFamily $family,
        public string $driver,
        public array $headers,
        public string $body,
        public array $query,
        public CarbonImmutable $receivedAt,
    ) {}

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    /** @return array<array-key, mixed> the body as JSON or form fields */
    public function fields(): array
    {
        $json = json_decode($this->body, true);

        if (is_array($json)) {
            return $json;
        }

        parse_str($this->body, $form);

        return $form;
    }
}
