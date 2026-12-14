<?php

declare(strict_types=1);

namespace App\Modules\Platform\Chat;

use App\Modules\Platform\Contracts\TeamChat;
use App\Modules\Platform\Data\ChatMessage;

/** For tests: keeps what was posted. */
final class FakeChat implements TeamChat
{
    public const string KEY = 'fake';

    /** @var list<ChatMessage> */
    public static array $posted = [];

    public function post(ChatMessage $message): bool
    {
        self::$posted[] = $message;

        return true;
    }
}
