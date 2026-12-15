<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Audience\Data\ReaderDeleted;
use App\Modules\Audience\Models\Reader;
use App\Modules\Media\Models\MediaItem;
use App\Modules\Submissions\Actions\Submit;
use App\Modules\Submissions\Models\Submission;
use App\Modules\Submissions\Settings\SubmissionSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Reader photos (PLAN › UGC submissions): signed-in readers send photos or
| video with the rights spelled out; files stay private until an editor adds
| a photo to the media library, credited as the reader chose.
*/

function photographer(): Reader
{
    return Reader::query()->create(['email' => 'mara@example.ro', 'name' => 'Mara Ionescu', 'email_verified_at' => now()]);
}

/** @return array<string, mixed> */
function sending(array $overrides = []): array
{
    return $overrides + [
        'title' => 'Inundație pe strada Portului',
        'description' => 'Apa a urcat la jumătatea roților în zece minute, pe la ora 17.',
        'place' => 'Tulcea, strada Portului',
        'taken_on' => now()->toDateString(),
        'credit' => 'name',
        'credit_name' => 'Mara Ionescu',
        'people' => 'none',
        'files' => [UploadedFile::fake()->image('IMG_2031.jpg', 1600, 1200)],
        'own' => '1',
        'licence' => '1',
    ];
}

it('asks a reader to sign in, then keeps what they send privately with the rights they granted', function (): void {
    $this->get('/trimite-foto')->assertRedirect();
    $reader = photographer();

    $this->actingAs($reader, 'reader')->get('/trimite-foto')->assertOk()->assertSee(__('submissions.public.rights_title'));
    $this->actingAs($reader, 'reader')->post('/trimite-foto', sending(['licence' => null]))->assertSessionHasErrors('licence');
    $this->actingAs($reader, 'reader')->post('/trimite-foto', sending(['files' => [UploadedFile::fake()->create('notes.pdf', 20, 'application/pdf')]]))->assertSessionHasErrors('files.0');
    $this->actingAs($reader, 'reader')->post('/trimite-foto', sending())->assertRedirect('/trimite-foto');

    $submission = Submission::query()->with('files')->sole();
    expect($submission->reader_id)->toBe($reader->id)
        ->and($submission->licence)->toBe(Submission::LICENCE)
        ->and($submission->credit('ro'))->toBe('Foto: Mara Ionescu / cititor')
        ->and($submission->files)->toHaveCount(1)
        ->and(Storage::disk(Submit::DISK)->exists($submission->files[0]->path))->toBeTrue()
        ->and(str_starts_with($submission->files[0]->path, 'submissions/'.$submission->id.'/'))->toBeTrue();

    $this->actingAs($reader, 'reader')->get('/cont/fotografii')->assertOk()->assertSee('Inundație pe strada Portului')->assertSee(__('submissions.account.statuses.new'));
    $this->get('/intrebari')->assertSee('/trimite-foto', false)->assertSee(__('submissions.public.footer'));
});

it('lets the photo desk look, take a photo into the media library and tell the reader', function (): void {
    $reader = photographer();
    $this->actingAs($reader, 'reader')->post('/trimite-foto', sending(['credit' => 'reader']));
    $submission = Submission::query()->with('files')->sole();
    $file = $submission->files[0];
    $desk = adminUser(SystemRole::Photographer);

    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.submissions.index'))->assertForbidden();
    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.submissions.file', [$submission, $file]))->assertForbidden();
    $this->actingAs($desk)->get(route('admin.submissions.index'))->assertOk()->assertSee('Inundație pe strada Portului');
    $this->actingAs($desk)->get(route('admin.submissions.show', $submission))->assertOk()->assertSee('mara@example.ro')->assertSee(__('submissions.admin.people_none'));
    $this->actingAs($desk)->get(route('admin.submissions.file', [$submission, $file]))->assertOk();
    expect((string) $this->actingAs($desk)->get(route('admin.submissions.file', [$submission, $file]))->headers->get('Cache-Control'))->toContain('no-store');

    $this->actingAs($desk)->post(route('admin.submissions.library', [$submission, $file]))->assertRedirect();
    $media = MediaItem::query()->findOrFail($file->fresh()?->media_id);
    expect($media->credit)->toBe('Foto: un cititor')
        ->and($submission->fresh()?->status)->toBe('accepted')
        ->and(Storage::disk(Submit::DISK)->exists($file->path))->toBeTrue();

    $this->actingAs($desk)->put(route('admin.submissions.decide', $submission), ['status' => 'accepted', 'review_note' => 'Am folosit-o în articolul despre inundații.'])->assertRedirect();
    $this->actingAs($reader, 'reader')->get('/cont/fotografii')->assertSee('Am folosit-o în articolul despre inundații.');
});

it('can be switched off, and erases a reader\'s submissions with their account', function (): void {
    $reader = photographer();
    $this->actingAs($reader, 'reader')->post('/trimite-foto', sending());
    $path = Submission::query()->with('files')->sole()->files[0]->path;

    $this->actingAs(adminUser(SystemRole::DeskEditor))->put(route('admin.submissions.settings'), ['enabled' => '0'])->assertRedirect();
    expect(resolve(SubmissionSettings::class)->enabled)->toBeFalse();
    $this->actingAs($reader, 'reader')->get('/trimite-foto')->assertNotFound();

    event(new ReaderDeleted($reader->id, $reader->email, true));
    expect(Submission::query()->count())->toBe(0)->and(Storage::disk(Submit::DISK)->exists($path))->toBeFalse();
});

it('deletes old submissions the newsroom did not take', function (): void {
    $reader = photographer();
    $this->actingAs($reader, 'reader')->post('/trimite-foto', sending());
    $this->actingAs($reader, 'reader')->post('/trimite-foto', sending(['title' => 'A doua']));
    [$old, $kept] = Submission::query()->orderBy('id')->get()->all();
    $old->forceFill(['created_at' => now()->subDays(200)])->save();
    $kept->forceFill(['created_at' => now()->subDays(200), 'status' => 'accepted'])->save();

    $this->artisan('submissions:prune')->assertSuccessful();
    expect(Submission::query()->pluck('id')->all())->toBe([$kept->id]);
});
