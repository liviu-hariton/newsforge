<?php

declare(strict_types=1);

namespace App\Modules\Wire\Actions;

use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Platform\Data\WebResponse;
use App\Modules\Wire\Models\WireItem;
use App\Modules\Wire\Models\WireSource;
use App\Modules\Wire\Readers\Formats;
use App\Modules\Wire\Readers\UnreadableFeed;

/**
 * Fetches one source (public addresses only, through PublicWeb), reads it
 * with its format's reader and stores the items it has not seen. Returns how
 * many were new; on failure the source keeps the reason and the rest waits.
 */
final readonly class PollSource
{
    public const int MAX_BYTES = 5_000_000;

    public function __construct(private PublicWeb $web) {}

    public function handle(WireSource $source): int
    {
        $source->forceFill(['last_polled_at' => now()])->save();

        try {
            $body = '';

            if ($source->format !== 'demo') {
                $response = $this->web->get((string) $source->url, self::MAX_BYTES, array_filter(['Authorization' => $source->auth_header, 'Accept' => $source->format === 'ninjs' ? 'application/json' : 'application/xml, text/xml, */*']));

                if (! $response instanceof WebResponse || $response->status >= 400) {
                    throw new UnreadableFeed($response instanceof WebResponse ? 'http_'.$response->status : 'unreachable');
                }

                $body = $response->body;
            }

            $new = 0;

            foreach (Formats::reader($source->format)->read($body) as $item) {
                $stored = WireItem::query()->firstOrCreate(['source_id' => $source->id, 'guid' => $item->guid], [
                    'headline' => $item->headline,
                    'summary' => $item->summary,
                    'text' => $item->text,
                    'byline' => $item->byline,
                    'url' => $item->url,
                    'language' => $item->language,
                    'subjects' => $item->subjects === [] ? null : $item->subjects,
                    'published_at' => $item->publishedAt ?? now(),
                ]);
                $new += $stored->wasRecentlyCreated ? 1 : 0;
            }

            $source->forceFill(['last_success_at' => now(), 'last_error' => null])->save();

            return $new;
        } catch (UnreadableFeed $e) {
            $source->forceFill(['last_error' => mb_substr($e->getMessage(), 0, 300)])->save();

            return 0;
        }
    }
}
