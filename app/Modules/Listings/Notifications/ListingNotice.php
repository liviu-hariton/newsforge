<?php

declare(strict_types=1);

namespace App\Modules\Listings\Notifications;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingDecision;
use App\Modules\Listings\Support\ListingPages;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;

/**
 * What happened to a reader's listing, by e-mail to their account: it is
 * up, it waits for the payment, it ends soon, it was renewed; or the
 * statement of reasons when it was refused or removed (DSA Art. 17): the
 * decision, the facts, the ground, that a person decided, how to contest it.
 * Listings the newsroom wrote itself tell nobody.
 */
final class ListingNotice extends Notification
{
    use Queueable;

    /** @param 'published'|'approved_pay'|'expiring'|'renewed'|'rejected'|'removed' $kind */
    public function __construct(
        public readonly string $kind,
        public readonly string $title,
        public readonly string $url,
        public readonly string $account,
        public readonly string $language,
        public readonly ?string $ground = null,
        public readonly ?string $category = null,
        public readonly ?string $explanation = null,
        public readonly ?int $reference = null,
    ) {}

    /** Sends it to the listing's author, when a reader wrote it; whether it went. */
    public static function send(Listing $listing, string $kind, ?ListingDecision $decision = null): bool
    {
        $reader = $listing->reader_id === null ? null : resolve(ReaderAccounts::class)->find($listing->reader_id);

        if (! $reader instanceof ReaderView || ! in_array($kind, ['published', 'approved_pay', 'expiring', 'renewed', 'rejected', 'removed'], true)) {
            return false;
        }

        $pages = resolve(ListingPages::class);
        Notifications::route('mail', $reader->email)->notify(new self(
            $kind,
            $listing->title,
            $pages->show($listing),
            $pages->url('account', $listing->locale),
            $reader->locale,
            $decision?->ground,
            $decision?->category,
            $decision?->explanation,
            $decision?->id,
        ));

        return true;
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $t = $this->line(...);
        $mail = new MailMessage()->subject($t($this->kind.'.subject'))->line($t($this->kind.'.text'));

        if (in_array($this->kind, ['rejected', 'removed'], true)) {
            $mail->line($t('ground_'.($this->ground === 'illegal' ? 'illegal' : 'terms'), ['category' => (string) __('listings.categories.'.$this->category, [], $this->language)]));

            if ($this->explanation !== null && $this->explanation !== '') {
                $mail->line($t('facts').' '.$this->explanation);
            }

            return $mail->line($t('human'))->line($t('redress', ['reference' => (string) $this->reference]))->action($t('open_account'), $this->account);
        }

        return match ($this->kind) {
            'published', 'renewed' => $mail->action($t('open_listing'), $this->url),
            default => $mail->action($t('open_account'), $this->account),
        };
    }

    /** @param array<string, string> $replace */
    private function line(string $key, array $replace = []): string
    {
        return (string) __('listings.notice.'.$key, ['title' => $this->title, ...$replace], $this->language);
    }
}
