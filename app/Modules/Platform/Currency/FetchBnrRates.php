<?php

declare(strict_types=1);

namespace App\Modules\Platform\Currency;

use App\Modules\Platform\Currency\Bnr\Feed;
use App\Modules\Platform\Currency\Bnr\InvalidFeed;
use App\Modules\Platform\Models\ExchangeRate;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\RequestException;

/**
 * Stores BNR's reference rates. The daily run reads the last ten banking
 * days, so a day the scheduler missed fills itself in on the next run; a
 * year (`--year`) loads that year's archive, for documents dated before the
 * shop was installed. Rows are upserted, so running it twice changes nothing.
 *
 * Only curs.bnr.ro serves the files: www.bnr.ro answers every path with a
 * redirect to its home page, so redirects are refused rather than followed
 * into an HTML page.
 */
final readonly class FetchBnrRates
{
    public const string RECENT = 'https://curs.bnr.ro/nbrfxrates10days.xml';

    public const string YEAR = 'https://curs.bnr.ro/files/xml/years/nbrfxrates%d.xml';

    public function __construct(private Http $http, private Feed $feed) {}

    /**
     * @return array{days: int, rates: int, latest: CarbonImmutable}
     *
     * @throws ConnectionException BNR did not answer
     * @throws RequestException BNR answered with an error or a redirect
     * @throws InvalidFeed the answer is not a rates document
     */
    public function handle(?int $year = null): array
    {
        $url = $year === null ? self::RECENT : sprintf(self::YEAR, $year);
        $response = $this->http->timeout(30)->withoutRedirecting()->accept('application/xml')->get($url);

        if ($response->redirect()) {
            throw new RequestException($response);
        }

        $days = $this->feed->parse($response->throw()->body());
        $rows = [];

        foreach ($days as $date => $rates) {
            foreach ($rates as $currency => $rate) {
                $rows[] = ['currency' => $currency, 'rate' => (string) $rate, 'rate_date' => $date, 'source' => ExchangeRate::SOURCE_BNR];
            }
        }

        foreach (array_chunk($rows, 1000) as $chunk) {
            ExchangeRate::query()->upsert($chunk, ['currency', 'source', 'rate_date'], ['rate', 'updated_at']);
        }

        return [
            'days' => count($days),
            'rates' => count($rows),
            'latest' => CarbonImmutable::parse((string) array_key_last($days))->startOfDay(),
        ];
    }
}
