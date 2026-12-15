<?php

declare(strict_types=1);

namespace App\Modules\Ai\Providers;

use App\Modules\Ai\Assistant\NewsroomAgent;
use App\Modules\Ai\Assistant\StructuredNewsroomAgent;
use App\Modules\Ai\Contracts\AiProvider;
use App\Modules\Ai\Data\AiImage;
use App\Modules\Ai\Data\AiPrompt;
use App\Modules\Ai\Data\ProviderAnswer;
use App\Modules\Platform\Data\DriverConfig;
use Closure;
use Laravel\Ai\Ai;
use Laravel\Ai\Files\Base64Image;
use Laravel\Ai\Files\Image;
use Laravel\Ai\Responses\StructuredAgentResponse;
use RuntimeException;

/**
 * Every provider laravel/ai speaks to (OpenAI, Anthropic, Gemini, Mistral, Groq, DeepSeek, xAI, OpenRouter and any
 * OpenAI-compatible endpoint), built on demand from the newsroom's own key; nothing in config/ai.php.
 */
final readonly class LaravelAiProvider implements AiProvider
{
    public const string COMPATIBLE = 'openai_compatible';

    /** Integration key => laravel/ai driver name. */
    public const array DRIVERS = [
        'openai' => 'openai',
        'anthropic' => 'anthropic',
        'gemini' => 'gemini',
        'mistral' => 'mistral',
        'groq' => 'groq',
        'deepseek' => 'deepseek',
        'xai' => 'xai',
        'openrouter' => 'openrouter',
        self::COMPATIBLE => 'openai-compatible',
    ];

    public const int TIMEOUT = 90;

    public function __construct(private DriverConfig $config) {}

    public function answer(AiPrompt $prompt, string $model): ProviderAnswer
    {
        // A name of its own, so the newsroom's key never mixes with a provider set in config.
        $name = 'newsforge_'.$this->config->key;
        $url = $this->config->key === self::COMPATIBLE ? $this->config->string('url') : '';

        // The endpoint may be a host on the newsroom's own network (a model it runs itself), but only over http(s).
        if ($this->config->key === self::COMPATIBLE && preg_match('~^https?://[^/?#\s]+~i', $url) !== 1) {
            throw new RuntimeException('The OpenAI-compatible endpoint must be an http(s) address.');
        }

        Ai::build(array_filter([
            'name' => $name,
            'driver' => self::DRIVERS[$this->config->key] ?? $this->config->key,
            'key' => $this->config->string('api_key'),
            'url' => $url,
        ], static fn (string $value): bool => $value !== ''));

        $agent = $prompt->schema instanceof Closure ? new StructuredNewsroomAgent($prompt->instructions, $prompt->schema) : new NewsroomAgent($prompt->instructions);
        $attachments = array_map(static fn (AiImage $image): Base64Image => Image::fromBase64(base64_encode($image->bytes), $image->mime), $prompt->images);
        $response = $agent->prompt($prompt->prompt, attachments: $attachments, provider: $name, model: $model, timeout: self::TIMEOUT);

        return new ProviderAnswer(
            $response->text,
            $response instanceof StructuredAgentResponse ? $response->toArray() : null,
            $response->usage->inputTokens,
            $response->usage->outputTokens,
        );
    }
}
