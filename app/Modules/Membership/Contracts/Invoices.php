<?php

declare(strict_types=1);

namespace App\Modules\Membership\Contracts;

use App\Modules\Membership\Data\InvoiceFile;
use App\Modules\Membership\Data\InvoiceView;

/**
 * The invoices issued for what another module was paid for, for payers
 * without an account to find them in. The caller has proved who asks, and
 * names only what is theirs.
 */
interface Invoices
{
    /**
     * @param  list<int>  $payableIds
     * @return list<InvoiceView> newest first
     */
    public function issuedFor(string $payableType, array $payableIds): array;

    /**
     * The PDF of one of those invoices; null when it is not for any of them.
     *
     * @param  list<int>  $payableIds
     */
    public function file(int $invoiceId, string $payableType, array $payableIds): ?InvoiceFile;
}
