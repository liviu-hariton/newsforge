<?php

declare(strict_types=1);

namespace App\Modules\Platform\Chat;

use App\Modules\Platform\Contracts\ChecksConnection;
use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Platform\Contracts\TeamChat;
use App\Modules\Platform\Data\ChatMessage;
use App\Modules\Platform\Data\DriverConfig;

/**
 * Microsoft Teams, through a Workflows webhook ("Post to a channel when a
 * webhook request is received"), which takes an Adaptive Card. The older
 * Office 365 connector addresses (webhook.office.com) are accepted while
 * Microsoft still serves them.
 */
final readonly class TeamsChat implements ChecksConnection, TeamChat
{
    use PostsToWebhook;

    public const string KEY = 'teams';

    public function __construct(private DriverConfig $config, private PublicWeb $web) {}

    /** @return array<string, mixed> */
    private function payload(ChatMessage $message): array
    {
        $body = [
            ['type' => 'TextBlock', 'text' => $message->label, 'size' => 'Small', 'isSubtle' => true, 'wrap' => true],
            ['type' => 'TextBlock', 'text' => $message->title, 'weight' => 'Bolder', 'size' => 'Medium', 'wrap' => true],
        ];

        if ($message->body !== null && $message->body !== '') {
            $body[] = ['type' => 'TextBlock', 'text' => $message->body, 'wrap' => true];
        }

        if ($message->by !== null) {
            $body[] = ['type' => 'TextBlock', 'text' => (string) __('platform.chat.by', ['name' => $message->by]), 'size' => 'Small', 'isSubtle' => true, 'wrap' => true];
        }

        return [
            'type' => 'message',
            'attachments' => [[
                'contentType' => 'application/vnd.microsoft.card.adaptive',
                'content' => [
                    '$schema' => 'http://adaptivecards.io/schemas/adaptive-card.json',
                    'type' => 'AdaptiveCard',
                    'version' => '1.4',
                    'body' => $body,
                    'actions' => [['type' => 'Action.OpenUrl', 'title' => (string) __('platform.alerts.open'), 'url' => $message->url]],
                ],
            ]],
        ];
    }

    private function accepts(string $host): bool
    {
        return str_ends_with($host, '.logic.azure.com') || str_ends_with($host, '.powerplatform.com') || str_ends_with($host, '.webhook.office.com') || $host === 'webhook.office.com';
    }
}
