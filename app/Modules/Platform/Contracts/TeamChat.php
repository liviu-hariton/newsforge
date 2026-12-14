<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\Data\ChatMessage;

/** A team chat the newsroom posts staff alerts to (Slack, Microsoft Teams). */
interface TeamChat
{
    /** Whether the chat took the message. */
    public function post(ChatMessage $message): bool;
}
