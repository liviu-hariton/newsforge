<?php

declare(strict_types=1);

namespace App\Modules\Membership\Access;

use App\Modules\Membership\Contracts\AccessPolicy;
use App\Modules\Membership\Data\AccessDecision;
use App\Modules\Membership\Data\ArticleAccess;
use Illuminate\Http\Request;

/**
 * Until memberships exist: free stories are read in full, premium ones show
 * their first blocks. Plans, the meter and the registration wall replace this.
 */
final readonly class DefaultAccessPolicy implements AccessPolicy
{
    public const int TEASER_BLOCKS = 3;

    public function decide(?Request $request, ArticleAccess $article): AccessDecision
    {
        return $article->isPremium ? new AccessDecision(false, self::TEASER_BLOCKS, AccessDecision::PREMIUM) : AccessDecision::full();
    }
}
