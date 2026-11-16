<?php

declare(strict_types=1);

it('shows a holding page that names the newsroom and stays out of search indexes', function (): void {
    config(['app.name' => 'Gazeta Deltei']);

    $this->get('/')
        ->assertOk()
        ->assertSee('<title>Gazeta Deltei</title>', false)
        ->assertSee('<meta name="robots" content="noindex, follow">', false)
        ->assertSee('Site-ul se pregătește')
        ->assertSee('class="nf-holding__text nf-end-mark"', false)
        ->assertSee('Publicat cu Newsforge');
});

it('shows the holding page in English', function (): void {
    app()->setLocale('en');

    $this->get('/')->assertOk()->assertSee('The site is on its way')->assertSee('Published with Newsforge');
});
