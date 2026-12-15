<?php

declare(strict_types=1);

namespace App\Modules\Submissions\Settings;

use Spatie\LaravelSettings\Settings;

/** Whether signed-in readers can send the newsroom photos and video. */
final class SubmissionSettings extends Settings
{
    public bool $enabled = true;

    public static function group(): string
    {
        return 'submissions';
    }
}
