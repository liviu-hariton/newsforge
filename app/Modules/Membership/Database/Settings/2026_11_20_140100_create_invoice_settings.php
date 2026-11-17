<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('invoicing.vat_percent', '21');
        $this->migrator->add('invoicing.line', 'Abonament :plan');
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('invoicing.vat_percent');
        $this->migrator->deleteIfExists('invoicing.line');
    }
};
