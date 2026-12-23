<?php

declare(strict_types=1);

namespace App\Modules\Listings\Notifications;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingDecision;
use App\Modules\Listings\Support\GuestLinks;
use App\Modules\Listings\Support\ListingPages;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;

/**
 * What happened to a listing, by e-mail to its author: it is up, it waits
 * for the payment, it ends soon, it was renewed; or the statement of reasons
 * when it was refused or removed (DSA Art. 17): the decision, the facts, the
 * ground, that a person decided, how to contest it. An author with an account
 * is sent there; one without gets the link to the listing's private page.
 * The first message to an address nobody has confirmed yet quotes nothing the
 * sender typed, so the form cannot be used to write to strangers.
 * Listings the newsroom wrote itself tell nobody.
 */
final class ListingNotice extends Notification
{
    use Queueable;

    private const array KINDS = ['confirm', 'link', 'published', 'approved_pay', 'expiring', 'ended', 'renewed', 'rejected', 'removed'];

    /** @param 'confirm'|'link'|'published'|'approved_pay'|'expiring'|'ended'|'renewed'|'rejected'|'removed' $kind */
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
        /** The author has no account: $account is the listing's private page. */
        public readonly bool $guest = false,
        /** The author has paid for this listing. */
        public readonly bool $paid = false,
    ) {}

    /** Sends it to the listing's author, unless the newsroom wrote it; whether it went. */
    public static function send(Listing $listing, string $kind, ?ListingDecision $decision = null): bool
    {
        $reader = $listing->reader_id === null ? null : resolve(ReaderAccounts::class)->find($listing->reader_id);

        $email = $reader instanceof ReaderView ? $reader->email : ($listing->isGuest() ? $listing->author_email : null);

        if ($email === null || ! in_array($kind, self::KINDS, true)) {
            return false;
        }

        $pages = resolve(ListingPages::class);
        Notifications::route('mail', $email)->notify(new self(
            $kind,
            $listing->title,
            $pages->show($listing),
            $reader instanceof ReaderView ? $pages->url('account', $listing->locale) : resolve(GuestLinks::class)->url($listing),
            $reader->locale ?? $listing->locale,
            $decision?->ground,
            $decision?->category,
            $decision?->explanation,
            $decision?->id,
            guest: ! $reader instanceof ReaderView,
            paid: $listing->orders()->whereNotNull('paid_at')->exists(),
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

        if ($this->kind === 'rejected' && ! $this->paid) {
            $mail->line($t('not_charged'));
        }

        if (in_array($this->kind, ['rejected', 'removed'], true)) {
            $mail->line($t('ground_'.($this->ground === 'illegal' ? 'illegal' : 'terms'), ['category' => (string) __('listings.categories.'.$this->category, [], $this->language)]));

            if ($this->explanation !== null && $this->explanation !== '') {
                $mail->line($t('facts').' '.$this->explanation);
            }

            return $mail->line($t('human'))->line($t('redress', ['reference' => (string) $this->reference]))->action($t($this->guest ? 'open_manage' : 'open_account'), $this->account);
        }

        return match ($this->kind) {
            'confirm' => $mail->action($t('open_confirm'), $this->account)->line($t('confirm.ignore')),
            'published', 'renewed' => $this->guest
                ? $mail->action($t('open_listing'), $this->url)->line($t('manage_from', ['url' => $this->account]))
                : $mail->action($t('open_listing'), $this->url),
            default => $mail->action($t($this->guest ? 'open_manage' : 'open_account'), $this->account),
        };
    }

    /** @param array<string, string> $replace */
    private function line(string $key, array $replace = []): string
    {
        return (string) __('listings.notice.'.$key, ['title' => $this->title, ...$replace], $this->language);
    }
}
