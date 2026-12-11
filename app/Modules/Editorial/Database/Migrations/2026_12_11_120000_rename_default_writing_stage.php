<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The standard workflow's first stage was "Depus" / "Filed", which read as
 * handed in while the reporter was still writing. It is now "Redactare" /
 * "Writing", like its stage type. A stage the newsroom has renamed keeps its name.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->rename(['ro' => 'Depus', 'en' => 'Filed'], ['ro' => 'Redactare', 'en' => 'Writing']);
    }

    public function down(): void
    {
        $this->rename(['ro' => 'Redactare', 'en' => 'Writing'], ['ro' => 'Depus', 'en' => 'Filed']);
    }

    /**
     * @param  array{ro: string, en: string}  $from
     * @param  array{ro: string, en: string}  $to
     */
    private function rename(array $from, array $to): void
    {
        DB::table('workflow_stages')
            ->where('kind', 'writing')
            ->whereRaw('name = ?::jsonb', [json_encode($from)])
            ->update(['name' => json_encode($to), 'updated_at' => now()]);
    }
};
