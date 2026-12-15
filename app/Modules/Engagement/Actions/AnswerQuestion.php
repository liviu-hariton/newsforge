<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Actions;

use App\Models\User;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Engagement\Models\ReaderQuestion;
use App\Modules\Engagement\Notifications\QuestionAnswered;
use Illuminate\Support\Facades\Notification;

/**
 * Marks a question answered by a published story. A reader who left an
 * address is told once; the address is then erased.
 */
final readonly class AnswerQuestion
{
    public function handle(ReaderQuestion $question, ArticleSummary $story, User $user): bool
    {
        $told = false;

        if ($question->email !== null) {
            Notification::route('mail', $question->email)->notify(new QuestionAnswered($question->created_at->timezone(config()->string('app.timezone'))->settings(['locale' => $question->locale])->translatedFormat('j F Y'), $story->headline, $story->url, $question->locale));
            $told = true;
        }

        $question->forceFill(['status' => 'answered', 'answer_article_id' => $story->id, 'answered_at' => now(), 'email' => null, 'handled_by' => $user->id])->save();
        activity('questions')->causedBy($user)->performedOn($question)->withProperties(['article_id' => $story->id, 'told' => $told])->log('question answered');

        return $told;
    }
}
