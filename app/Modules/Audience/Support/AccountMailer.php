<?php

declare(strict_types=1);

namespace App\Modules\Audience\Support;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Audience\Notifications\AccountLink;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\Newsroom;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

/** Sends a reader's account e-mails, with links into their edition. */
final readonly class AccountMailer
{
    public function __construct(private ReaderAccounts $accounts, private ReaderPages $pages, private Newsroom $newsroom, private Editions $editions) {}

    /** The link to confirm the address: signed, three days. */
    public function verification(ReaderView $reader): void
    {
        $language = isset(EditionReaderPages::WORDS[$reader->locale]) ? $reader->locale : 'en';
        $parameters = ['id' => $reader->id, 'hash' => $this->accounts->verificationHash($reader->id)];
        $url = $this->editions->prefix($reader->locale) === ''
            ? URL::temporarySignedRoute('readers.verify.'.$language, now()->addDays(3), $parameters)
            : URL::temporarySignedRoute('readers.verify.'.$language.'.edition', now()->addDays(3), ['edition' => $reader->locale, ...$parameters]);

        $this->send('verify', $reader->email, $url, $reader->locale);
    }

    /** The one-time sign-in link. */
    public function signInLink(string $email, string $code, string $locale): void
    {
        $this->send('link', $email, $this->pages->url('link', $locale, $code), $locale);
    }

    /** The link to choose a new password (the token lasts an hour). */
    public function reset(string $email, string $token, string $locale): void
    {
        $this->send('reset', $email, $this->pages->url('reset', $locale, $token).'?email='.rawurlencode($email), $locale);
    }

    /** @param 'verify'|'link'|'reset' $kind */
    private function send(string $kind, string $email, string $url, string $locale): void
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);
        Notification::route('mail', $email)->notifyNow(new AccountLink($kind, $url, $this->newsroom->identity()->name));
        app()->setLocale($previous);
    }
}
