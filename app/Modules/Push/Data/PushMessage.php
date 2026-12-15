<?php

declare(strict_types=1);

namespace App\Modules\Push\Data;

/** What a browser alert shows: a title, a line of text and where a click goes. Never story text behind the paywall. */
final readonly class PushMessage
{
    public function __construct(
        public string $title,
        public string $body,
        public string $url,
        /** Alerts with the same tag replace each other on the reader's screen. */
        public string $tag,
        public bool $urgent = false,
    ) {}

    public function payload(): string
    {
        return (string) json_encode(['title' => $this->title, 'body' => $this->body, 'url' => $this->url, 'tag' => $this->tag], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
