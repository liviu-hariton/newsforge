<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Desks and their workflows (PLAN › Editorial workflow). The stages are
 * data, not code: a newsroom adds a legal check or a copy desk without a
 * release. A story's stage, its sign-offs, every move between stages and
 * the editors' notes live here; the story itself stays in Content.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflows', function (Blueprint $table): void {
            $table->id();
            $table->jsonb('name');
            $table->timestampsTz();
        });

        Schema::create('workflow_stages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workflow_id')->constrained()->cascadeOnDelete();
            $table->jsonb('name');
            $table->string('kind', 16); // writing, editing, signoff, ready
            $table->jsonb('entry_role_ids')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestampsTz();
        });

        Schema::create('desks', function (Blueprint $table): void {
            $table->id();
            $table->jsonb('name');
            $table->jsonb('description')->nullable();
            $table->foreignId('workflow_id')->constrained()->restrictOnDelete();
            $table->boolean('enforce_signoff')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestampsTz();
        });

        Schema::create('desk_user', function (Blueprint $table): void {
            $table->foreignId('desk_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_editor')->default(false);
            $table->primary(['desk_id', 'user_id']);
        });

        Schema::create('desk_checks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('desk_id')->constrained()->cascadeOnDelete();
            $table->jsonb('label');
            $table->jsonb('role_ids')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestampsTz();
        });

        Schema::create('story_workflow', function (Blueprint $table): void {
            $table->foreignId('article_id')->primary()->constrained()->cascadeOnDelete();
            $table->foreignId('desk_id')->constrained()->restrictOnDelete();
            $table->foreignId('stage_id')->constrained('workflow_stages')->restrictOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['desk_id', 'stage_id']);
        });

        Schema::create('story_signoffs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('check_id')->constrained('desk_checks')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestampTz('created_at');

            $table->unique(['article_id', 'check_id']);
        });

        Schema::create('story_transitions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_stage_id')->nullable()->constrained('workflow_stages')->nullOnDelete();
            $table->foreignId('to_stage_id')->nullable()->constrained('workflow_stages')->nullOnDelete();
            $table->string('event', 24)->default('moved'); // moved, signed, unsigned, desk, override
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestampTz('created_at');

            $table->index(['article_id', 'created_at']);
        });

        Schema::create('editorial_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestampTz('resolved_at')->nullable();
            $table->timestampsTz();

            $table->index(['article_id', 'created_at']);
        });

        // The default workflow and desk, so a new newsroom works before anyone configures it.
        // Sign-off is not enforced until the newsroom switches it on (one editor could not sign their own stories).
        $now = now();
        $workflow = DB::table('workflows')->insertGetId(['name' => json_encode(['ro' => 'Flux standard', 'en' => 'Standard workflow']), 'created_at' => $now, 'updated_at' => $now]);
        $stages = [
            ['ro' => 'Redactare', 'en' => 'Writing', 'kind' => 'writing'],
            ['ro' => 'Editare', 'en' => 'Editing', 'kind' => 'editing'],
            ['ro' => 'Aprobare', 'en' => 'Sign-off', 'kind' => 'signoff'],
            ['ro' => 'Gata', 'en' => 'Ready', 'kind' => 'ready'],
        ];

        foreach ($stages as $position => $stage) {
            DB::table('workflow_stages')->insert(['workflow_id' => $workflow, 'name' => json_encode(['ro' => $stage['ro'], 'en' => $stage['en']]), 'kind' => $stage['kind'], 'position' => $position, 'created_at' => $now, 'updated_at' => $now]);
        }

        $desk = DB::table('desks')->insertGetId(['name' => json_encode(['ro' => 'Redacția', 'en' => 'Newsroom']), 'workflow_id' => $workflow, 'enforce_signoff' => false, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('desk_checks')->insert(['desk_id' => $desk, 'label' => json_encode(['ro' => 'Aprobat de editorul secției', 'en' => 'Approved by the desk editor']), 'position' => 0, 'created_at' => $now, 'updated_at' => $now]);
    }

    public function down(): void
    {
        foreach (['editorial_notes', 'story_transitions', 'story_signoffs', 'story_workflow', 'desk_checks', 'desk_user', 'desks', 'workflow_stages', 'workflows'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
