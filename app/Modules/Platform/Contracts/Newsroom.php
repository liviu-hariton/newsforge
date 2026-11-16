<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\Data\NewsroomIdentity;

/** Who publishes the site, for the public pages, e-mails and structured data. */
interface Newsroom
{
    public function identity(): NewsroomIdentity;
}
