<?php

declare(strict_types=1);

namespace App\Modules\Membership\Support;

use App\Modules\Membership\Contracts\Invoiceables;
use App\Modules\Membership\Data\InvoiceSubject;
use Closure;

final class InvoiceableRegistry implements Invoiceables
{
    /** @var array<string, Closure(int): ?InvoiceSubject> */
    private array $types = [];

    public function register(string $payableType, Closure $describe): void
    {
        $this->types[$payableType] = $describe;
    }

    public function has(string $payableType): bool
    {
        return isset($this->types[$payableType]);
    }

    public function describe(string $payableType, int $payableId): ?InvoiceSubject
    {
        return isset($this->types[$payableType]) ? ($this->types[$payableType])($payableId) : null;
    }
}
