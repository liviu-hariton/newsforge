<?php

declare(strict_types=1);

namespace App\Modules\Membership\Contracts;

use App\Modules\Membership\Data\InvoiceSubject;
use Closure;

/**
 * What else, besides memberships, is invoiced when it is paid: a module that
 * asks for payments (a paid listing) registers its payable type and says
 * what the invoice is for and who it is made out to.
 */
interface Invoiceables
{
    /** @param Closure(int): ?InvoiceSubject $describe receives the payable id */
    public function register(string $payableType, Closure $describe): void;

    public function has(string $payableType): bool;

    public function describe(string $payableType, int $payableId): ?InvoiceSubject;
}
