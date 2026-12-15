<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Contracts\SpeechSynthesizer;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\ArticleAudio;
use App\Modules\Content\Support\Id3;
use App\Modules\Content\Support\Narration;
use App\Modules\Live\Contracts\LiveCoverage;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Makes "Listen to this story" for a published story: its current text, read by the newsroom's TextToSpeech
 * integration in passages joined into one MP3, tagged as an AI voice. Nothing happens when the audio already reads the
 * current text, when no service is on, or for running live coverage; very long stories are refused.
 */
final readonly class NarrateArticle
{
    public function __construct(private Drivers $drivers, private Newsroom $newsroom, private LiveCoverage $live) {}

    public function handle(Article $article): void
    {
        $driver = $this->drivers->default(DriverFamily::TextToSpeech);
        $text = Narration::text($article);
        $hash = hash('sha256', $text);
        $audio = ArticleAudio::query()->firstOrNew(['article_id' => $article->id]);

        // Running live coverage changes by the minute: its story is not narrated until the coverage ends.
        if (! $driver instanceof DriverDefinition || ! $article->isPublished() || $audio->matches($hash) || $this->live->liveAmong([$article->id]) !== []) {
            return;
        }

        if (mb_strlen($text) > Narration::MAX_CHARS) {
            $audio->forceFill(['status' => ArticleAudio::FAILED, 'reason' => 'too_long', 'text_hash' => $hash])->save();

            return;
        }

        $speaker = $this->drivers->make(DriverFamily::TextToSpeech, $driver->key, SpeechSynthesizer::class);
        $bytes = '';
        $last = null;

        try {
            foreach (Narration::passages($text, SpeechSynthesizer::MAX_CHARS) as $passage) {
                $last = $speaker->speak($passage, $article->locale);

                // Passages join into one file only as MP3 frames; any other format would need decoding first.
                if ($last->mime !== 'audio/mpeg' && $last->mime !== 'audio/mp3') {
                    $audio->forceFill(['status' => ArticleAudio::FAILED, 'reason' => 'format', 'text_hash' => $hash])->save();

                    return;
                }

                $bytes .= $last->bytes;
            }
        } catch (Throwable $error) {
            // The provider's message may quote the text; only its class goes to the log.
            Log::warning('Text to speech failed', ['article' => $article->id, 'driver' => $driver->key, 'error' => $error::class]);
            $audio->forceFill(['status' => ArticleAudio::FAILED, 'reason' => 'provider', 'text_hash' => $hash])->save();

            return;
        }

        if ($last === null) {
            return;
        }

        $tag = Id3::tag($article->headline, $this->newsroom->identity($article->locale)->name.' · '.__('content.listen.ai_voice', [], $article->locale), [
            'AI_GENERATED' => 'Synthetic voice (text to speech): '.$driver->key.' '.$last->model,
            'SOURCE_URL' => config()->string('app.url'),
        ]);
        $path = 'article-audio/'.$article->id.'/'.Str::random(32).'.mp3';
        Storage::disk(ArticleAudio::DISK)->put($path, $tag.$bytes);
        $old = $audio->path;

        $audio->forceFill([
            'text_hash' => $hash, 'status' => ArticleAudio::DONE, 'reason' => null, 'path' => $path, 'mime' => 'audio/mpeg',
            'bytes' => strlen($tag.$bytes), 'chars' => mb_strlen($text), 'provider' => $driver->key, 'model' => mb_substr($last->model, 0, 120), 'voice' => mb_substr($last->voice, 0, 120),
        ])->save();

        if ($old !== null && $old !== $path) {
            Storage::disk(ArticleAudio::DISK)->delete($old);
        }
    }
}
