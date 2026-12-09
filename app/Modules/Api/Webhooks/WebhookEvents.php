<?php

declare(strict_types=1);

namespace App\Modules\Api\Webhooks;

/**
 * What an endpoint can be told about. A delivery carries ids and public
 * facts (address, headline, dates), never a story's text: the receiver reads
 * that through the API, with its own key and scopes.
 */
final class WebhookEvents
{
    public const string PING = 'ping';

    /** Events an endpoint can subscribe to. */
    public const array SUBSCRIBABLE = ['article.published', 'article.updated', 'article.corrected', 'article.unpublished'];

    /** Every event the reference describes, the test ping included. */
    public const array ALL = [...self::SUBSCRIBABLE, self::PING];

    /** What the event means, in the current language (event names hold dots, so they are not lang keys). */
    public static function label(string $event): string
    {
        $labels = trans('api.webhooks.events');

        return is_array($labels) && is_string($labels[$event] ?? null) ? $labels[$event] : $event;
    }

    /**
     * The OpenAPI properties of an event's data.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function schema(string $event): array
    {
        if ($event === self::PING) {
            return ['endpoint_id' => ['type' => 'integer']];
        }

        $nullableString = ['type' => ['string', 'null']];

        return [
            'id' => ['type' => 'integer', 'description' => (string) __('api.docs.webhook_fields.id')],
            'locale' => ['type' => 'string', 'description' => (string) __('api.docs.webhook_fields.locale')],
            'url' => [...$nullableString, 'description' => (string) __('api.docs.webhook_fields.url')],
            'headline' => [...$nullableString, 'description' => (string) __('api.docs.webhook_fields.headline')],
            'published_at' => ['type' => ['string', 'null'], 'format' => 'date-time'],
            'modified_at' => ['type' => ['string', 'null'], 'format' => 'date-time'],
        ];
    }
}
