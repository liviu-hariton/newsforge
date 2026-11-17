<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Support;

use App\Modules\Newsletters\Data\OutgoingEmail;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Platform\Data\NewsroomIdentity;
use Closure;
use Illuminate\Contracts\View\Factory as ViewFactory;

/** Builds reader e-mails from their Blade views, HTML and plain text, in a language. */
final readonly class Emails
{
    public function __construct(private Newsroom $newsroom, private ViewFactory $views) {}

    /**
     * @param  view-string  $view  the HTML
     * @param  view-string  $textView  its plain-text twin
     * @param  string|Closure(NewsroomIdentity): string  $subject  a closure is read in the e-mail's language
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $headers
     */
    public function make(string $view, string $textView, string $to, string|Closure $subject, string $locale, array $data, array $headers = [], ?string $reference = null): OutgoingEmail
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);
        $identity = $this->newsroom->identity();
        $subject = is_string($subject) ? $subject : $subject($identity);
        $data = ['newsroom' => $identity, 'locale' => $locale, 'subject' => $subject, ...$data];

        try {
            return new OutgoingEmail(
                to: $to,
                subject: $subject,
                html: $this->views->make($view, $data)->render(),
                text: $this->views->make($textView, $data)->render(),
                fromName: $identity->name,
                headers: $headers,
                reference: $reference,
            );
        } finally {
            app()->setLocale($previous);
        }
    }
}
