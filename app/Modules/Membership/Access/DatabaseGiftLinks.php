<?php

declare(strict_types=1);

namespace App\Modules\Membership\Access;

use App\Modules\Membership\Contracts\GiftLinks;
use App\Modules\Membership\Contracts\Memberships;
use App\Modules\Membership\Data\GiftAllowance;
use App\Modules\Membership\Data\MembershipView;
use App\Modules\Membership\Models\GiftLink;
use App\Modules\Membership\Settings\PaywallSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final readonly class DatabaseGiftLinks implements GiftLinks
{
    /** A link works for this many days. */
    public const int DAYS = 30;

    /** And opens the story this many times, so a link posted publicly does not open it for everyone. */
    public const int MAX_OPENS = 100;

    public function __construct(private PaywallSettings $settings, private Memberships $memberships) {}

    public function allowance(int $readerId): ?GiftAllowance
    {
        if ($this->settings->gift_links_per_month <= 0 || ! $this->memberships->activeFor($readerId) instanceof MembershipView) {
            return null;
        }

        $month = CarbonImmutable::now(config()->string('app.timezone'))->startOfMonth();

        return new GiftAllowance($this->settings->gift_links_per_month, GiftLink::query()->where('reader_id', $readerId)->where('created_at', '>=', $month)->count());
    }

    public function give(int $readerId, int $articleId): ?string
    {
        // One gift at a time per reader, so two requests at once cannot both pass the monthly count.
        $token = Cache::lock('gift-links:'.$readerId, 10)->block(5, fn (): ?string => $this->giveNow($readerId, $articleId));

        return is_string($token) ? $token : null;
    }

    public function sent(int $readerId, int $articleId): ?string
    {
        $link = GiftLink::query()->where('reader_id', $readerId)->where('article_id', $articleId)
            ->where('expires_at', '>', now())->where('opens', '<', self::MAX_OPENS)->latest('id')->first();

        return $link instanceof GiftLink ? $link->token : null;
    }

    public function open(string $token, int $articleId): bool
    {
        if (strlen($token) !== 32 || ! ctype_alnum($token)) {
            return false;
        }

        return GiftLink::query()->where('token_hash', hash('sha256', $token))->where('article_id', $articleId)
            ->where('expires_at', '>', now())->where('opens', '<', self::MAX_OPENS)->increment('opens') === 1;
    }

    private function giveNow(int $readerId, int $articleId): ?string
    {
        $sent = $this->sent($readerId, $articleId);

        if ($sent !== null) {
            return $sent;
        }

        $allowance = $this->allowance($readerId);

        if (! $allowance instanceof GiftAllowance || $allowance->remaining() === 0) {
            return null;
        }

        $token = Str::random(32);
        GiftLink::query()->create([
            'reader_id' => $readerId,
            'article_id' => $articleId,
            'token_hash' => hash('sha256', $token),
            'token' => $token,
            'expires_at' => now()->addDays(self::DAYS),
        ]);

        return $token;
    }
}
