<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Contracts;

/** Where an edition's newsletters page lives ("/newslettere", "/en/newsletters"). */
interface NewsletterPages
{
    public function url(string $locale): string;

    /** Whether the edition has newsletters readers can subscribe to. */
    public function available(string $locale): bool;

    /** The reader's own newsletters page, in their account. */
    public function account(string $locale): string;
}
