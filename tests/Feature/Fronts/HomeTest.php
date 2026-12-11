<?php

declare(strict_types=1);

use App\Modules\Platform\Settings\NewsroomSettings;

it('shows a holding page that names the newsroom and stays out of search indexes until the first story', function (): void {
    resolve(NewsroomSettings::class)->fill(['name' => 'Gazeta Deltei'])->save();

    $this->get('/')
        ->assertOk()
        ->assertSee('<title>Gazeta Deltei</title>', false)
        ->assertSee('<meta name="robots" content="noindex, follow">', false)
        ->assertSee('Site-ul se pregătește')
        ->assertSee('class="nf-holding__text nf-end-mark"', false)
        ->assertSee('<a href="https://newsforge.eu/">Publicat cu Newsforge</a>', false);
});

it('shows the English edition under /en once it is switched on', function (): void {
    $this->get('/en')->assertNotFound();

    enableEditions('ro', 'en');

    $this->get('/en')->assertOk()->assertSee('<html lang="en"', false)->assertSee('The site is on its way')->assertSee('Published with Newsforge');
});
