<?php

declare(strict_types=1);

namespace App\Modules\Platform\Chat;

use App\Modules\Platform\Contracts\ChecksConnection;
use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Platform\Contracts\TeamChat;
use App\Modules\Platform\Data\ChatMessage;
use App\Modules\Platform\Data\DriverConfig;

/** Slack, through an incoming webhook (https://hooks.slack.com/services/…). */
final readonly class SlackChat implements ChecksConnection, TeamChat
{
    use PostsToWebhook;

    public const string KEY = 'slack';

    public function __construct(private DriverConfig $config, private PublicWeb $web) {}

    /** @return array<string, mixed> */
    private function payload(ChatMessage $message): array
    {
        $lines = ['*'.$this->escape($message->label).'*: <'.$message->url.'|'.$this->escape($message->title).'>'];

        if ($message->body !== null && $message->body !== '') {
            $lines[] = $this->escape($message->body);
        }

        if ($message->by !== null) {
            $lines[] = '_'.$this->escape((string) __('platform.chat.by', ['name' => $message->by])).'_';
        }

        return ['text' => implode("\n", $lines), 'unfurl_links' => false];
    }

    private function accepts(string $host): bool
    {
        return $host === 'hooks.slack.com';
    }

    /** Slack reads &, < and > as markup; text people wrote must stay text. */
    private function escape(string $text): string
    {
        return str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $text);
    }
}
