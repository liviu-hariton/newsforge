<?php

declare(strict_types=1);

namespace App\Modules\Platform\Chat;

use App\Modules\Platform\Contracts\TeamChat;
use App\Modules\Platform\Data\ChatMessage;
use Illuminate\Support\Facades\Log;

/** For the demo and for trying things out: the message goes to the log, nowhere else. */
final readonly class DemoChat implements TeamChat
{
    public const string KEY = 'demo';

    public function post(ChatMessage $message): bool
    {
        Log::info('Team chat (demo): '.$message->label.': '.$message->title);

        return true;
    }
}
