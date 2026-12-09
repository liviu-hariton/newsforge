<?php

declare(strict_types=1);

namespace App\Modules\Membership\Contracts;

use App\Modules\Membership\Data\AccessDecision;
use App\Modules\Membership\Data\ArticleAccess;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every read of article text goes through here (CLAUDE.md › Access and
 * paywall): the page, the API, the Markdown version, feeds, search snippets
 * and newsletters. Premium text never reaches a reader without access.
 */
interface AccessPolicy
{
    public function decide(?Request $request, ArticleAccess $article): AccessDecision;

    /** The story page counts a story the reader opened in full under the meter (once a month per story). */
    public function remember(Request $request, Response $response, ArticleAccess $article, AccessDecision $decision): void;

    /**
     * A read through an API key. Members-only stories give their teaser, unless the newsroom gave the key the full
     * text (a scope, for its own app or a syndication partner); the meter never applies: there is no reader to count.
     */
    public function forApi(ArticleAccess $article, bool $fullText): AccessDecision;

    /** Whether the story is behind the paywall for someone (its markup then says it is not free). */
    public function gated(ArticleAccess $article): bool;
}
