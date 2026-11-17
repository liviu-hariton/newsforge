<?php

declare(strict_types=1);

namespace App\Modules\Membership\Contracts;

use App\Modules\Membership\Data\PromptView;
use Illuminate\Http\Request;

/** The ask at the end of a story, by the newsroom's rules and a cap per browser. */
interface Prompts
{
    /** The prompt for this reader and section now (counted as shown), or none. */
    public function pick(Request $request, string $locale, ?int $categoryId): ?PromptView;
}
