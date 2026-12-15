<?php

declare(strict_types=1);

use App\Modules\Audience\Models\Reader;
use App\Modules\Content\Models\Article;
use App\Modules\Membership\Access\DatabaseGiftLinks;
use App\Modules\Membership\Data\MembershipStatus;
use App\Modules\Membership\Models\GiftLink;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\Plan;
use App\Modules\Membership\Settings\PaywallSettings;

/** A member, signed in on the reader guard. */
function giftingMember(): Reader
{
    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana']);
    $plan = Plan::query()->create(['name' => ['ro' => 'Lunar'], 'interval' => 'month', 'interval_count' => 1, 'prices' => ['RON' => 2900], 'is_active' => true]);
    Membership::query()->create(['plan_id' => $plan->id, 'reader_id' => $reader->id, 'status' => MembershipStatus::Active, 'currency' => 'RON', 'amount' => 2900, 'interval' => 'month', 'interval_count' => 1, 'started_at' => now(), 'current_period_end' => now()->addMonth()]);

    return $reader;
}

function giftedStory(string $headline = 'Ancheta digurilor'): Article
{
    return publishedArticle(['headline' => $headline, 'is_premium' => true, 'body' => paragraphs('Primul paragraf.', 'Al doilea paragraf.', 'Al treilea paragraf.', 'Paragraful ascuns de paywall.')]);
}

it('lets a member send a link that opens one members-only story in full', function (): void {
    $story = giftedStory();
    $other = publishedArticle(['headline' => 'Alt articol', 'is_premium' => true, 'body' => paragraphs('Unu.', 'Doi.', 'Trei.', 'Ascuns și aici.')]);
    $member = giftingMember();

    $this->actingAs($member, 'reader')->get('/'.$story->slug)->assertSee('Dăruiește acest articol')->assertSee('Îți mai rămân 10 linkuri-cadou luna aceasta, din 10');
    $this->actingAs($member, 'reader')->post(route('membership.gift', $story->id))->assertRedirect();

    $link = GiftLink::query()->sole();
    expect($link->token_hash)->toBe(hash('sha256', $link->token))->and($link->token)->toHaveLength(32);
    $this->actingAs($member, 'reader')->get('/'.$story->slug)->assertSee('?gift='.$link->token)->assertSee('Îți mai rămân 9 linkuri-cadou');

    // The same story again: the same link, nothing more spent.
    $this->actingAs($member, 'reader')->post(route('membership.gift', $story->id));
    expect(GiftLink::query()->count())->toBe(1);

    auth('reader')->logout();
    $this->flushSession();
    $this->get('/'.$story->slug.'?gift='.$link->token)->assertOk()->assertSee('Paragraful ascuns de paywall.')->assertSee('Un membru ți-a dăruit acest articol');
    $this->get('/'.$story->slug.'?gift=wrong-token-of-the-right-length-x')->assertDontSee('Paragraful ascuns de paywall.');
    $this->get('/'.$other->slug.'?gift='.$link->token)->assertDontSee('Ascuns și aici.');
    expect($link->refresh()->opens)->toBe(1);
});

it('stops a link after a month or too many opens', function (): void {
    $story = giftedStory();
    $token = resolve(DatabaseGiftLinks::class)->give(giftingMember()->id, $story->id);

    GiftLink::query()->update(['opens' => DatabaseGiftLinks::MAX_OPENS]);
    $this->get('/'.$story->slug.'?gift='.$token)->assertDontSee('Paragraful ascuns de paywall.');

    GiftLink::query()->update(['opens' => 0, 'expires_at' => now()->subMinute()]);
    $this->get('/'.$story->slug.'?gift='.$token)->assertDontSee('Paragraful ascuns de paywall.');
});

it('keeps to the monthly allowance and offers nothing to readers who are not members', function (): void {
    $settings = resolve(PaywallSettings::class);
    $settings->gift_links_per_month = 1;
    $settings->save();
    $member = giftingMember();
    [$first, $second] = [giftedStory(), giftedStory('Ancheta podurilor')];

    $gifts = resolve(DatabaseGiftLinks::class);
    expect($gifts->give($member->id, $first->id))->toBeString()
        ->and($gifts->give($member->id, $second->id))->toBeNull();
    $this->actingAs($member, 'reader')->get('/'.$second->slug)->assertSee('Ai trimis toate linkurile-cadou ale lunii');

    $reader = Reader::query()->create(['email' => 'ion@example.ro', 'name' => 'Ion']);
    $this->flushSession();
    $this->actingAs($reader, 'reader')->get('/'.$first->slug)->assertDontSee('Dăruiește acest articol');
    $this->actingAs($reader, 'reader')->post(route('membership.gift', $first->id))->assertRedirect();
    expect(GiftLink::query()->where('reader_id', $reader->id)->exists())->toBeFalse();

    $settings->gift_links_per_month = 0;
    $settings->save();
    $this->actingAs($member, 'reader')->get('/'.$first->slug)->assertDontSee('Dăruiește acest articol');
});
