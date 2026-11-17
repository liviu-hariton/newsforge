<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Support;

use App\Modules\Newsletters\Contracts\NewsletterPages;
use App\Modules\Newsletters\Models\NewsletterList;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Support\Facades\URL;

/**
 * The newsletters' addresses. Confirmation links are signed and last a week;
 * unsubscribe links carry an HMAC of the subscription, so they work forever
 * and need nothing stored.
 */
final readonly class Links implements NewsletterPages
{
    /** The path words per language; both answer in every edition. */
    public const array WORDS = ['ro' => ['page' => 'newslettere', 'confirm' => 'confirmare', 'unsubscribe' => 'dezabonare', 'account' => 'cont'], 'en' => ['page' => 'newsletters', 'confirm' => 'confirm', 'unsubscribe' => 'unsubscribe', 'account' => 'account']];

    public function __construct(private Editions $editions) {}

    public function url(string $locale): string
    {
        return url($this->editions->prefix($locale).'/'.self::words($locale)['page']);
    }

    public function available(string $locale): bool
    {
        return NewsletterList::query()->where('locale', $locale)->where('is_public', true)->whereNull('archived_at')->exists();
    }

    /** @param list<int> $subscriptionIds */
    public function confirm(array $subscriptionIds, string $locale): string
    {
        return URL::temporarySignedRoute('newsletters.confirm.'.self::language($locale), now()->addDays(7), ['s' => implode('.', $subscriptionIds)]);
    }

    public function unsubscribe(int $subscriptionId): string
    {
        return url('newsletters/unsubscribe/'.$subscriptionId.'/'.self::hash($subscriptionId));
    }

    public static function hash(int $subscriptionId): string
    {
        return hash_hmac('sha256', 'newsletter-unsubscribe|'.$subscriptionId, config()->string('app.key'));
    }

    /** The reader's own newsletters page in their account. */
    public function account(string $locale): string
    {
        $words = self::words($locale);

        return url($this->editions->prefix($locale).'/'.$words['account'].'/'.$words['page']);
    }

    /** @return array{page: string, confirm: string, unsubscribe: string, account: string} */
    public static function words(string $locale): array
    {
        return self::WORDS[self::language($locale)];
    }

    public static function language(string $locale): string
    {
        return isset(self::WORDS[$locale]) ? $locale : 'en';
    }
}
