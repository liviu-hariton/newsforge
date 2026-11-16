<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marks the roles every newsroom starts with (App\Enums\SystemRole). A system
 * role cannot be deleted; its name is translated from the key.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', static function (Blueprint $table): void {
            $table->string('system_key')->nullable()->unique()->after('guard_name');
        });
    }
};
