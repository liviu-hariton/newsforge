<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Audience\Models\Reader;
use App\Modules\Audience\Models\ReaderGroup;
use App\Modules\Content\Models\Article;
use App\Modules\Membership\Access\Meter;
use App\Modules\Membership\Data\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\Plan;
use App\Modules\Membership\Settings\PaywallSettings;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Models\Category;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/*
| The paywall, decided on the server: members-only stories, the meter, the
| registration wall, free sections, groups and verified crawlers; the
| markup says what is gated, never cloaked.
*/
function story(string $headline, bool $premium = false, ?int $categoryId = null): Article
{
    return publishedArticle(['headline' => $headline, 'is_premium' => $premium, 'category_id' => $categoryId, 'body' => paragraphs('Primul paragraf.', 'Al doilea paragraf.', 'Al treilea paragraf.', 'Paragraful ascuns de paywall.')]);
}

function paywall(array $values): void
{
    $settings = resolve(PaywallSettings::class);

    foreach ($values as $key => $value) {
        $settings->{$key} = $value;
    }

    $settings->save();
}

function member(Reader $reader): void
{
    $plan = Plan::query()->create(['name' => ['ro' => 'Lunar'], 'interval' => 'month', 'interval_count' => 1, 'prices' => ['RON' => 2900], 'is_active' => true]);
    Membership::query()->create(['plan_id' => $plan->id, 'reader_id' => $reader->id, 'status' => MembershipStatus::Active, 'currency' => 'RON', 'amount' => 2900, 'interval' => 'month', 'interval_count' => 1, 'started_at' => now(), 'current_period_end' => now()->addMonth()]);
}

it('shows members-only stories in full to members only, and their first paragraphs to everyone else', function (): void {
    $story = story('Ancheta digurilor', premium: true);
    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana']);

    $this->get('/'.$story->slug)->assertOk()->assertSee('Al treilea paragraf.')->assertDontSee('Paragraful ascuns de paywall.')
        ->assertSee('Povestea aceasta e posibilă datorită membrilor')->assertSee('"isAccessibleForFree":false', false);

    $this->actingAs($reader, 'reader')->get('/'.$story->slug)->assertDontSee('Paragraful ascuns de paywall.');
    member($reader);
    $this->actingAs($reader->refresh(), 'reader')->get('/'.$story->slug)->assertSee('Paragraful ascuns de paywall.')->assertDontSee('datorită membrilor');
});

it('meters free stories per month, keeps a story open once read, and ignores a forged cookie', function (): void {
    paywall(['meter_limit' => 2]);
    [$first, $second, $third] = [story('Unu'), story('Doi'), story('Trei')];

    $one = $this->get('/'.$first->slug)->assertSee('Paragraful ascuns de paywall.');
    $cookie = $one->getCookie(Meter::COOKIE, false)?->getValue();
    $two = $this->withUnencryptedCookie(Meter::COOKIE, (string) $cookie)->get('/'.$second->slug)->assertSee('Paragraful ascuns de paywall.')->assertSee('Ai citit');
    $cookie = $two->getCookie(Meter::COOKIE, false)?->getValue();

    $this->withUnencryptedCookie(Meter::COOKIE, (string) $cookie)->get('/'.$third->slug)->assertDontSee('Paragraful ascuns de paywall.')->assertSee('Ai citit articolele gratuite din luna aceasta');
    $this->withUnencryptedCookie(Meter::COOKIE, (string) $cookie)->get('/'.$first->slug)->assertSee('Paragraful ascuns de paywall.');

    // A cookie changed by hand counts as no cookie: the meter starts over, it never opens more.
    [$payload] = explode('.', (string) $cookie);
    $forged = base64_encode((string) json_encode(['m' => now()->format('Y-m'), 'a' => []])).'.'.str_repeat('0', 64);
    $this->withUnencryptedCookie(Meter::COOKIE, $forged)->get('/'.$third->slug)->assertSee('Paragraful ascuns de paywall.');
    expect($payload)->not->toBe('');
});

it('counts a signed-in reader on the server, and lets members and readers in an access group read past the meter', function (): void {
    paywall(['meter_limit' => 1]);
    [$first, $second] = [story('Unu'), story('Doi')];
    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana', 'email_verified_at' => now()]);

    $this->actingAs($reader, 'reader')->get('/'.$first->slug)->assertSee('Paragraful ascuns de paywall.');
    expect(DB::table('reading_meter')->where('reader_id', $reader->id)->count())->toBe(1);
    $this->actingAs($reader, 'reader')->get('/'.$second->slug)->assertDontSee('Paragraful ascuns de paywall.');

    $school = ReaderGroup::query()->create(['name' => 'Liceul', 'email_domain' => 'example.ro']);
    paywall(['access_group_ids' => [$school->id]]);
    $this->actingAs($reader, 'reader')->get('/'.$second->slug)->assertSee('Paragraful ascuns de paywall.');
});

it('asks for a free account after the registration wall, and never meters free sections', function (): void {
    paywall(['registration_after' => 1]);
    $section = resolve(SaveCategory::class)->handle(new Category, ['parent_id' => null, 'name' => ['ro' => 'Serviciu public']]);
    paywall(['free_category_ids' => [$section->id]]);
    [$first, $second, $free] = [story('Unu'), story('Doi'), story('Cod galben', categoryId: $section->id)];

    $cookie = $this->get('/'.$first->slug)->getCookie(Meter::COOKIE, false)?->getValue();
    $this->withUnencryptedCookie(Meter::COOKIE, (string) $cookie)->get('/'.$second->slug)->assertDontSee('Paragraful ascuns de paywall.')
        ->assertSee('Continuă gratuit, cu un cont')->assertSee('name="next" value="/'.$second->slug.'"', false);
    $this->withUnencryptedCookie(Meter::COOKIE, (string) $cookie)->get('/'.$free->slug)->assertSee('Paragraful ascuns de paywall.')->assertDontSee('"isAccessibleForFree":false', false);

    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana']);
    $this->actingAs($reader, 'reader')->get('/'.$second->slug)->assertSee('Paragraful ascuns de paywall.');
});

it('gives verified search crawlers the whole story, with the markup saying it is not free', function (): void {
    $story = story('Ancheta digurilor', premium: true);
    $googlebot = ['HTTP_USER_AGENT' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'];

    // Only the user agent: not enough.
    Cache::put('crawler:127.0.0.1', false, 60);
    $this->get('/'.$story->slug, $googlebot)->assertDontSee('Paragraful ascuns de paywall.');

    // Verified by reverse and forward DNS (cached by the check).
    Cache::put('crawler:127.0.0.1', true, 60);
    $this->get('/'.$story->slug, $googlebot)->assertSee('Paragraful ascuns de paywall.')->assertSee('"isAccessibleForFree":false', false);
});

it('sets the paywall rules in the admin', function (): void {
    $manager = adminUser(SystemRole::AudienceManager);
    $this->actingAs($manager)->get(route('admin.membership.paywall'))->assertOk();
    $this->actingAs($manager)->put(route('admin.membership.paywall.update'), ['meter_limit' => 5, 'registration_after' => 2, 'teaser_blocks' => 2, 'gift_links_per_month' => 4])->assertSessionHasNoErrors();

    expect(resolve(PaywallSettings::class)->meter_limit)->toBe(5);
    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.membership.paywall'))->assertForbidden();
});

it('counts the Markdown version towards the meter like the page', function (): void {
    paywall(['meter_limit' => 1]);
    [$first, $second] = [story('Unu'), story('Doi')];

    $cookie = $this->get('/'.$first->slug.'.md')->assertOk()->getCookie(Meter::COOKIE, false)?->getValue();
    expect($cookie)->not->toBeNull();
    $this->withUnencryptedCookie(Meter::COOKIE, (string) $cookie)->get('/'.$second->slug.'.md')->assertDontSee('Paragraful ascuns de paywall.');
});
