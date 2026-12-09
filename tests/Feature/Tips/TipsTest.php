<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Modules\Tips\Models\Tip;
use App\Modules\Tips\Settings\TipSettings;
use App\Modules\Tips\Support\FormToken;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

it('takes a tip without a session or cookie, stores it encrypted, and keeps no trace of the sender', function (): void {
    Storage::fake('private');

    $this->get('/ponturi')->assertOk()->assertSee('Trimite-ne un pont')->assertCookieMissing(config('session.cookie'))->assertDontSee('googletagmanager');

    $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7', 'HTTP_USER_AGENT' => 'Tip Browser 1.0'])
        ->post('/ponturi', ['t' => FormToken::issue(time() - 10), 'message' => 'Primăria a semnat contractul înainte de licitație.', 'contact' => 'signal: +40 700 000 000', 'files' => [UploadedFile::fake()->create('contract.pdf', 120, 'application/pdf')]]);

    $response->assertRedirect(url('/ponturi').'?sent=1')->assertCookieMissing(config('session.cookie'));
    $tip = Tip::query()->with('files')->firstOrFail();
    $raw = DB::table('tips')->first();

    expect($tip->message)->toBe('Primăria a semnat contractul înainte de licitație.')
        ->and($raw->message)->not->toContain('Primăria')
        ->and(json_encode($raw))->not->toContain('203.0.113.7')->not->toContain('Tip Browser')
        ->and($tip->files)->toHaveCount(1);
    expect(Storage::disk('private')->get($tip->files[0]->path))->not->toContain('%PDF');
    $this->get('/ponturi?sent=1')->assertSee('Mulțumim');
});

it('shows mistakes on the page itself and pretends success to bots', function (): void {
    $this->post('/ponturi', ['t' => FormToken::issue(time() - 10), 'message' => 'scurt'])->assertStatus(422)->assertSee('Corectează câmpurile');
    $this->post('/ponturi', ['message' => 'Un mesaj de la un robot care completează tot.', 'website' => 'spam.example'])->assertRedirect(url('/ponturi').'?sent=1');

    expect(Tip::query()->count())->toBe(0);
});

it('opens tips only for those who read them, and records every opening', function (): void {
    Storage::fake('private');
    $this->post('/ponturi', ['t' => FormToken::issue(time() - 10), 'message' => 'Un pont despre bugetul spitalului județean.']);
    $tip = Tip::query()->firstOrFail();

    $this->actingAs(adminUser(SystemRole::DeskEditor))->get(route('admin.tips.index'))->assertForbidden();
    $chief = adminUser(SystemRole::EditorInChief);
    $this->actingAs($chief)->get(route('admin.tips.show', $tip))->assertOk()->assertSee('bugetul spitalului');

    expect(DB::table('activity_log')->where('log_name', 'tips')->where('description', 'opened')->where('causer_id', $chief->id)->exists())->toBeTrue()
        ->and($tip->refresh()->status)->toBe('reviewing');
});

it('deletes tips after the retention period', function (): void {
    Storage::fake('private');
    $this->post('/ponturi', ['t' => FormToken::issue(time() - 10), 'message' => 'Un pont vechi care trebuie șters.', 'files' => [UploadedFile::fake()->create('a.txt', 1)]]);
    $path = Tip::query()->firstOrFail()->files()->value('path');

    $this->travel(91)->days();
    $this->artisan('tips:purge')->assertSuccessful();

    expect(Tip::query()->count())->toBe(0);
    Storage::disk('private')->assertMissing((string) $path);
});

it('refuses tips without a fresh form token, and keeps settings to those who manage tips', function (): void {
    $this->post('/ponturi', ['message' => 'Un mesaj trimis direct, fără formular.'])->assertStatus(422);
    $this->post('/ponturi', ['t' => FormToken::issue(), 'message' => 'Un mesaj trimis într-o clipă.'])->assertStatus(422);
    $this->post('/ponturi', ['t' => FormToken::issue(time() - 200_000), 'message' => 'Un mesaj de pe o pagină veche.'])->assertStatus(422);
    expect(Tip::query()->count())->toBe(0);

    $token = FormToken::issue(time() - 10);
    $this->post('/ponturi', ['t' => $token, 'message' => 'Primul mesaj cu acest formular.'])->assertRedirect();
    $this->post('/ponturi', ['t' => $token, 'message' => 'Al doilea mesaj cu același formular.'])->assertStatus(422);
    expect(Tip::query()->count())->toBe(1);

    $reader = adminUser(SystemRole::DeskEditor, [Permission::TipsRead]);
    $this->actingAs($reader)->get(route('admin.tips.index'))->assertOk();
    $this->actingAs($reader)->get(route('admin.tips.settings'))->assertForbidden();
    $this->actingAs($reader)->put(route('admin.tips.settings.save'), ['signal' => '+40 799 999 999', 'retention_days' => 90])->assertForbidden();
});

it('switches the tip page off, with its footer link', function (): void {
    publishedArticle();
    $this->get('/')->assertSee('/ponturi', false);

    $owner = adminUser();
    $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()])
        ->put(route('admin.tips.settings.save'), ['enabled' => '0', 'retention_days' => 90])->assertRedirect();

    expect(resolve(TipSettings::class)->enabled)->toBeFalse();
    auth()->logout();
    $this->get('/ponturi')->assertNotFound();
    $this->post('/ponturi', ['t' => FormToken::issue(time() - 10), 'message' => 'Un mesaj după oprire.'])->assertNotFound();
    $this->get('/')->assertDontSee('/ponturi', false);
    expect(Tip::query()->count())->toBe(0);
});
