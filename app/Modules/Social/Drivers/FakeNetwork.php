<?php

declare(strict_types=1);

namespace App\Modules\Social\Drivers;

use App\Modules\Social\Contracts\SocialNetwork;
use App\Modules\Social\Data\SocialMessage;
use App\Modules\Social\Data\SocialReceipt;
use RuntimeException;

/** For tests: keeps what was posted and deleted, and refuses once when told to. */
final class FakeNetwork implements SocialNetwork
{
    public const string KEY = 'fake';

    /** @var list<SocialMessage> */
    public static array $posted = [];

    /** @var list<string> */
    public static array $deleted = [];

    public static ?string $refuse = null;

    /** The address the network answers with (null: its usual one). */
    public static ?string $url = null;

    public function post(SocialMessage $message): SocialReceipt
    {
        if (self::$refuse !== null) {
            $reason = self::$refuse;
            self::$refuse = null;

            throw new RuntimeException($reason);
        }

        self::$posted[] = $message;

        return new SocialReceipt('fake-'.count(self::$posted), self::$url ?? 'https://social.example/fake-'.count(self::$posted));
    }

    public function delete(string $remoteId): void
    {
        self::$deleted[] = $remoteId;
    }
}
