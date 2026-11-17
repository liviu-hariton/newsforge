<?php

declare(strict_types=1);

namespace App\Modules\Trust\Contracts;

use App\Modules\Trust\Data\OwnershipDisclosure;

/** The ownership and funding disclosure, for the page with the ownership role and the markup. */
interface Ownership
{
    public function disclosure(): OwnershipDisclosure;
}
