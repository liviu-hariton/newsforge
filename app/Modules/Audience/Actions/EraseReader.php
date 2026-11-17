<?php

declare(strict_types=1);

namespace App\Modules\Audience\Actions;

use App\Modules\Audience\Data\ReaderDeleted;
use App\Modules\Audience\Models\Reader;

/** Erases a reader's account and what it keeps (GDPR Art. 17); other modules follow ReaderDeleted. */
final readonly class EraseReader
{
    public function handle(Reader $reader): void
    {
        $id = $reader->id;
        $email = $reader->email;
        $verified = $reader->email_verified_at !== null;
        $reader->delete();
        event(new ReaderDeleted($id, $email, $verified));
    }
}
