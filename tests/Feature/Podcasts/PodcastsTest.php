<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Podcasts\Http\Controllers\Admin\EpisodeController;
use App\Modules\Podcasts\Models\Episode;
use App\Modules\Podcasts\Models\Podcast;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
});

/** A show made through the admin, with a cover. */
function podcastShow(): Podcast
{
    test()->actingAs(adminUser(SystemRole::DeskEditor))->post(route('admin.podcasts.store'), [
        'title' => 'Ora de știri',
        'description' => "Știrile zilei, în 15 minute.\n\nÎn fiecare dimineață.",
        'author' => 'Redacția',
        'owner_email' => 'podcast@example.test',
        'language' => 'ro',
        'category' => 'News > Daily News',
        'type' => 'episodic',
        'cover' => UploadedFile::fake()->image('cover.jpg', 1400, 1400),
    ])->assertRedirect();

    return Podcast::query()->sole();
}

it('publishes episodes in a feed the podcast apps accept, and only from their time', function (): void {
    $podcast = podcastShow();
    expect($podcast->slug)->toBe('ora-de-stiri')->and($podcast->cover_path)->not->toBeNull();
    $editor = adminUser(SystemRole::DeskEditor);

    $this->actingAs($editor)->post(route('admin.podcasts.episodes.store', $podcast), [
        'title' => 'Bugetul pe 2027 & ce urmează',
        'description' => 'Ce conține bugetul.',
        'audio' => UploadedFile::fake()->createWithContent('ep1.mp3', str_repeat("\xFF\xFB\x90\x00", 2500)),
        'duration' => '12:34',
        'season' => 1,
        'number' => 1,
        'episode_type' => 'full',
        'published_at' => now()->subHour()->timezone(config('app.timezone'))->format('Y-m-d\TH:i'),
    ])->assertRedirect()->assertSessionHasNoErrors();
    $this->actingAs($editor)->post(route('admin.podcasts.episodes.store', $podcast), [
        'title' => 'Episodul de mâine',
        'description' => 'Încă nu.',
        'audio' => UploadedFile::fake()->createWithContent('ep2.mp3', str_repeat("\xFF\xFB\x90\x00", 100)),
        'episode_type' => 'full',
        'published_at' => now()->addDay()->timezone(config('app.timezone'))->format('Y-m-d\TH:i'),
    ])->assertRedirect();

    [$live, $later] = [Episode::query()->where('number', 1)->sole(), Episode::query()->whereNull('number')->sole()];
    expect($live->duration_seconds)->toBe(754)->and($live->audio_bytes)->toBe(10000)->and($live->audio_mime)->toBe('audio/mpeg');

    $xml = $this->get(route('podcasts.feed', ['slug' => 'ora-de-stiri']))->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')->getContent();
    $feed = simplexml_load_string((string) $xml);
    $itunes = $feed->channel->children('http://www.itunes.com/dtds/podcast-1.0.dtd');
    $item = $feed->channel->item[0];
    expect(count($feed->channel->item))->toBe(1)
        ->and((string) $item->title)->toBe('Bugetul pe 2027 & ce urmează')
        ->and((string) $item->enclosure['url'])->toBe($live->audioUrl())
        ->and((string) $item->enclosure['length'])->toBe('10000')
        ->and((string) $item->enclosure['type'])->toBe('audio/mpeg')
        ->and((string) $item->guid)->toBe($live->guid)
        ->and((string) $item->children('http://www.itunes.com/dtds/podcast-1.0.dtd')->duration)->toBe('754')
        ->and((string) $itunes->category->attributes()->text)->toBe('News')
        ->and((string) $itunes->category->children('http://www.itunes.com/dtds/podcast-1.0.dtd')->category->attributes()->text)->toBe('Daily News')
        ->and((string) $itunes->owner->email)->toBe('podcast@example.test')
        ->and((string) $itunes->image->attributes()->href)->toBe($podcast->coverUrl())
        ->and((string) $feed->channel->children('https://podcastindex.org/namespace/1.0')->guid)->toMatch('/^[0-9a-f-]{36}$/');

    // The audio answers with byte ranges for the live episode only.
    $this->get($live->audioUrl(), ['Range' => 'bytes=0-99'])->assertStatus(206)->assertHeader('Content-Length', '100');
    $this->get($later->audioUrl())->assertNotFound();
    $this->get($later->url())->assertNotFound();

    $this->get($podcast->url())->assertOk()->assertSee('Bugetul pe 2027 &amp; ce urmează', false)->assertDontSee('Episodul de mâine')->assertSee('"@type":"PodcastSeries"', false);
    $this->get($live->url())->assertOk()->assertSee('"@type":"PodcastEpisode"', false)->assertSee('PT754S');
    $this->get(url('podcast/ora-de-stiri/'.$live->id))->assertRedirect($live->url());
    $this->get(route('podcasts.index'))->assertOk()->assertSee('Ora de știri');
    $this->get(url('sitemaps/podcasts-ro-1.xml'))->assertOk()->assertSee($live->url(), false)->assertDontSee($later->url(), false);
});

it('keeps podcasts to podcasts.manage and checks the files', function (): void {
    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.podcasts.index'))->assertForbidden();
    $editor = adminUser(SystemRole::DeskEditor);
    $this->actingAs($editor)->post(route('admin.podcasts.store'), ['title' => 'X', 'description' => 'Y', 'author' => 'Z', 'language' => 'ro', 'category' => 'News', 'type' => 'episodic', 'cover' => UploadedFile::fake()->image('c.jpg', 800, 800)])->assertSessionHasErrors('cover');

    $podcast = podcastShow();
    $this->actingAs($editor)->post(route('admin.podcasts.episodes.store', $podcast), ['title' => 'E', 'description' => 'D', 'episode_type' => 'full', 'audio' => UploadedFile::fake()->create('x.exe', 10, 'application/x-msdownload')])->assertSessionHasErrors('audio');
    $this->actingAs($editor)->post(route('admin.podcasts.episodes.store', $podcast), ['title' => 'E', 'description' => 'D', 'episode_type' => 'full', 'article_id' => 999999, 'audio' => UploadedFile::fake()->createWithContent('a.mp3', str_repeat("\xFF\xFB\x90\x00", 10))])->assertSessionHasErrors('article_id');

    // A draft: not in the feed, but the newsroom can listen to it.
    $this->actingAs($editor)->post(route('admin.podcasts.episodes.store', $podcast), ['title' => 'Ciornă', 'description' => 'D', 'episode_type' => 'full', 'published_at' => '', 'audio' => UploadedFile::fake()->createWithContent('a.mp3', str_repeat("\xFF\xFB\x90\x00", 10))])->assertSessionHasNoErrors();
    $draft = Episode::query()->sole();
    expect($draft->published_at)->toBeNull();
    $this->get(route('podcasts.feed', ['slug' => $podcast->slug]))->assertDontSee('Ciornă');
    $this->actingAs($editor)->get(route('admin.podcasts.episodes.audio', [$podcast, $draft]))->assertOk();
    $this->actingAs($editor)->get(route('admin.podcasts.edit', $podcast))->assertOk()->assertSee('Ciornă');

    $this->actingAs($editor)->delete(route('admin.podcasts.episodes.destroy', [$podcast, $draft]))->assertRedirect();
    Storage::disk('local')->assertMissing($draft->audio_path);
});

it('reads lengths as the form gives them', function (string $value, ?int $seconds): void {
    expect(EpisodeController::seconds($value))->toBe($seconds);
})->with([['1:02:03', 3723], ['42:10', 2530], ['95', 95], ['', null], ['0:00', null]]);
