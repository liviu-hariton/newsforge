<?php

declare(strict_types=1);

use App\Modules\Platform\Consent\CookieConsent;
use App\Modules\Platform\Contracts\Consent;
use App\Modules\Platform\Data\ConsentPurpose;

/*
| Consent (GDPR, ePrivacy; mockups/PublicChrome): nothing beyond the necessary
| starts before the reader chooses; refuse and accept weigh the same; the
| choice is one cookie the reader can change from every page's footer.
*/
it('asks once, until the reader chooses, and offers what the site uses', function (): void {
    $this->get('/')->assertSee('Cookie-uri, pe scurt')->assertSee('Refuz tot')->assertSee('Accept tot')->assertSee('Conținut extern')
        ->assertSee('Nu avem reclame și nu vindem date.')->assertSee('data-consent=""', false);
    $this->get('/'.publishedArticle()->slug)->assertSee('Setări cookie')->assertSee('Cookie-uri, pe scurt');

    $response = $this->post('/consent', ['choice' => 'reject', 'return' => '/']);
    $response->assertRedirect(url('/'));
    $cookie = collect($response->headers->getCookies())->first(fn ($c): bool => $c->getName() === CookieConsent::COOKIE);
    expect($cookie)->not->toBeNull()->and($cookie->isHttpOnly())->toBeTrue()->and($cookie->getExpiresTime())->toBeGreaterThan(now()->addMonths(5)->getTimestamp());

    $this->withCookie(CookieConsent::COOKIE, 'v1:')->get('/')->assertDontSee('Cookie-uri, pe scurt')->assertSee('data-consent=""', false);
});

it('remembers each purpose the reader picks, and ignores ones the site does not use', function (): void {
    $response = $this->post('/consent', ['choice' => 'save', 'purposes' => ['external', 'tracking'], 'return' => '/']);
    $cookie = collect($response->headers->getCookies())->first(fn ($c): bool => $c->getName() === CookieConsent::COOKIE);
    expect(decrypt($cookie->getValue(), false))->toContain('v1:external');

    $this->withCookie(CookieConsent::COOKIE, 'v1:external')->get('/')->assertSee('data-consent="external"', false);
    $this->withCookie(CookieConsent::COOKIE, 'v1:external')->get('/cookie-uri')->assertOk()->assertSee('checked', false)->assertSee('Alegerea ta e salvată');
});

it('accepts all the purposes in use and goes back only to this site', function (): void {
    resolve(Consent::class)->register(new ConsentPurpose('ads', 'consent.purposes.ads.label', 'consent.purposes.ads.help', static fn (): bool => true, 20));
    $this->get('/')->assertSee('Reclame')->assertSee('Nu vindem date.');

    $response = $this->post('/consent', ['choice' => 'accept', 'return' => '//evil.example/']);
    $response->assertRedirect(url('/'));
    $cookie = collect($response->headers->getCookies())->first(fn ($c): bool => $c->getName() === CookieConsent::COOKIE);
    expect(decrypt($cookie->getValue(), false))->toContain('v1:ads,external');
});

it('shows no banner when nothing needs consent', function (): void {
    $consent = new CookieConsent;
    $consent->register(new ConsentPurpose('ads', 'consent.purposes.ads.label', 'consent.purposes.ads.help', static fn (): bool => false));
    app()->instance(Consent::class, $consent);

    $this->get('/')->assertDontSee('Cookie-uri, pe scurt');
});
