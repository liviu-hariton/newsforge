<?php

declare(strict_types=1);

namespace App\Modules\Ai\Providers;

use App\Modules\Ai\Contracts\AiProvider;
use App\Modules\Ai\Data\AiPrompt;
use App\Modules\Ai\Data\ProviderAnswer;
use RuntimeException;

/** For tests: answers from a queue (an exception in it is thrown) and keeps every prompt and model it was given. */
final class FakeAiProvider implements AiProvider
{
    /** @var list<array{prompt: AiPrompt, model: string}> */
    public array $received = [];

    /** @param list<ProviderAnswer|RuntimeException> $answers */
    public function __construct(public array $answers = []) {}

    /**
     * Every fake-driver build returns this one instance (Drivers::make passes a config, which an instance binding
     * would ignore).
     *
     * @param  list<ProviderAnswer|RuntimeException>  $answers
     */
    public static function swap(array $answers = []): self
    {
        $fake = new self($answers);
        app()->bind(self::class, static fn (): self => $fake);

        return $fake;
    }

    public function answer(AiPrompt $prompt, string $model): ProviderAnswer
    {
        $this->received[] = ['prompt' => $prompt, 'model' => $model];
        $next = array_shift($this->answers) ?? new ProviderAnswer('', null, 0, 0);

        if ($next instanceof RuntimeException) {
            throw $next;
        }

        return $next;
    }
}
