<?php

declare(strict_types=1);

namespace App\Modules\Membership\Engine;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Membership\Contracts\Memberships;
use App\Modules\Membership\Contracts\Prompts;
use App\Modules\Membership\Data\MembershipView;
use App\Modules\Membership\Data\PromptView;
use App\Modules\Membership\Models\Prompt;
use App\Modules\Membership\Settings\DonationSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Picks the prompt: active, in the edition, in its dates, for this kind of
 * reader and section, not shown to this browser in the last `every_days`
 * days; the highest priority wins. The cap lives in a cookie of prompt ids
 * and times (no reader identity).
 */
final readonly class DatabasePrompts implements Prompts
{
    public const string COOKIE = 'nf_prompts';

    public function __construct(private ReaderAccounts $readers, private Memberships $memberships, private DonationSettings $donations) {}

    public function pick(Request $request, string $locale, ?int $categoryId): ?PromptView
    {
        $reader = $request->hasSession() ? $this->readers->current() : null;
        $member = $reader instanceof ReaderView && $this->memberships->activeFor($reader->id) instanceof MembershipView;
        $audiences = ['everyone', $reader instanceof ReaderView ? 'readers' : 'anonymous', ...($member ? [] : ['non_members'])];
        $seen = $this->seen($request);
        $now = now();

        $prompts = Prompt::query()->where('is_active', true)->where('locale', $locale)->whereIn('audience', $audiences)
            ->where(static fn (Builder $q): Builder => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(static fn (Builder $q): Builder => $q->whereNull('ends_at')->orWhere('ends_at', '>', $now))
            ->unless($this->donations->enabled, static fn (Builder $q): Builder => $q->where('kind', '!=', 'donate'))
            ->when($reader instanceof ReaderView, static fn (Builder $q): Builder => $q->where('kind', '!=', 'register'))
            // Accounts off: no free account to make and no membership to join.
            ->unless($this->readers->enabled(), static fn (Builder $q): Builder => $q->whereNotIn('kind', ['register', 'membership']))
            ->orderByDesc('priority')->orderBy('id')->get();

        $prompt = $prompts->first(static fn (Prompt $p): bool => ($p->category_ids === null || $p->category_ids === [] || in_array($categoryId, $p->category_ids, true))
            && ($seen[$p->id] ?? 0) < $now->copy()->subDays(max(0, $p->every_days))->getTimestamp());

        if (! $prompt instanceof Prompt) {
            return null;
        }

        Prompt::query()->whereKey($prompt->id)->increment('impressions');
        $seen[$prompt->id] = $now->getTimestamp();
        Cookie::queue(self::COOKIE, (string) json_encode(array_slice($seen, -20, null, true)), 60 * 24 * 60);

        return new PromptView($prompt->id, $prompt->kind, $prompt->headline, $prompt->text, $prompt->button, route('prompts.click', $prompt->id), $prompt->kind === 'newsletter' ? $prompt->newsletter_list_id : null);
    }

    /** @return array<int, int> prompt id => when it was last shown here */
    private function seen(Request $request): array
    {
        $value = $request->cookies->get(self::COOKIE);
        $data = is_string($value) ? json_decode($value, true) : null;
        $seen = [];

        foreach (is_array($data) ? $data : [] as $id => $at) {
            if (is_numeric($id) && is_int($at)) {
                $seen[(int) $id] = $at;
            }
        }

        return $seen;
    }
}
