<?php

declare(strict_types=1);

use App\Modules\Platform\Contracts\Newsroom;
use Symfony\Component\HttpKernel\Exception\HttpException;

it('answers a missing page with the newsroom’s own page: search, the front page, noindex', function (): void {
    $this->get('/nu-exista-nicaieri')
        ->assertNotFound()
        ->assertSee('<meta name="robots" content="noindex, follow">', false)
        ->assertSee('Pagina nu este aici')
        ->assertSee('role="search"', false)
        ->assertSee('Mergi la prima pagină')
        ->assertSee('Eroare 404')
        ->assertSee('nf-site-header', false);
});

it('still answers when the newsroom cannot be read, without the header and footer', function (): void {
    $newsroom = Mockery::mock(Newsroom::class);
    $newsroom->shouldReceive('identity')->andThrow(new RuntimeException('database down'));
    app()->instance(Newsroom::class, $newsroom);

    $this->get('/nu-exista-nicaieri')
        ->assertNotFound()
        ->assertSee('Pagina nu este aici')
        ->assertDontSee('nf-site-header', false);
});

it('gives a server error a page of its own', function (): void {
    config(['app.debug' => false]);

    $html = view('errors.500', ['exception' => new HttpException(500)])->render();

    expect($html)->toContain('Ceva n-a mers la noi')->toContain('Eroare 500')->not->toContain('role="search"');
});
