<?php

declare(strict_types=1);

use App\Modules\Platform\PlatformServiceProvider;

it('renders the component kit in the admin layout', function (): void {
    $this->get(route('admin.kit'))
        ->assertOk()
        ->assertSee('<html lang="ro" data-bs-theme="light">', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertSee('localStorage.getItem(\'nf-theme\')', false)
        ->assertSee('href="#content"', false)
        ->assertSee('<h1 class="page-title">Componente</h1>', false)
        ->assertSee('id="nf-confirm"', false);
});

it('links the Newsforge icons from /newsforge, never the site root', function (): void {
    $this->get(route('admin.kit'))
        ->assertSee(asset('newsforge/favicon.svg'), false)
        ->assertSee(asset('newsforge/favicon.ico'), false)
        ->assertSee(asset('newsforge/site.webmanifest'), false)
        ->assertDontSee('href="'.asset('favicon.ico').'"', false);

    expect(public_path('newsforge/favicon.svg'))->toBeFile()
        ->and(public_path('newsforge/site.webmanifest'))->toBeFile()
        ->and((string) file_get_contents(public_path('newsforge/newsforge-symbol.svg')))->not->toContain('c2pa');
});

it('marks the current menu entry', function (): void {
    $this->get(route('admin.kit'))
        ->assertSee('<li class="nav-item active">', false)
        ->assertSee('aria-current="page"', false);
});

it('ties validation errors and help to their fields', function (): void {
    $this->get(route('admin.kit'))
        ->assertSee('aria-describedby="f-slug-error" aria-invalid="true"', false)
        ->assertSee('<div class="invalid-feedback" id="f-slug-error">Adresa e deja folosită de articolul „Bugetul pe 2027”. Alege alta.</div>', false)
        ->assertSee('aria-describedby="f-embargo-help"', false)
        ->assertSee('<span class="visually-hidden"> (obligatoriu)</span>', false);
});

it('never shows a status by colour alone', function (): void {
    $html = $this->get(route('admin.kit'))->getContent();

    preg_match_all('/<span class="badge bg-(success|warning|danger|info)-subtle[^"]*">\s*(.*?)<\/span>/s', (string) $html, $badges, PREG_SET_ORDER);

    expect($badges)->not->toBeEmpty();
    foreach ($badges as [, , $content]) {
        expect($content)->toContain('<svg')
            ->and(trim(strip_tags($content)))->not->toBe('');
    }
});

it('confirms destructive actions with the consequence on the button', function (): void {
    $this->get(route('admin.kit'))
        ->assertSee('data-confirm-button="Șterge ciorna"', false)
        ->assertSee('aria-label="Șterge „GD-2026-01482”"', false);

    $this->delete(route('admin.kit.delete'))->assertRedirect(route('admin.kit'));
});

it('paginates in Romanian without the framework summary', function (): void {
    $this->get(route('admin.kit'))
        ->assertSee('1–5 din 412')
        ->assertSee('aria-label="Pagina următoare"', false)
        ->assertDontSee('Showing');
});

it('keeps the component kit out of production', function (): void {
    app()->detectEnvironment(static fn (): string => 'production');

    expect(app()->getProvider(PlatformServiceProvider::class)?->componentKitEnabled())->toBeFalse();
});
