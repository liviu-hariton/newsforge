<?php

declare(strict_types=1);

namespace App\Modules\Content\Ai;

use App\Modules\Ai\Contracts\FeatureBench;
use App\Modules\Ai\Data\AiAnswer;
use App\Modules\Ai\Data\AiRequest;
use App\Modules\Content\Models\Article;

/**
 * One of the story editor's AI aids (PLAN › AI › Editing aids): asked for on a click, from the story's last saved
 * text, and never applied by itself. Each is its own feature in Settings → AI, switched on and budgeted alone.
 */
interface EditingAid extends FeatureBench
{
    public function key(): string;

    public function forStory(Article $article): AiRequest;

    /**
     * The answer, cleaned for the editor: a list of proposals per field (or of findings).
     *
     * @return array<string, list<mixed>>
     */
    public function proposals(AiAnswer $answer): array;

    /**
     * The story fields a proposal may fill; saved with the proposal's token, they are recorded as AI-assisted and
     * reviewed (AI Act Art. 50). Empty for aids whose answer a person acts on by hand.
     *
     * @return list<string>
     */
    public function fields(): array;
}
