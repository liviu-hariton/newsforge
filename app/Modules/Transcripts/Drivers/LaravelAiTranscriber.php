<?php

declare(strict_types=1);

namespace App\Modules\Transcripts\Drivers;

use App\Modules\Platform\Data\DriverConfig;
use App\Modules\Transcripts\Contracts\Transcriber;
use App\Modules\Transcripts\Data\TranscriptResult;
use Laravel\Ai\Ai;
use Laravel\Ai\Contracts\Providers\TranscriptionProvider;
use Laravel\Ai\Responses\Data\TranscriptionSegment;
use Laravel\Ai\Transcription;

/**
 * Transcription through laravel/ai (OpenAI, Gemini, Mistral, Groq, ElevenLabs, OpenRouter), on the newsroom's own key.
 * The model is the provider's default for transcription unless the integration names one.
 */
final readonly class LaravelAiTranscriber implements Transcriber
{
    /** Integration key => provider name. */
    public const array PROVIDERS = [
        'openai' => 'OpenAI',
        'gemini' => 'Google Gemini',
        'mistral' => 'Mistral',
        'groq' => 'Groq',
        'elevenlabs' => 'ElevenLabs',
        'openrouter' => 'OpenRouter',
    ];

    /** An hour of speech can take the provider several minutes. */
    public const int TIMEOUT = 600;

    /** Integration key => laravel/ai driver name, where they differ. */
    private const array DRIVERS = ['elevenlabs' => 'eleven'];

    public function __construct(private DriverConfig $config) {}

    public function transcribe(string $path, string $mime, ?string $language, bool $speakers): TranscriptResult
    {
        // A name of its own, so the newsroom's key never mixes with a provider set in config.
        $name = 'newsforge_transcription_'.$this->config->key;
        $provider = Ai::build(['name' => $name, 'driver' => self::DRIVERS[$this->config->key] ?? $this->config->key, 'key' => $this->config->string('api_key')]);
        $model = $this->config->string('model');
        $pending = Transcription::fromPath($path, $mime)->timeout(self::TIMEOUT);

        if ($language !== null) {
            $pending = $pending->language($language);
        }

        if ($speakers) {
            $pending = $pending->diarize();
        }

        $response = $pending->generate($name, $model !== '' ? $model : null);
        $segments = [];

        foreach ($response->segments as $segment) {
            if ($segment instanceof TranscriptionSegment && trim($segment->text) !== '') {
                $segments[] = ['start' => $segment->startSeconds, 'end' => $segment->endSeconds, 'speaker' => $segment->speaker, 'text' => trim($segment->text)];
            }
        }

        if ($model === '') {
            $model = $provider instanceof TranscriptionProvider ? $provider->defaultTranscriptionModel() : $this->config->key;
        }

        return new TranscriptResult(trim($response->text), $segments, $model);
    }
}
