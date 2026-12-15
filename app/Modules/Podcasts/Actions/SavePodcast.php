<?php

declare(strict_types=1);

namespace App\Modules\Podcasts\Actions;

use App\Models\User;
use App\Modules\Podcasts\Models\Podcast;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Adds or changes a show; the cover goes to the public disk under a random name. */
final readonly class SavePodcast
{
    /** @param  array{slug: string, title: string, description: string, author: string, owner_email: string|null, language: string, category: string, explicit: bool, type: string, is_active: bool}  $data */
    public function handle(?Podcast $podcast, array $data, ?UploadedFile $cover, User $user): Podcast
    {
        $podcast ??= new Podcast;
        $old = $podcast->exists && $cover instanceof UploadedFile ? $podcast->cover_path : null;

        if ($cover instanceof UploadedFile) {
            $data['cover_path'] = (string) $cover->storeAs('podcasts', Str::random(32).'.'.($cover->getMimeType() === 'image/png' ? 'png' : 'jpg'), 'public');
        }

        $podcast->fill($data)->save();

        if ($old !== null) {
            Storage::disk('public')->delete($old);
        }

        activity('podcasts')->causedBy($user)->performedOn($podcast)->log($podcast->wasRecentlyCreated ? 'podcast added' : 'podcast changed');

        return $podcast;
    }
}
