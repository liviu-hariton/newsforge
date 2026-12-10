<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Ads\Data\AdSlot;
use App\Modules\Ads\Drivers\FakeAdServer;
use App\Modules\Ads\Drivers\GoogleAdManagerDriver;
use App\Modules\Ads\Models\AdCampaign;
use App\Modules\Audience\Models\Reader;
use App\Modules\Membership\Contracts\Memberships;
use App\Modules\Membership\Data\MembershipStatus;
use App\Modules\Membership\Data\MembershipView;
use App\Modules\Membership\Data\PlanInterval;
use App\Modules\Platform\Consent\CookieConsent;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverConfig;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Models\Category;
use Brick\Money\Money;

/*
| Ads (PLAN › Reader revenue; DSA Art. 26): labelled slots filled by direct
| campaigns, the ad server, then newsroom notices; nothing without consent,
| nothing for ad-free members.
*/
function campaign(array $data = []): AdCampaign
{
    return AdCampaign::query()->create($data + ['name' => 'Pensiunea Pelican, noiembrie', 'kind' => 'direct', 'advertiser' => 'Pensiunea Pelican', 'headline' => 'Weekend în Deltă, cu barca inclusă', 'link_url' => 'https://pelican.example/oferta', 'slots' => ['article'], 'is_active' => true, 'weight' => 1]);
}

function withAdsConsent(): void
{
    test()->withCookie(CookieConsent::COOKIE, 'v1:ads');
}

it('shows nothing before consent, then a labelled direct ad that counts its clicks', function (): void {
    $ad = campaign(['paid_by' => 'Agenția Delta Travel']);
    $story = publishedArticle();

    $this->get('/'.$story->slug)->assertDontSee('Weekend în Deltă')->assertSee('Reclame');
    expect($ad->refresh()->impressions)->toBe(0);

    withAdsConsent();
    $this->get('/'.$story->slug)->assertSee('Publicitate · Pensiunea Pelican')->assertSee('Weekend în Deltă, cu barca inclusă')
        ->assertSee('Plătită de Agenția Delta Travel.')->assertSee('rel="sponsored noopener"', false)->assertDontSee('Cookie-uri, pe scurt');
    expect($ad->refresh()->impressions)->toBe(1);

    $this->get('/ads/click/'.$ad->id)->assertRedirect('https://pelican.example/oferta');
    expect($ad->refresh()->clicks)->toBe(1);

    $ad->update(['ends_at' => now()->subMinute()]);
    $this->get('/ads/click/'.$ad->id)->assertNotFound();
});

it('prefers campaigns aimed at the section, then the ad server, then newsroom notices', function (): void {
    $sport = resolve(SaveCategory::class)->handle(new Category, ['parent_id' => null, 'name' => ['ro' => 'Sport'], 'position' => 0]);
    $story = publishedArticle(['category_id' => $sport->id]);
    campaign(['headline' => 'Pentru toată lumea']);
    campaign(['headline' => 'Doar la sport', 'category_ids' => [$sport->id]]);
    withAdsConsent();

    $this->get('/'.$story->slug)->assertSee('Doar la sport')->assertDontSee('Pentru toată lumea');

    AdCampaign::query()->update(['kind' => 'house']);
    resolve(Drivers::class)->register(new DriverDefinition(DriverFamily::Ads, FakeAdServer::KEY, 'Fake', FakeAdServer::class));
    Integration::query()->create(['family' => DriverFamily::Ads, 'driver' => 'fake', 'is_enabled' => true, 'is_default' => true, 'credentials' => []]);
    $this->get('/'.$story->slug)->assertSee('data-fake-ad="article"', false)->assertSee('Aleasă de Fake')->assertDontSee('Doar la sport');

    Integration::query()->delete();
    $this->get('/'.$story->slug)->assertSee('Anunț · Pensiunea Pelican')->assertSee('Doar la sport');
});

it('shows no ads to ad-free members', function (): void {
    campaign();
    $story = publishedArticle();
    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana Vasile', 'email_verified_at' => now()]);
    app()->instance(Memberships::class, new class implements Memberships
    {
        public function activeFor(int $readerId): MembershipView
        {
            return new MembershipView(1, 'M-1', $readerId, 1, 'Lunar', MembershipStatus::Active, Money::of(29, 'RON'), PlanInterval::Month, 1, true, now()->toImmutable(), now()->addMonth()->toImmutable(), false, true);
        }

        public function offers(string $locale): array
        {
            return [];
        }

        public function joinUrl(string $locale): string
        {
            return '/abonare';
        }

        public function running(): int
        {
            return 1;
        }
    });
    withAdsConsent();

    $this->actingAs($reader, 'reader')->get('/'.$story->slug)->assertOk()->assertDontSee('Weekend în Deltă');
});

it('builds a Google Ad Manager tag only from a valid unit path', function (): void {
    $driver = static fn (string $path): GoogleAdManagerDriver => new GoogleAdManagerDriver(new DriverConfig('gam', ['ad_unit_path' => $path]));

    $tag = (string) $driver('/12345678/gazeta')->tag(AdSlot::Article, ['section' => '4']);
    expect($tag)->toContain('securepubads.g.doubleclick.net/tag/js/gpt.js')->toContain('12345678\/gazeta\/article')->toContain('[[300,250],[336,280]]');
    expect($driver("/1234/x'</script><script>alert(1)")->tag(AdSlot::Article, []))->toBeNull();
});

it('is run by the ad manager, with real links only', function (): void {
    $this->actingAs(adminUser(SystemRole::DeskEditor))->get(route('admin.ads.index'))->assertForbidden();

    $manager = adminUser(SystemRole::AdManager);
    $this->actingAs($manager)->get(route('admin.ads.create'))->assertOk();
    $this->actingAs($manager)->post(route('admin.ads.store'), ['name' => 'Test', 'kind' => 'direct', 'advertiser' => 'Pelican', 'headline' => 'Ofertă', 'link_url' => 'javascript:alert(1)', 'slots' => ['article'], 'weight' => 1])->assertSessionHasErrors('link_url');
    $this->actingAs($manager)->post(route('admin.ads.store'), ['name' => 'Test', 'kind' => 'direct', 'advertiser' => 'Pelican', 'headline' => 'Ofertă', 'link_url' => 'https://pelican.example', 'slots' => ['article', 'front'], 'weight' => 2, 'is_active' => '1'])->assertRedirect();

    expect(AdCampaign::query()->sole()->slots)->toBe(['article', 'front']);
    $this->actingAs($manager)->get(route('admin.ads.index'))->assertSee('Test')->assertSee('Rulează');
});

it('labels sponsored stories with their sponsor, on the page and in the markup', function (): void {
    $story = publishedArticle(['headline' => 'Cinci trasee prin Deltă', 'genre' => 'sponsored', 'genre_data' => ['sponsor_name' => 'Pensiunea Pelican', 'sponsor_url' => 'https://pelican.example']]);

    $this->get('/'.$story->slug)->assertOk()->assertSee('Pensiunea Pelican')->assertSee('AdvertiserContentArticle')->assertSee('"sponsor":{"@type":"Organization","name":"Pensiunea Pelican"}', false);
});
