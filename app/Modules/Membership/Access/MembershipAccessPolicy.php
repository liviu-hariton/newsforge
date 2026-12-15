<?php

declare(strict_types=1);

namespace App\Modules\Membership\Access;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderGroups;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Membership\Contracts\AccessPolicy;
use App\Modules\Membership\Contracts\GiftLinks;
use App\Modules\Membership\Contracts\Memberships;
use App\Modules\Membership\Data\AccessDecision;
use App\Modules\Membership\Data\ArticleAccess;
use App\Modules\Membership\Data\MembershipView;
use App\Modules\Membership\Settings\PaywallSettings;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Who reads what (PLAN › Reader revenue). Members, readers in a group with
 * full access and verified search crawlers read everything. Members-only
 * stories show their first paragraphs to everyone else. Other stories are
 * free, unless the newsroom set a registration wall (a free account after N
 * stories a month) or a meter (N free stories a month, then the membership
 * ask); free sections are never metered. Decided on the server: what is not
 * shown never reaches the browser. A member's gift link opens one story in
 * full for whoever has it.
 */
final readonly class MembershipAccessPolicy implements AccessPolicy
{
    public function __construct(
        private PaywallSettings $settings,
        private ReaderAccounts $readers,
        private ReaderGroups $groups,
        private Memberships $memberships,
        private Meter $meter,
        private Crawlers $crawlers,
        private GiftLinks $gifts,
        private GroupAccess $groupAccess,
    ) {}

    public function decide(?Request $request, ArticleAccess $article): AccessDecision
    {
        $reader = $request instanceof Request && $request->hasSession() ? $this->readers->current() : null;

        if ($this->readsEverything($reader) || $this->crawlers->verified($request) || ($this->gated($article) && $this->groupAccess->allows($request, $reader))) {
            return AccessDecision::full();
        }

        // A member's gift link opens this one story, outside the meter.
        $gift = $request instanceof Request ? $request->query('gift') : null;

        if (is_string($gift) && $this->gated($article) && $this->gifts->open($gift, $article->articleId)) {
            return new AccessDecision(true, 0, AccessDecision::GIFT);
        }

        $teaser = max(1, $this->settings->teaser_blocks);

        if ($article->isPremium) {
            return new AccessDecision(false, $teaser, AccessDecision::PREMIUM);
        }

        if (! $this->metered($article) || ! $request instanceof Request) {
            return AccessDecision::full();
        }

        $read = $this->meter->read($request, $reader?->id);
        $used = count($read) + (in_array($article->articleId, $read, true) ? 0 : 1);
        $registration = $this->settings->registration_after;
        $limit = $this->settings->meter_limit;

        // A story already opened this month stays open.
        $again = in_array($article->articleId, $read, true);

        if (! $again && $registration > 0 && ! $reader instanceof ReaderView && $used > $registration) {
            return new AccessDecision(false, $teaser, AccessDecision::REGISTRATION, $used - 1, $registration);
        }

        if (! $again && $limit > 0 && $used > $limit) {
            return new AccessDecision(false, $teaser, AccessDecision::METER, $used - 1, $limit);
        }

        return new AccessDecision(true, 0, null, $used, $limit > 0 ? $limit : null, counts: true);
    }

    public function remember(Request $request, Response $response, ArticleAccess $article, AccessDecision $decision): void
    {
        if ($decision->counts) {
            $reader = $request->hasSession() ? $this->readers->current() : null;
            $this->meter->remember($request, $response, $reader?->id, $article->articleId);
        }
    }

    public function forApi(ArticleAccess $article, bool $fullText): AccessDecision
    {
        return $fullText || ! $article->isPremium ? AccessDecision::full() : new AccessDecision(false, max(1, $this->settings->teaser_blocks), AccessDecision::PREMIUM);
    }

    public function gated(ArticleAccess $article): bool
    {
        return $article->isPremium || $this->metered($article);
    }

    /** With reader accounts off there is nothing to join or register for: no meter, no registration wall. */
    private function metered(ArticleAccess $article): bool
    {
        return $this->readers->enabled()
            && ($this->settings->meter_limit > 0 || $this->settings->registration_after > 0)
            && ! in_array($article->categoryId, $this->settings->free_category_ids, true);
    }

    private function readsEverything(?ReaderView $reader): bool
    {
        if (! $reader instanceof ReaderView) {
            return false;
        }

        if ($this->memberships->activeFor($reader->id) instanceof MembershipView) {
            return true;
        }

        return $this->settings->access_group_ids !== [] && array_intersect($this->groups->of($reader->id), $this->settings->access_group_ids) !== [];
    }
}
