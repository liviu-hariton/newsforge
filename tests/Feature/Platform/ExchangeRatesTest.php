<?php

declare(strict_types=1);

use App\Modules\Platform\Contracts\ExchangeRates;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Currency\FetchBnrRates;
use App\Modules\Platform\Models\ExchangeRate;
use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function fakeBnr(int $status = 200, ?string $body = null, array $headers = []): void
{
    Http::preventStrayRequests();
    Http::fake(['curs.bnr.ro/*' => Http::response($body ?? (string) file_get_contents(base_path('tests/Fixtures/bnr/nbrfxrates10days.xml')), $status, ['Content-Type' => 'text/xml', ...$headers])]);
}

function storeRate(string $currency, string $date, string $rate): void
{
    ExchangeRate::query()->create(['currency' => $currency, 'rate' => $rate, 'rate_date' => $date, 'source' => 'bnr']);
}

beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-11-16 13:30', 'Europe/Bucharest')));

it('stores the last ten banking days from BNR', function (): void {
    fakeBnr();

    $this->artisan('currency:fetch-rates')
        ->expectsOutputToContain('for 10 banking days; the newest are from 13.11.2026')
        ->assertSuccessful();

    Http::assertSent(static fn (Request $request): bool => $request->url() === FetchBnrRates::RECENT);
    expect(ExchangeRate::query()->where('currency', 'EUR')->count())->toBe(10)
        ->and(ExchangeRate::query()->where('currency', 'EUR')->where('rate_date', '2026-11-13')->value('rate'))->toBe('5.3498000000');
});

it('changes nothing when it runs twice', function (): void {
    fakeBnr();

    $this->artisan('currency:fetch-rates')->assertSuccessful();
    $count = ExchangeRate::query()->count();
    $this->artisan('currency:fetch-rates')->assertSuccessful();

    expect(ExchangeRate::query()->count())->toBe($count);
});

it('corrects a rate BNR republished', function (): void {
    storeRate('EUR', '2026-11-13', '5.1000');
    fakeBnr();

    $this->artisan('currency:fetch-rates')->assertSuccessful();

    expect(ExchangeRate::query()->where('currency', 'EUR')->where('rate_date', '2026-11-13')->value('rate'))->toBe('5.3498000000');
});

it('loads a year from the archive', function (): void {
    fakeBnr();

    $this->artisan('currency:fetch-rates --year=2025')->assertSuccessful();

    Http::assertSent(static fn (Request $request): bool => $request->url() === 'https://curs.bnr.ro/files/xml/years/nbrfxrates2025.xml');
});

it('refuses a year BNR cannot have', function (string $year): void {
    fakeBnr();

    $this->artisan('currency:fetch-rates --year='.$year)->expectsOutputToContain('--year must be')->assertFailed();

    Http::assertNothingSent();
})->with(['1999', '2027', '25', 'last']);

it('fails, keeping the last rates, when BNR does not answer properly', function (int $status, ?string $body, array $headers): void {
    storeRate('EUR', '2026-11-12', '5.3459');
    fakeBnr($status, $body, $headers);

    $this->artisan('currency:fetch-rates')->expectsOutputToContain('the last ones stay in use')->assertFailed();

    expect(ExchangeRate::query()->count())->toBe(1);
})->with([
    'server error' => [503, 'Service Unavailable', []],
    'a redirect to the home page' => [302, '', ['Location' => 'https://www.bnr.ro/']],
    'an HTML page' => [200, '<!doctype html><html><body>BNR</body></html>', []],
]);

it('fails when BNR cannot be reached', function (): void {
    Http::fake(['curs.bnr.ro/*' => Http::failedConnection()]);

    $this->artisan('currency:fetch-rates')->expectsOutputToContain('the last ones stay in use')->assertFailed();
});

it('fails when the feed has stopped moving', function (): void {
    fakeBnr();
    $this->travelTo(CarbonImmutable::parse('2026-11-23 13:30', 'Europe/Bucharest'));

    $this->artisan('currency:fetch-rates')
        ->expectsOutputToContain('newest rate is 10 days old')
        ->assertFailed();

    // The rates it did read are still stored.
    expect(ExchangeRate::query()->where('currency', 'EUR')->count())->toBe(10);
});

it('is on the schedule at 13:30 on banking days', function (): void {
    $task = resolve(ScheduledTaskRegistry::class)->get('currency:fetch-rates');

    expect($task?->cron)->toBe('30 13 * * 1-5')
        ->and(__((string) $task?->label))->toBe('Cursul BNR');
});

describe('lookups', function (): void {
    beforeEach(function (): void {
        storeRate('EUR', '2026-11-12', '5.3459');
        storeRate('EUR', '2026-11-13', '5.3498');
        storeRate('HUF', '2026-11-13', '0.014619');
        storeRate('USD', '2026-11-13', '4.6123');
    });

    it('gives the newest rate for display', function (): void {
        $rate = resolve(ExchangeRates::class)->latest('eur');

        expect((string) $rate?->rate)->toBe('5.3498')
            ->and($rate?->date->format('Y-m-d'))->toBe('2026-11-13');
    });

    it('gives the rate in force on a day, for documents', function (string $day, ?string $expected): void {
        expect((string) resolve(ExchangeRates::class)->on('EUR', CarbonImmutable::parse($day))?->rate)->toBe((string) $expected);
    })->with([
        'a banking day' => ['2026-11-12', '5.3459'],
        'the weekend after' => ['2026-11-15', '5.3498'],
        'before the first known rate' => ['2026-11-11', null],
    ]);

    it('reads the day on the shop’s clock', function (): void {
        // 23:30 UTC on 12 November is already 13 November in Bucharest.
        $rate = resolve(ExchangeRates::class)->on('EUR', CarbonImmutable::parse('2026-11-12 23:30', 'UTC'));

        expect((string) $rate?->rate)->toBe('5.3498');
    });

    it('treats RON as the base', function (): void {
        $rate = resolve(ExchangeRates::class)->on('RON', CarbonImmutable::parse('2026-01-01'));

        expect((string) $rate?->rate)->toBe('1')->and($rate?->source)->toBe('base');
    });

    it('converts through RON, rounding once', function (string $amount, string $from, string $to, ?string $expected): void {
        $converted = resolve(ExchangeRates::class)->convert(Money::of($amount, $from), $to);

        expect($converted?->getCurrency()->getCurrencyCode())->toBe($expected === null ? null : $to)
            ->and($converted === null ? null : (string) $converted->getAmount())->toBe($expected);
    })->with([
        'EUR to RON' => ['100.00', 'EUR', 'RON', '534.98'],
        'RON to EUR' => ['1249.90', 'RON', 'EUR', '233.63'],
        'EUR to HUF' => ['10.00', 'EUR', 'HUF', '3659.48'],
        'EUR to USD' => ['1.00', 'EUR', 'USD', '1.16'],
        'same currency' => ['12.34', 'RON', 'RON', '12.34'],
        'no rate known' => ['10.00', 'EUR', 'GBP', null],
    ]);

    it('converts at the rates of a given day', function (): void {
        $converted = resolve(ExchangeRates::class)->convert(Money::of('100', 'EUR'), 'RON', CarbonImmutable::parse('2026-11-12'));

        expect((string) $converted?->getAmount())->toBe('534.59');
    });
});
