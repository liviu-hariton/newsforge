<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Jobs;

use App\Modules\Fediverse\Actions\WithdrawStory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class RetractStory implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $articleId) {}

    public function handle(WithdrawStory $withdraw): void
    {
        $withdraw->handle($this->articleId);
    }
}
