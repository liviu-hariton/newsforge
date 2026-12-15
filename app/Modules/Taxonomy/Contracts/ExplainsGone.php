<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Contracts;

use App\Modules\Taxonomy\Data\SlugMatch;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A slug handler that may say why a retired address is gone (a story taken
 * down for a legal reason, with a notice). Null: the plain 410.
 */
interface ExplainsGone
{
    public function gone(Request $request, SlugMatch $match): ?Response;
}
