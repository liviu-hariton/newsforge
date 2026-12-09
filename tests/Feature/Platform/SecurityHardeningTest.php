<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Ai\Assistant\NewsroomAgent;
use App\Modules\Ai\Contracts\Assistant;
use App\Modules\Ai\Data\AiRequest;
use App\Modules\Ai\Data\AiUnavailable;
use App\Modules\Ai\Settings\AiSettings;
use App\Modules\Content\Ai\SeoFields;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use App\Modules\Platform\Notifications\StaffAlert;
use App\Modules\Platform\Storage\PublicAddress;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

it('sends the security headers on every response, keeping stricter ones a page sets', function (): void {
    $headers = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
    ];

    foreach (['/', '/admin/login', '/api/v1/articles'] as $path) {
        $response = $this->get($path);

        foreach ($headers as $name => $value) {
            expect($response->headers->get($name))->toBe($value, $path.' '.$name);
        }

        expect($response->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'self'")
            ->and($response->headers->has('Strict-Transport-Security'))->toBeFalse();
    }

    // The tip form keeps its own: no referrer at all.
    expect($this->get('/ponturi')->headers->get('Referrer-Policy'))->toBe('no-referrer');
});

it('never fetches from a private, shared or reserved address, nor from IPv6 forms of one', function (): void {
    foreach (['100.100.1.2', '100.64.0.1', '10.0.0.1', '127.0.0.1', '169.254.169.254', '198.18.0.1', '192.0.0.8', '::1', 'fd7a:115c:a1e0::1', '::a00:1', '::ffff:127.0.0.1', '64:ff9b::a00:1', '64:ff9b:1::a00:1', '2002:a00:1::1'] as $ip) {
        expect(PublicAddress::isPublic($ip))->toBeFalse($ip);
    }

    expect(PublicAddress::isPublic('93.184.215.14'))->toBeTrue()
        ->and(PublicAddress::isPublic('2606:4700::1111'))->toBeTrue();

    // A public name that resolves into the tailnet is refused as well.
    $addresses = new PublicAddress(static fn (string $host): array => $host === 'intern.example' ? ['93.184.215.14', '100.101.102.103'] : ['93.184.215.14']);
    expect($addresses->pin('https://intern.example/x'))->toBeNull()
        ->and($addresses->pin('https://public.example/x'))->toMatchArray(['host' => 'public.example', 'ip' => '93.184.215.14']);
});

it('opens only this site’s addresses from a notification', function (): void {
    $user = adminUser();
    $home = rtrim(url('/'), '/');
    $notify = static fn (string $url): string => $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => StaffAlert::class, 'data' => ['url' => $url, 'title' => 'x']])->id;

    $this->actingAs($user)->get(route('admin.notifications.open', $notify($home.'/admin/tips')))->assertRedirect($home.'/admin/tips');
    $this->get(route('admin.notifications.open', $notify($home.'.evil.example/admin')))->assertRedirect(route('admin.notifications.index'));
    $this->get(route('admin.notifications.open', $notify('https://evil.example/')))->assertRedirect(route('admin.notifications.index'));
});

it('keeps Horizon behind sign-in and two-factor authentication', function (): void {
    $this->get('/horizon')->assertRedirect();

    $this->actingAs(adminUser(null, [Permission::SystemView], twoFactor: false))->get('/horizon')->assertRedirect(route('admin.security'));
    $this->actingAs(adminUser(null, [Permission::SystemView]))->get('/horizon')->assertOk();
    $this->actingAs(adminUser(null, [Permission::ContentCreate]))->get('/horizon')->assertForbidden();
});

it('serves no file of the private disk over HTTP', function (): void {
    expect(Route::has('storage.local'))->toBeFalse()
        ->and(Route::has('storage.local.upload'))->toBeFalse();
});

it('speaks to an OpenAI-compatible endpoint only over http(s)', function (): void {
    NewsroomAgent::fake(['Răspuns']);
    $integration = Integration::query()->create(['family' => DriverFamily::Ai, 'driver' => 'openai_compatible', 'is_enabled' => true, 'credentials' => ['url' => 'file:///etc/passwd']]);
    $settings = resolve(AiSettings::class);
    $settings->features = [SeoFields::KEY => ['enabled' => true, 'provider' => 'openai_compatible', 'model' => 'llama']];
    $settings->save();

    expect(fn () => resolve(Assistant::class)->ask(SeoFields::KEY, new AiRequest('x')))->toThrow(AiUnavailable::class, __('ai.unavailable.failed'));

    $integration->update(['credentials' => ['url' => 'http://10.0.0.5:11434/v1']]);
    expect(resolve(Assistant::class)->ask(SeoFields::KEY, new AiRequest('x'))->text)->toBe('Răspuns');
});
