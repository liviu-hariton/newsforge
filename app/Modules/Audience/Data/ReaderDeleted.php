<?php

declare(strict_types=1);

namespace App\Modules\Audience\Data;

/**
 * A reader's account was erased (GDPR Art. 17). Modules holding their data
 * remove or anonymise it; invoices the law requires are kept without the
 * account behind them.
 */
final readonly class ReaderDeleted
{
    public function __construct(public int $readerId, public string $email) {}
}
