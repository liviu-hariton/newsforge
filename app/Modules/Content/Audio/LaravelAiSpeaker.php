<?php

declare(strict_types=1);

namespace App\Modules\Content\Audio;

use App\Modules\Content\Contracts\SpeechSynthesizer;
use App\Modules\Content\Data\SpeechAudio;
use App\Modules\Platform\Data\DriverConfig;
use Laravel\Ai\Ai;
use Laravel\Ai\Audio;
use Laravel\Ai\Contracts\Providers\AudioProvider;

/**
 * Text to speech through laravel/ai (OpenAI, Gemini, Mistral, ElevenLabs, OpenRouter) on the newsroom's own key. Model
 * and voice are the provider's defaults unless the integration names them.
 */
final readonly class LaravelAiSpeaker implements SpeechSynthesizer
{
    /** Integration key => provider name. */
    public const array PROVIDERS = [
        'openai' => 'OpenAI',
        'gemini' => 'Google Gemini',
        'mistral' => 'Mistral',
        'elevenlabs' => 'ElevenLabs',
        'openrouter' => 'OpenRouter',
    ];

    public const int TIMEOUT = 120;

    /** Integration key => laravel/ai driver name, where they differ. */
    private const array DRIVERS = ['elevenlabs' => 'eleven'];

    /** The languages the newsroom publishes in, for the voice's instructions. */
    private const array LANGUAGES = ['ro' => 'Romanian', 'en' => 'English'];

    public function __construct(private DriverConfig $config) {}

    public function speak(string $text, string $locale): SpeechAudio
    {
        // A name of its own, so the newsroom's key never mixes with a provider set in config.
        $name = 'newsforge_tts_'.$this->config->key;
        $provider = Ai::build(['name' => $name, 'driver' => self::DRIVERS[$this->config->key] ?? $this->config->key, 'key' => $this->config->string('api_key')]);
        $model = $this->config->string('model');
        $voice = $this->config->string('voice');
        $language = self::LANGUAGES[$locale] ?? $locale;
        $pending = Audio::of($text)->instructions('Read this news story in '.$language.' as a calm, clear news presenter. Read only the text.')->timeout(self::TIMEOUT);

        if ($voice !== '') {
            $pending = $pending->voice($voice);
        }

        $response = $pending->generate($name, $model !== '' ? $model : null);

        if ($model === '') {
            $model = $provider instanceof AudioProvider ? $provider->defaultAudioModel() : $this->config->key;
        }

        return new SpeechAudio($response->content(), $response->mimeType() ?? 'audio/mpeg', $model, $voice);
    }
}
