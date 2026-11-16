<?php

declare(strict_types=1);

use App\Modules\Taxonomy\Contracts\SlugHandler;
use App\Modules\Taxonomy\Contracts\SlugHandlers;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Data\SlugMatch;
use App\Modules\Taxonomy\Data\SlugTaken;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/*
| PLAN › URL design: one owner per path and edition, a changed slug answers
| 301, a retired one 410, reserved paths can never be taken.
*/
final class EchoHandler implements SlugHandler
{
    public function render(Request $request, SlugMatch $match): Response
    {
        return response($match->type.' '.$match->id.' '.$match->locale);
    }
}

beforeEach(fn () => resolve(SlugHandlers::class)->register('thing', EchoHandler::class));

it('serves a claimed path through its module and redirects old paths to the new one', function (): void {
    $slugs = resolve(SlugRegistry::class);
    $slugs->claim('thing', 7, 'ro', 'prima-adresa');

    $this->get('/prima-adresa')->assertOk()->assertSeeText('thing 7 ro');

    $slugs->claim('thing', 7, 'ro', '/A-Doua-Adresa/');
    $slugs->claim('thing', 7, 'ro', 'a-treia');

    $this->get('/prima-adresa')->assertRedirect('/a-treia')->assertStatus(301);
    $this->get('/a-doua-adresa')->assertRedirect('/a-treia');
    $this->get('/A-TREIA')->assertOk();

    // Claiming an old address again makes it current once more.
    $slugs->claim('thing', 7, 'ro', 'prima-adresa');
    $this->get('/a-treia')->assertRedirect('/prima-adresa');
});

it('keeps one owner per path, lets a new record take over an old redirect, and refuses reserved paths', function (): void {
    $slugs = resolve(SlugRegistry::class);
    $slugs->claim('thing', 1, 'ro', 'stire');

    expect(fn () => $slugs->claim('thing', 2, 'ro', 'stire'))->toThrow(SlugTaken::class)
        ->and($slugs->isAvailable('ro', 'stire', 'thing', 1))->toBeTrue()
        ->and($slugs->isAvailable('ro', 'stire', 'thing', 2))->toBeFalse()
        ->and($slugs->isAvailable('en', 'stire', 'thing', 2))->toBeTrue();

    $slugs->claim('thing', 1, 'ro', 'stire-noua');
    $slugs->claim('thing', 2, 'ro', 'stire');
    $this->get('/stire')->assertOk()->assertSeeText('thing 2 ro');

    foreach (['admin', 'api/x', 'feed', 'sitemap.xml', 'en', 'en/stire', '.well-known', 'robots.txt'] as $reserved) {
        expect($slugs->isAvailable('ro', $reserved))->toBeFalse();
    }

    expect(fn () => $slugs->claim('thing', 3, 'ro', 'admin'))->toThrow(SlugTaken::class);
});

it('answers 410 for a retired record and 404 for an unknown path', function (): void {
    $slugs = resolve(SlugRegistry::class);
    $slugs->claim('thing', 4, 'ro', 'retrasa');
    $slugs->retire('thing', 4);

    $this->get('/retrasa')->assertStatus(410);
    $this->get('/nu-exista')->assertNotFound();
});

it('serves other editions under their prefix and lists every edition for hreflang', function (): void {
    enableEditions('ro', 'en');
    $slugs = resolve(SlugRegistry::class);
    $slugs->claim('thing', 9, 'ro', 'alegeri');
    $slugs->claim('thing', 9, 'en', 'elections');

    $this->get('/en/elections')->assertOk()->assertSeeText('thing 9 en');
    $this->get('/elections')->assertNotFound();
    $this->get('/en/alegeri')->assertNotFound();

    expect($slugs->urls('thing', 9))->toBe(['ro' => url('/alegeri'), 'en' => url('/en/elections')]);
});
