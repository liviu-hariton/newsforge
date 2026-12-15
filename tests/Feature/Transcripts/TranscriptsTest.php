<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use App\Modules\Transcripts\Data\TranscriptResult;
use App\Modules\Transcripts\Drivers\DemoTranscriber;
use App\Modules\Transcripts\Drivers\FakeTranscriber;
use App\Modules\Transcripts\Models\Transcript;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Interview transcripts (PLAN › AI › Transcription): the reporter's recording,
| private to them, transcribed by the newsroom's integration, the audio gone
| after 30 days and the text kept.
*/

function transcriberOn(array $results): void
{
    FakeTranscriber::queue($results);
    resolve(Drivers::class)->register(new DriverDefinition(DriverFamily::Transcription, FakeTranscriber::KEY, 'Fake', FakeTranscriber::class));
    Integration::query()->create(['family' => DriverFamily::Transcription, 'driver' => FakeTranscriber::KEY, 'is_enabled' => true, 'credentials' => []]);
}

it('transcribes a reporter’s recording, keeps it private to them, and lets them correct it', function (): void {
    Storage::fake('local');
    transcriberOn([new TranscriptResult("Cât a crescut apa?\nCam 40 de centimetri.", [
        ['start' => 0.0, 'end' => 2.5, 'speaker' => 'A', 'text' => 'Cât a crescut apa?'],
        ['start' => 2.5, 'end' => 6.0, 'speaker' => 'B', 'text' => 'Cam 40 de centimetri.'],
    ], 'gpt-transcribe')]);
    $reporter = adminUser(SystemRole::Reporter);

    $this->actingAs($reporter)->get(route('admin.transcripts.index'))->assertOk()->assertSee(__('transcripts.new'));
    $this->post(route('admin.transcripts.store'), ['title' => 'Primarul, despre dig', 'audio' => UploadedFile::fake()->create('interviu.mp3', 900, 'audio/mpeg'), 'language' => 'ro', 'speakers' => '1'])->assertRedirect();

    $transcript = Transcript::query()->sole();
    expect($transcript->status)->toBe(Transcript::DONE)->and($transcript->model)->toBe('gpt-transcribe')
        ->and(FakeTranscriber::$received)->toBe([['mime' => 'audio/mpeg', 'language' => 'ro', 'speakers' => true]]);
    Storage::disk('local')->assertExists((string) $transcript->audio_path);

    $this->get(route('admin.transcripts.show', $transcript))->assertOk()->assertSee('Cam 40 de centimetri.')->assertSee(__('transcripts.speaker', ['label' => 'B']));
    $this->get(route('admin.transcripts.audio', $transcript))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $this->get(route('admin.transcripts.index', ['q' => 'centimetri']))->assertSee('Primarul, despre dig');
    $this->get(route('admin.transcripts.index', ['q' => 'pompare']))->assertDontSee('Primarul, despre dig');

    $this->put(route('admin.transcripts.update', $transcript), ['title' => 'Primarul, despre dig', 'text' => 'Corectat.', 'speaker_names' => ['A' => 'Reporter', 'B' => 'Ion Popescu']])->assertRedirect();
    expect($transcript->refresh()->text)->toBe('Corectat.');
    $this->get(route('admin.transcripts.show', $transcript))->assertSee('Ion Popescu');

    // Another reporter never sees it; an editor-in-chief, who manages transcripts, does.
    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.transcripts.show', $transcript))->assertNotFound();
    $this->get(route('admin.transcripts.audio', $transcript))->assertNotFound();
    $this->get(route('admin.transcripts.index'))->assertDontSee('Primarul, despre dig');
    $this->actingAs(adminUser(SystemRole::EditorInChief))->get(route('admin.transcripts.show', $transcript))->assertOk();
    $this->actingAs(adminUser(SystemRole::Moderator))->get(route('admin.transcripts.index'))->assertForbidden();
});

it('keeps the recording when the provider fails, so the reporter can try again', function (): void {
    Storage::fake('local');
    transcriberOn([new RuntimeException('quota'), new TranscriptResult('Text.', [], 'whisper')]);
    $this->actingAs($reporter = adminUser(SystemRole::Reporter));

    $this->post(route('admin.transcripts.store'), ['title' => 'Interviu', 'audio' => UploadedFile::fake()->create('a.m4a', 200, 'audio/mp4')]);
    $transcript = Transcript::query()->sole();
    expect($transcript->only(['status', 'reason']))->toBe(['status' => Transcript::FAILED, 'reason' => 'provider']);
    $this->get(route('admin.transcripts.show', $transcript))->assertSee(__('transcripts.reasons.provider'));

    $this->post(route('admin.transcripts.retry', $transcript))->assertRedirect();
    expect($transcript->refresh()->status)->toBe(Transcript::DONE)->and($transcript->text)->toBe('Text.');
});

it('refuses other files, and deletes recordings after 30 days but keeps the text', function (): void {
    Storage::fake('local');
    transcriberOn([new TranscriptResult('Text.', [], 'whisper')]);
    $this->actingAs(adminUser(SystemRole::Reporter));

    $this->post(route('admin.transcripts.store'), ['title' => 'X', 'audio' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertSessionHasErrors('audio');
    $this->post(route('admin.transcripts.store'), ['title' => 'Interviu', 'audio' => UploadedFile::fake()->create('a.mp3', 10, 'audio/mpeg')]);
    $transcript = Transcript::query()->sole();

    $this->travel(31)->days();
    $this->artisan('transcripts:prune')->assertSuccessful();
    Storage::disk('local')->assertMissing((string) $transcript->audio_path);
    expect($transcript->refresh()->hasAudio())->toBeFalse()->and($transcript->text)->toBe('Text.');

    $this->delete(route('admin.transcripts.destroy', $transcript))->assertRedirect();
    expect(Transcript::query()->count())->toBe(0);
});

it('asks for a provider first, and the demo driver gives a sample interview', function (): void {
    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.transcripts.index'))->assertSee(__('transcripts.not_ready'));

    $result = new DemoTranscriber()->transcribe('/dev/null', 'audio/mpeg', 'en', true);
    expect($result->segments)->toHaveCount(4)->and($result->segments[1]['speaker'])->toBe('B');
});
