<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * scheduled_tasks: a built-in task's changes (a row exists only while it
 * differs from its default), or a task defined in the admin.
 * scheduled_task_runs: every run, scheduled or started by hand.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheduled_tasks', static function (Blueprint $table): void {
            $table->id();
            $table->string('type', 10);
            $table->string('task_key', 120)->nullable()->unique();
            $table->string('name', 150)->nullable();
            $table->text('command')->nullable();
            $table->string('cron_expression', 100);
            $table->string('timezone', 64)->nullable();
            $table->unsignedSmallInteger('timeout_seconds')->default(300);
            $table->boolean('is_enabled')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE scheduled_tasks ADD CONSTRAINT scheduled_tasks_type_check CHECK (type IN ('builtin', 'artisan', 'shell'))");
        DB::statement("ALTER TABLE scheduled_tasks ADD CONSTRAINT scheduled_tasks_shape_check CHECK (
            (type = 'builtin' AND task_key IS NOT NULL AND command IS NULL)
            OR (type <> 'builtin' AND task_key IS NULL AND command IS NOT NULL AND name IS NOT NULL))");

        Schema::create('scheduled_task_runs', static function (Blueprint $table): void {
            $table->id();
            $table->string('command', 150);
            $table->string('trigger', 10)->default('schedule');
            $table->timestampTz('started_at');
            $table->timestampTz('finished_at')->nullable();
            $table->boolean('ok')->nullable();
            $table->integer('duration_ms')->nullable();
            $table->text('output')->nullable();
            $table->index(['command', 'started_at']);
        });

        DB::statement("ALTER TABLE scheduled_task_runs ADD CONSTRAINT scheduled_task_runs_trigger_check CHECK (trigger IN ('schedule', 'manual'))");
    }
};
