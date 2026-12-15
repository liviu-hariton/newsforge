<?php

declare(strict_types=1);

namespace App\Modules\Content\Jobs;

use App\Modules\Content\Actions\NarrateArticle;
use App\Modules\Content\Models\Article;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Middleware\WithoutOverlapping;

/** A story's audio, made in the background after it is published or its text changes; one at a time per story. */
#[Timeout(900)]
#[Tries(1)]
final class NarrateStory implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $articleId) {}

    /** @return list<object> */
    public function middleware(): array
    {
        return [new WithoutOverlapping('narrate-'.$this->articleId)->releaseAfter(60)->expireAfter(960)];
    }

    public function handle(NarrateArticle $narrate): void
    {
        $article = Article::query()->find($this->articleId);

        if ($article instanceof Article) {
            $narrate->handle($article);
        }
    }
}
