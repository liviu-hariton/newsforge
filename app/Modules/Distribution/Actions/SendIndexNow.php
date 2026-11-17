<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Actions;

use App\Modules\Distribution\Settings\DistributionSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Sends the addresses changed since the last run to IndexNow (every 5
 * minutes). Only in production: a staging or local copy never announces its
 * URLs. Pages that now redirect or are gone are sent too, so engines drop or
 * move them.
 */
final readonly class SendIndexNow
{
    private const int BATCH = 10_000;

    public function __construct(private DistributionSettings $settings) {}

    /** @return int the URLs sent */
    public function handle(): int
    {
        if (! $this->settings->indexnow || $this->settings->indexnow_key === null || ! app()->isProduction()) {
            DB::table('indexnow_pending')->delete();

            return 0;
        }

        $rows = DB::table('indexnow_pending')->orderBy('id')->limit(self::BATCH)->get(['id', 'url']);

        if ($rows->isEmpty()) {
            return 0;
        }

        $urls = array_values(array_filter($rows->pluck('url')->all(), is_string(...)));
        $endpoint = config('newsforge.seo.indexnow_endpoint');
        $response = Http::timeout(10)->acceptJson()->post(is_string($endpoint) ? $endpoint : 'https://api.indexnow.org/indexnow', [
            'host' => parse_url(url('/'), PHP_URL_HOST),
            'key' => $this->settings->indexnow_key,
            'keyLocation' => url($this->settings->indexnow_key.'.txt'),
            'urlList' => $urls,
        ]);

        // 200 and 202 are accepted; anything else keeps the rows for the next run.
        if (! in_array($response->status(), [200, 202], true)) {
            throw new RuntimeException('IndexNow answered '.$response->status().'; the pages are sent again on the next run.');
        }

        DB::table('indexnow_pending')->whereIn('id', $rows->pluck('id')->all())->delete();

        return count($urls);
    }
}
