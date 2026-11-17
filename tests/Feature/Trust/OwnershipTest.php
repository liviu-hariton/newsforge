<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Content\Actions\SavePage;
use App\Modules\Content\Models\Page;
use App\Modules\Trust\Models\Funding;
use App\Modules\Trust\Models\Owner;

function ownershipPage(): Page
{
    return resolve(SavePage::class)->handle(new Page, ['title' => ['ro' => 'Proprietari și finanțare'], 'slug' => ['ro' => 'proprietari'], 'body' => ['ro' => paragraphs('Cine ne deține.')], 'trust_role' => 'ownership', 'is_published' => true]);
}

it('saves the owners and the yearly public advertising, dropping empty rows', function (): void {
    $this->actingAs(adminUser())->put(route('admin.trust.ownership.update'), [
        'owners' => [
            ['kind' => 'direct', 'name' => 'Ana Popescu', 'entity' => 'person', 'country' => 'ro', 'share' => '60', 'note' => 'fondatoare'],
            ['kind' => 'direct', 'name' => '', 'entity' => 'company'],
            ['kind' => 'indirect', 'name' => 'Delta Holding SRL', 'entity' => 'company', 'country' => 'RO', 'share' => '40', 'through' => 'Gazeta Media SRL'],
            ['kind' => 'beneficial', 'name' => 'Ion Ionescu', 'entity' => 'person', 'note' => 'control prin Delta Holding'],
        ],
        'funding' => [
            ['year' => '2025', 'source' => 'state_advertising', 'payer' => 'Consiliul Județean Tulcea', 'amount' => '12.345,67', 'currency' => 'ron'],
            ['year' => '2025', 'source' => 'third_country_advertising', 'payer' => '', 'amount' => '0', 'currency' => 'RON'],
        ],
        'registration_number' => 'J36/123/2020',
        'reviewed_on' => '2026-11-01',
    ])->assertRedirect(route('admin.trust.ownership.edit'))->assertSessionHasNoErrors();

    expect(Owner::query()->pluck('name')->all())->toBe(['Ana Popescu', 'Delta Holding SRL', 'Ion Ionescu'])
        ->and(Owner::query()->firstWhere('name', 'Ana Popescu')?->country)->toBe('RO')
        ->and(Funding::query()->firstWhere('source', 'state_advertising')?->amount)->toBe(1234567)
        ->and(Funding::query()->firstWhere('source', 'state_advertising')?->currency)->toBe('RON');
});

it('refuses a row without a name or with a share over 100%', function (): void {
    $this->actingAs(adminUser())->put(route('admin.trust.ownership.update'), [
        'owners' => [['kind' => 'direct', 'name' => 'Ana', 'entity' => 'person', 'share' => '140']],
    ])->assertSessionHasErrors('owners.0.share');

    expect(Owner::query()->count())->toBe(0);
});

it('shows the disclosure on the page with the ownership role', function (): void {
    ownershipPage();
    $this->actingAs(adminUser())->put(route('admin.trust.ownership.update'), [
        'owners' => [['kind' => 'direct', 'name' => 'Ana Popescu', 'entity' => 'person', 'country' => 'RO', 'share' => '60']],
        'funding' => [['year' => '2025', 'source' => 'state_advertising', 'payer' => 'Consiliul Județean Tulcea', 'amount' => '12345.67', 'currency' => 'RON']],
        'registration_number' => 'J36/123/2020',
    ]);
    auth()->logout();

    $this->get('/proprietari')->assertOk()
        ->assertSee('Cine ne deține și cine ne plătește')
        ->assertSee('Ana Popescu')
        ->assertSee('60%')
        ->assertSee('România')
        ->assertSee('J36/123/2020')
        ->assertSee('Consiliul Județean Tulcea')
        ->assertSee('Regulamentul (UE) 2024/1083');
    $this->actingAs(adminUser())->get(route('admin.trust.ownership.edit'))->assertOk()->assertSee('Proprietari și finanțare');
});

it('lets only those who manage trust data change it', function (): void {
    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.trust.ownership.edit'))->assertForbidden();
});

it('lists the bylines on the masthead page', function (): void {
    newAuthor('Ioana Marin');
    resolve(SavePage::class)->handle(new Page, ['title' => ['ro' => 'Echipa'], 'slug' => ['ro' => 'echipa'], 'body' => ['ro' => paragraphs('Cine face publicația.')], 'trust_role' => 'masthead', 'is_published' => true]);

    $this->get('/echipa')->assertOk()->assertSee('href="'.url('/autor/ioana-marin').'"', false);
});
