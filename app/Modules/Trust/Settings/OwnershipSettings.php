<?php

declare(strict_types=1);

namespace App\Modules\Trust\Settings;

use Spatie\LaravelSettings\Settings;

/** The parts of the ownership disclosure that are not lists: registration and the review date. */
final class OwnershipSettings extends Settings
{
    /** Trade register number, e.g. J40/1234/2020. */
    public ?string $registration_number = null;

    /** Fiscal or VAT code. */
    public ?string $tax_id = null;

    /** Where readers can check the register entry (a public registry page or a PDF extract). */
    public ?string $registry_url = null;

    /** When the newsroom last confirmed the disclosure is current (Y-m-d). */
    public ?string $reviewed_on = null;

    public static function group(): string
    {
        return 'ownership';
    }
}
