<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Models\User;
use App\Modules\Ai\Contracts\AiDisclosures;
use App\Modules\Ai\Contracts\Assistant;
use App\Modules\Ai\Data\AiUnavailable;
use App\Modules\Content\Ai\EditingAid;
use App\Modules\Content\Models\Article;

/**
 * Asks one editing aid about a story's last saved text. Proposals that fill a field come with a token: the field the
 * editor keeps one in is recorded as AI-assisted and reviewed by whoever saves it (AI Act Art. 50).
 */
final readonly class SuggestWithAid
{
    public function __construct(private Assistant $assistant, private AiDisclosures $disclosures) {}

    /**
     * @return array{proposals: array<string, list<mixed>>, token: string|null, model: string, demo: bool}
     *
     * @throws AiUnavailable
     */
    public function handle(EditingAid $aid, Article $article, User $user): array
    {
        $answer = $this->assistant->ask($aid->key(), $aid->forStory($article), $user->id);
        $proposals = $aid->proposals($answer);
        $fields = $aid->fields();

        // An aid that fills fields and came back with nothing failed; a copy-edit with no findings is an answer.
        if ($fields !== [] && array_merge(...array_values($proposals)) === []) {
            throw new AiUnavailable('empty');
        }

        return [
            'proposals' => $proposals,
            'token' => $fields === [] ? null : $this->disclosures->token($aid->key(), Article::TYPE, $article->id, $fields, $answer, $user->id),
            'model' => $answer->model,
            'demo' => $answer->demo,
        ];
    }
}
