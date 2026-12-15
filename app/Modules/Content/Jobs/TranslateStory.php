<?php

declare(strict_types=1);

namespace App\Modules\Content\Jobs;

use App\Modules\Content\Actions\TranslateArticle;
use App\Modules\Content\Models\ArticleTranslation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Throwable;

/** One AI translation of a story, in the background: a long story takes the model a minute or two. */
#[Timeout(300)]
#[Tries(1)]
final class TranslateStory implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $runId) {}

    public function handle(TranslateArticle $translate): void
    {
        $run = ArticleTranslation::query()->with('article')->find($this->runId);

        if ($run instanceof ArticleTranslation && $run->status === ArticleTranslation::QUEUED) {
            $translate->handle($run);
        }
    }

    public function failed(?Throwable $error): void
    {
        $run = ArticleTranslation::query()->find($this->runId);

        if ($run instanceof ArticleTranslation && $run->isWorking()) {
            resolve(TranslateArticle::class)->fail($run, 'unexpected');
        }
    }
}
