<?php

declare(strict_types=1);

use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Audio\DemoSpeaker;
use App\Modules\Content\Audio\FakeSpeaker;
use App\Modules\Content\Models\ArticleAudio;
use App\Modules\Content\Support\Narration;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use Illuminate\Support\Facades\Storage;

/*
| "Listen to this story" (PLAN › Text-to-speech): made from the approved text
| once published, remade when the text changes, labelled and tagged as an AI
| voice, and behind the same access policy as the text.
*/

function speakerOn(): void
{
    FakeSpeaker::reset();
    resolve(Drivers::class)->register(new DriverDefinition(DriverFamily::TextToSpeech, FakeSpeaker::KEY, 'Fake', FakeSpeaker::class));
    Integration::query()->create(['family' => DriverFamily::TextToSpeech, 'driver' => FakeSpeaker::KEY, 'is_enabled' => true, 'credentials' => []]);
}

it('narrates a published story, shows the player with an AI label, and serves the tagged audio', function (): void {
    Storage::fake('local');
    speakerOn();
    $article = publishedArticle(['headline' => 'Digul de la Mila 23 a cedat', 'standfirst' => 'Apa a urcat peste noapte.', 'body' => paragraphs('Pompierii au evacuat 40 de case.', 'Primarul a cerut stare de alertă.')]);

    $audio = ArticleAudio::query()->where('article_id', $article->id)->sole();
    expect($audio->status)->toBe(ArticleAudio::DONE)->and($audio->model)->toBe('tts-test')
        ->and(FakeSpeaker::$received[0]['text'])->toStartWith("Digul de la Mila 23 a cedat\nApa a urcat peste noapte.")
        ->and(FakeSpeaker::$received[0]['locale'])->toBe('ro');

    $page = $this->get('/'.$article->slug)->assertOk();
    $page->assertSee(__('content.listen.title'))->assertSee(__('content.listen.ai_voice'));

    $file = $this->get(route('content.audio', $article->id))->assertOk()->assertHeader('Content-Type', 'audio/mpeg')->assertHeader('Content-Disposition', 'inline; filename="'.$article->slug.'.mp3"');
    $bytes = $file->getFile()->getContent();
    expect(substr($bytes, 0, 3))->toBe('ID3')->and(str_contains($bytes, mb_convert_encoding('Synthetic voice', 'UTF-16LE', 'UTF-8')))->toBeTrue();
});

it('remakes the audio when the text changes, and never plays audio of an older text', function (): void {
    Storage::fake('local');
    speakerOn();
    $article = publishedArticle(['headline' => 'Prima versiune', 'body' => paragraphs('Text vechi.')]);
    $old = (string) ArticleAudio::query()->sole()->path;

    // A failed remake leaves no stale audio playing.
    FakeSpeaker::$fail = true;
    resolve(SaveArticle::class)->handle($article, ['headline' => 'A doua versiune', 'body' => paragraphs('Text nou.'), 'locale' => 'ro']);
    expect(ArticleAudio::query()->sole()->status)->toBe(ArticleAudio::FAILED);
    $this->get(route('content.audio', $article->id))->assertNotFound();
    $this->get('/'.$article->refresh()->slug)->assertDontSee(__('content.listen.title'));

    FakeSpeaker::$fail = false;
    resolve(SaveArticle::class)->handle($article->refresh(), ['headline' => 'A treia versiune', 'body' => paragraphs('Text nou.'), 'locale' => 'ro']);
    $audio = ArticleAudio::query()->sole();
    expect($audio->status)->toBe(ArticleAudio::DONE)->and($audio->text_hash)->toBe(Narration::hash($article->refresh()));
    Storage::disk('local')->assertMissing($old);
});

it('keeps members-only audio for members', function (): void {
    Storage::fake('local');
    speakerOn();
    $article = publishedArticle(['is_premium' => true, 'body' => paragraphs('Doar pentru membri.')]);

    expect(ArticleAudio::query()->sole()->status)->toBe(ArticleAudio::DONE);
    $this->get(route('content.audio', $article->id))->assertForbidden();
    $this->get('/'.$article->slug)->assertDontSee(__('content.listen.title'));
});

it('splits long text between paragraphs and sentences, refuses very long stories, and has a demo voice', function (): void {
    $passages = Narration::passages(str_repeat("Prima propoziție e aici. A doua urmează.\n", 200), 300);
    expect($passages)->each->toBeString()
        ->and(max(array_map(mb_strlen(...), $passages)))->toBeLessThanOrEqual(300)
        ->and(implode(' ', $passages))->toContain('Prima propoziție e aici.');

    Storage::fake('local');
    speakerOn();
    publishedArticle(['body' => paragraphs(str_repeat('Cuvânt ', 6000))]);
    expect(ArticleAudio::query()->sole()->reason)->toBe('too_long')->and(FakeSpeaker::$received)->toBe([]);

    expect(substr(new DemoSpeaker()->speak('x', 'ro')->bytes, 0, 2))->toBe("\xFF\xE3");
});
