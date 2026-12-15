<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Settings;

use Spatie\LaravelSettings\Settings;

/** Where readers can send the newsroom questions. */
final class QuestionSettings extends Settings
{
    /** Whether the public question page exists. */
    public bool $enabled = true;

    /** Whether stories end with a short "what do you want to know?" form. */
    public bool $on_stories = true;

    public static function group(): string
    {
        return 'questions';
    }
}
