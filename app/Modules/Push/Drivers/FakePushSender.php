<?php

declare(strict_types=1);

namespace App\Modules\Push\Drivers;

use App\Modules\Push\Contracts\PushSender;
use App\Modules\Push\Data\PushMessage;

/** For tests: keeps what was sent to whom, and reports the endpoints it is told are gone. */
final class FakePushSender implements PushSender
{
    public const string KEY = 'fake';

    /** @var list<array{message: PushMessage, ids: list<int>}> */
    public static array $sent = [];

    /** @var list<string> */
    public static array $gone = [];

    public static function reset(): void
    {
        self::$sent = [];
        self::$gone = [];
    }

    public function send(array $targets, PushMessage $message): array
    {
        $ids = [];
        $gone = [];

        foreach ($targets as $target) {
            $ids[] = $target->id;

            if (in_array($target->endpoint, self::$gone, true)) {
                $gone[] = $target->id;
            }
        }

        self::$sent[] = ['message' => $message, 'ids' => $ids];

        return $gone;
    }
}
