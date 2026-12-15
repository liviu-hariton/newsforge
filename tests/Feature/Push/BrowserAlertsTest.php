<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Audience\Contracts\ReaderLists;
use App\Modules\Audience\Models\Reader;
use App\Modules\Content\Data\ArticlePublished;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use App\Modules\Push\Drivers\FakePushSender;
use App\Modules\Push\Models\PushSubscription;
use App\Modules\Push\Settings\PushSettings;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Models\Category;

/*
| Browser alerts (PLAN › Web push): a browser subscribes only at its reader's
| press, only at a real push service; breaking news from the banner on
| request; new stories to readers who follow their author, topic or section.
*/

function pushOn(): void
{
    FakePushSender::reset();
    resolve(Drivers::class)->register(new DriverDefinition(DriverFamily::Push, FakePushSender::KEY, 'Fake', FakePushSender::class));
    Integration::query()->create(['family' => DriverFamily::Push, 'driver' => FakePushSender::KEY, 'is_enabled' => true, 'credentials' => []]);
}

function subscription(string $endpoint = 'https://fcm.googleapis.com/fcm/send/abc123'): array
{
    return ['endpoint' => $endpoint, 'keys' => ['p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM', 'auth' => 'tBHItJI5svbpez7KI4CCXg'], 'locale' => 'ro'];
}

it('offers alerts in the footer only with a Push service on, and makes the keys once', function (): void {
    $page = '/'.publishedArticle()->slug;
    $this->get($page)->assertDontSee('data-nf-push', false);

    pushOn();
    $this->get($page)->assertSee('data-nf-push', false)->assertSee(__('push.public.on'));
    $key = resolve(PushSettings::class)->vapid_public;
    expect($key)->not->toBe('');
    $this->get($page);
    expect(resolve(PushSettings::class)->refresh()->vapid_public)->toBe($key);

    $this->get('/push/worker')->assertOk()->assertHeaderMissing('Service-Worker-Allowed')->assertSee('showNotification', false);
});

it('keeps only subscriptions at real push services, and lets a browser stop', function (): void {
    pushOn();

    $this->postJson(route('push.subscribe'), subscription('https://169.254.169.254/latest'))->assertStatus(422);
    $this->postJson(route('push.subscribe'), subscription('http://fcm.googleapis.com/x'))->assertStatus(422);
    $this->postJson(route('push.subscribe'), subscription('https://fcm.googleapis.com.evil.example/x'))->assertStatus(422);
    expect(PushSubscription::query()->count())->toBe(0);

    $this->postJson(route('push.subscribe'), subscription())->assertOk();
    $this->postJson(route('push.subscribe'), subscription())->assertOk();
    expect(PushSubscription::query()->count())->toBe(1)->and(PushSubscription::query()->sole()->follows)->toBeFalse();

    $this->postJson(route('push.unsubscribe'), ['endpoint' => subscription()['endpoint']])->assertOk();
    expect(PushSubscription::query()->count())->toBe(0);
});

it('sends breaking news from the banner when asked, and forgets browsers that are gone', function (): void {
    pushOn();
    $this->postJson(route('push.subscribe'), subscription());
    $this->postJson(route('push.subscribe'), subscription('https://updates.push.services.mozilla.com/wpush/v2/gone'));
    FakePushSender::$gone = ['https://updates.push.services.mozilla.com/wpush/v2/gone'];
    $this->actingAs(adminUser(SystemRole::EditorInChief));

    $this->get(route('admin.fronts.banners.index'))->assertSee(__('push.banner.send'));
    $this->post(route('admin.fronts.banners.store'), ['locale' => 'ro', 'kind' => 'breaking', 'text' => 'Digul de la Mila 23 a cedat', 'url' => '/digul', 'hours' => 2])->assertRedirect();
    expect(FakePushSender::$sent)->toBe([]);

    $this->post(route('admin.fronts.banners.store'), ['locale' => 'ro', 'kind' => 'breaking', 'text' => 'Digul de la Mila 23 a cedat', 'url' => '/digul', 'hours' => 2, 'push' => '1'])->assertRedirect();
    expect(FakePushSender::$sent)->toHaveCount(1)
        ->and(FakePushSender::$sent[0]['message']->body)->toBe('Digul de la Mila 23 a cedat')
        ->and(FakePushSender::$sent[0]['message']->url)->toBe(url('/digul'))
        ->and(FakePushSender::$sent[0]['ids'])->toHaveCount(2)
        ->and(PushSubscription::query()->count())->toBe(1);
});

it('alerts readers who follow a new story’s section, once, and not the others', function (): void {
    pushOn();
    $follower = Reader::query()->create(['name' => 'Ana', 'email' => 'ana@example.test', 'email_verified_at' => now()]);
    $other = Reader::query()->create(['name' => 'Dan', 'email' => 'dan@example.test', 'email_verified_at' => now()]);
    $section = resolve(SaveCategory::class)->handle(new Category, ['parent_id' => null, 'name' => ['ro' => 'Local']])->id;
    resolve(ReaderLists::class)->follow($follower->id, 'category', $section);

    $this->actingAs($follower, 'reader')->postJson(route('push.subscribe'), subscription('https://fcm.googleapis.com/fcm/send/ana'))->assertOk();
    $this->flushSession();
    $this->actingAs($other, 'reader')->postJson(route('push.subscribe'), subscription('https://fcm.googleapis.com/fcm/send/dan'))->assertOk();
    FakePushSender::reset();

    $article = publishedArticle(['headline' => 'Consiliul votează bugetul', 'category_id' => $section]);
    $ana = PushSubscription::query()->where('reader_id', $follower->id)->value('id');
    expect(FakePushSender::$sent)->toHaveCount(1)
        ->and(FakePushSender::$sent[0]['ids'])->toBe([$ana])
        ->and(FakePushSender::$sent[0]['message']->title)->toBe('Consiliul votează bugetul');

    event(new ArticlePublished($article->id, 'ro'));
    expect(FakePushSender::$sent)->toHaveCount(1);
});
