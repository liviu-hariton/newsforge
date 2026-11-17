<?php

declare(strict_types=1);

namespace App\Modules\Content\Editor;

use App\Models\User;
use App\Modules\Content\Contracts\PublishGate;

/** No workflow: whoever may publish, publishes. */
final readonly class OpenGate implements PublishGate
{
    public function refusal(User $user, int $articleId): ?string
    {
        return null;
    }
}
