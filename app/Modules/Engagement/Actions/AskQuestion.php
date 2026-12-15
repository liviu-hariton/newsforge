<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Actions;

use App\Modules\Engagement\Models\ReaderQuestion;

/** Keeps a reader's question for the newsroom. */
final readonly class AskQuestion
{
    public function handle(string $question, ?string $name, ?string $email, string $locale, ?int $articleId, ?int $readerId): ReaderQuestion
    {
        return ReaderQuestion::query()->create([
            'question' => $question,
            'name' => $name,
            'email' => $email,
            'locale' => $locale,
            'article_id' => $articleId,
            'reader_id' => $readerId,
        ]);
    }
}
