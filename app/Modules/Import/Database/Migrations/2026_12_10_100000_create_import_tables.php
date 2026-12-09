<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The WordPress importer (PLAN › Import). An import reads its source into
 * import_items first (one row per author, term, attachment, post or page),
 * then turns them into Newsforge records in small batches. import_records
 * remembers what each source item became, per site, so running an import of
 * the same site again adds only what is new.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imports', function (Blueprint $table): void {
            $table->id();
            $table->string('source', 8); // wxr, rest
            $table->string('site', 300)->nullable(); // the WordPress site's address, once known
            $table->string('file', 300)->nullable(); // the uploaded export, on the local disk, until the import ends
            $table->string('locale', 8);
            $table->jsonb('options');
            $table->string('status', 12)->index(); // queued, running, done, failed, cancelled
            $table->string('stage', 12); // read, terms, content, done
            $table->jsonb('cursor')->nullable();
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('processed')->default(0);
            $table->jsonb('counts');
            $table->jsonb('warnings');
            $table->text('error')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('finished_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('import_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('import_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 12); // author, category, tag, attachment, post, page
            $table->string('source_id', 64);
            $table->jsonb('payload');
            $table->timestampTz('done_at')->nullable();

            $table->unique(['import_id', 'kind', 'source_id']);
            $table->index(['import_id', 'kind', 'done_at']);
        });

        Schema::create('import_records', function (Blueprint $table): void {
            $table->id();
            $table->string('site', 300);
            $table->string('kind', 12); // author, category, attachment, post, page, comment
            $table->string('source_id', 64);
            $table->unsignedBigInteger('target_id');
            $table->timestampTz('created_at')->nullable();

            $table->unique(['site', 'kind', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_records');
        Schema::dropIfExists('import_items');
        Schema::dropIfExists('imports');
    }
};
