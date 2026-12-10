<?php

declare(strict_types=1);

namespace App\Modules\Platform\Editions;

use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Platform\Data\NewsroomIdentity;
use App\Modules\Platform\Settings\NewsroomSettings;
use Illuminate\Contracts\Filesystem\Factory as Storage;

final readonly class SettingsNewsroom implements Newsroom
{
    public function __construct(private NewsroomSettings $settings, private Storage $storage, private Editions $editions) {}

    public function identity(?string $locale = null): NewsroomIdentity
    {
        $s = $this->settings;
        $taglines = array_filter($s->tagline, static fn (mixed $text): bool => is_string($text) && trim($text) !== '');

        return new NewsroomIdentity(
            name: $s->name,
            tagline: $taglines[$locale ?? $this->editions->current()] ?? $taglines[$this->editions->default()] ?? null,
            legalName: $s->legal_name,
            email: $s->email,
            phone: $s->phone,
            address: $s->address,
            foundingYear: $s->founding_year,
            logoUrl: $s->logo_path === null ? null : $this->storage->disk('public')->url($s->logo_path),
            logoDarkUrl: $s->logo_path === null || $s->logo_dark_path === null ? null : $this->storage->disk('public')->url($s->logo_dark_path),
            profiles: $s->profiles,
            showPoweredBy: $s->show_powered_by,
        );
    }
}
