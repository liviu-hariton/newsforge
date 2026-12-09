<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Models\User;
use App\Modules\Ai\Contracts\AiDisclosures;
use App\Modules\Ai\Contracts\Assistant;
use App\Modules\Ai\Data\AiUnavailable;
use App\Modules\Content\Ai\SeoFields;
use App\Modules\Content\Models\Article;

/**
 * Proposes a story's search title, search description and standfirst from its last saved text. The proposals come
 * with a token: the field the editor keeps one in is recorded as AI-assisted and reviewed by whoever saves it
 * (AI Act Art. 50).
 */
final readonly class SuggestArticleFields
{
    public function __construct(private Assistant $assistant, private AiDisclosures $disclosures, private SeoFields $feature) {}

    /**
     * @return array{proposals: array<string, list<string>>, token: string, model: string, demo: bool}
     *
     * @throws AiUnavailable
     */
    public function handle(Article $article, User $user): array
    {
        $answer = $this->assistant->ask(
            SeoFields::KEY,
            $this->feature->forStory($article->headline, $article->standfirst, (string) $article->body_text, $article->locale),
            $user->id,
        );
        $proposals = SeoFields::proposals($answer);

        if (array_merge(...array_values($proposals)) === []) {
            throw new AiUnavailable('empty');
        }

        return [
            'proposals' => $proposals,
            'token' => $this->disclosures->token(SeoFields::KEY, Article::TYPE, $article->id, array_keys(SeoFields::FIELDS), $answer, $user->id),
            'model' => $answer->model,
            'demo' => $answer->demo,
        ];
    }
}
