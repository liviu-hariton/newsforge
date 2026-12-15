<?php

declare(strict_types=1);

namespace App\Modules\Podcasts\Actions;

use App\Models\User;
use App\Modules\Podcasts\Models\Episode;
use App\Modules\Podcasts\Models\Podcast;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Adds or changes an episode. The audio goes to the private disk under a
 * random name, and is served only once the episode's time has come.
 */
final readonly class SaveEpisode
{
    public const string DISK = 'local';

    /**
     * @param  array{title: string, description: string, duration_seconds: int|null, season: int|null, number: int|null, episode_type: string, explicit: bool, article_id: int|null, published_at: CarbonImmutable|null}  $data
     */
    public function handle(Podcast $podcast, ?Episode $episode, array $data, ?UploadedFile $audio, User $user): Episode
    {
        $episode ??= new Episode(['podcast_id' => $podcast->id, 'guid' => (string) Str::uuid(), 'created_by' => $user->id]);
        $old = $episode->exists && $audio instanceof UploadedFile ? $episode->audio_path : null;

        if ($audio instanceof UploadedFile) {
            $mime = (string) $audio->getMimeType();
            $path = $audio->storeAs('podcasts/'.$podcast->id, Str::random(40).'.'.(Episode::AUDIO[$mime] ?? 'mp3'), self::DISK);
            $episode->fill(['audio_path' => (string) $path, 'audio_mime' => $mime, 'audio_bytes' => (int) $audio->getSize()]);
        }

        $episode->fill($data)->save();

        if ($old !== null) {
            Storage::disk(self::DISK)->delete($old);
        }

        activity('podcasts')->causedBy($user)->performedOn($episode)->log($episode->wasRecentlyCreated ? 'episode added' : 'episode changed');

        return $episode;
    }
}
