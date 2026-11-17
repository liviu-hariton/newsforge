<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notices about comments (DSA Art. 16), from anyone, signed in or not: the
 * reason, the explanation, the notifier's name and e-mail (to tell them the
 * decision), and the good-faith statement. Kept with the decision for the
 * transparency report.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comment_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('comment_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('reader_id')->nullable()->index();
            $table->text('name');
            $table->text('email');
            $table->string('category', 40);
            $table->text('explanation');
            $table->boolean('claims_illegal')->default(false);
            $table->string('status', 12)->default('open')->index(); // open, actioned, dismissed
            $table->text('decision_note')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('decided_at')->nullable();
            $table->timestampTz('notified_at')->nullable();
            $table->string('locale', 8)->default('ro');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comment_reports');
    }
};
