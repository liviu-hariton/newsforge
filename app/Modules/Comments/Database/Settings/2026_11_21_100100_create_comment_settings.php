<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('comments.enabled', true);
        $this->migrator->add('comments.who', 'readers');
        $this->migrator->add('comments.premoderation', 'new_readers');
        $this->migrator->add('comments.new_reader_comments', 3);
        $this->migrator->add('comments.banned_words', '');
        $this->migrator->add('comments.suspect_words', '');
        $this->migrator->add('comments.offender_rate', 30);
        $this->migrator->add('comments.offender_minimum', 5);
        $this->migrator->add('comments.edit_minutes', 15);
        $this->migrator->add('comments.max_length', 1500);
        $this->migrator->add('comments.notice');
    }

    public function down(): void
    {
        foreach (['enabled', 'who', 'premoderation', 'new_reader_comments', 'banned_words', 'suspect_words', 'offender_rate', 'offender_minimum', 'edit_minutes', 'max_length', 'notice'] as $key) {
            $this->migrator->deleteIfExists('comments.'.$key);
        }
    }
};
