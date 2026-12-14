<?php

declare(strict_types=1);

namespace App\Modules\Platform\Chat;

use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Data\AlertType;
use App\Modules\Platform\Data\ChatMessage;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Jobs\PostToChat;
use Closure;
use Illuminate\Support\Traits\Localizable;

/**
 * Posts staff alerts to the newsroom's chat channels (Settings →
 * Integrations → Team chat): each switched-on chat chooses the kinds of
 * alert it gets. One post per alert, in the newsroom's main language,
 * whoever the alert is for.
 */
final readonly class ChatAlerts
{
    use Localizable;

    public function __construct(private Drivers $drivers, private Editions $editions) {}

    /** The settings field that sends this kind of alert to a chat. */
    public static function field(AlertType $type): string
    {
        return 'alert_'.$type->value;
    }

    /**
     * @param  string|Closure(): string  $title
     * @param  string|Closure(): ?string|null  $body
     */
    public function announce(AlertType $type, string|Closure $title, string|Closure|null $body, string $url, ?string $by): void
    {
        $keys = [];

        foreach ($this->drivers->enabled(DriverFamily::Chat) as $definition) {
            if ($this->drivers->config(DriverFamily::Chat, $definition->key)->bool(self::field($type))) {
                $keys[] = $definition->key;
            }
        }

        if ($keys === []) {
            return;
        }

        $message = $this->withLocale($this->editions->default(), static fn (): ChatMessage => new ChatMessage(
            $type->channelLabel(),
            $title instanceof Closure ? $title() : $title,
            $body instanceof Closure ? $body() : $body,
            $url,
            $by,
        ));

        foreach ($keys as $key) {
            dispatch(new PostToChat($key, $message));
        }
    }
}
