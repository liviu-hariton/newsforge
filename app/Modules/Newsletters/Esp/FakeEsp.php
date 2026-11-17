<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Esp;

use App\Modules\Newsletters\Contracts\EmailServiceProvider;
use App\Modules\Newsletters\Data\OutgoingEmail;
use App\Modules\Newsletters\Data\SendResult;

/** For tests: keeps what would have been sent; addresses listed in $failFor fail. */
final class FakeEsp implements EmailServiceProvider
{
    /** @var list<OutgoingEmail> */
    public array $sent = [];

    /** @param list<string> $failFor */
    public function __construct(public array $failFor = []) {}

    /** @param list<string> $failFor */
    public static function swap(array $failFor = []): self
    {
        $fake = new self($failFor);
        app()->instance(EmailServiceProvider::class, $fake);

        return $fake;
    }

    public function send(array $emails): array
    {
        $results = [];

        foreach ($emails as $email) {
            if (in_array($email->to, $this->failFor, true)) {
                $results[] = new SendResult(false, null, 'refused');

                continue;
            }

            $this->sent[] = $email;
            $results[] = new SendResult(true, 'fake-'.count($this->sent));
        }

        return $results;
    }

    /** @return list<OutgoingEmail> */
    public function to(string $address): array
    {
        return array_values(array_filter($this->sent, static fn (OutgoingEmail $email): bool => $email->to === $address));
    }
}
