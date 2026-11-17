<?php

declare(strict_types=1);

namespace App\Modules\Membership\Contracts;

use App\Modules\Membership\Data\AccessDecision;
use App\Modules\Membership\Data\ArticleAccess;
use Illuminate\Http\Request;

/**
 * Every read of article text goes through here (CLAUDE.md › Access and
 * paywall): the page, the API, the Markdown version, feeds, search snippets
 * and newsletters. Premium text never reaches a reader without access.
 */
interface AccessPolicy
{
    public function decide(?Request $request, ArticleAccess $article): AccessDecision;
}
