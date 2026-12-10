<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\Data\NewsroomIdentity;

/** Who publishes the site, for the public pages, e-mails and structured data. */
interface Newsroom
{
    /** The tagline is the edition's ($locale, else the one being served), falling back to the main edition's. */
    public function identity(?string $locale = null): NewsroomIdentity;
}
