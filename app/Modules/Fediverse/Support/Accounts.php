<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Support;

use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Fediverse\Settings\FediverseSettings;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\Newsroom;

/**
 * One fediverse account per edition: @news@host for the main edition, @news_en@host (and so on) for the others. What
 * other servers read about them: the account, its posts (headline, standfirst and link; never the text), and how they
 * are signed.
 */
final readonly class Accounts
{
    public const string USERNAME = 'news';

    public const string PUBLIC = 'https://www.w3.org/ns/activitystreams#Public';

    public function __construct(
        private Editions $editions,
        private Newsroom $newsroom,
        private Keys $keys,
    ) {}

    /** Read when asked, not kept: a controller instance can outlive the request that switched it. */
    public function enabled(): bool
    {
        return resolve(FediverseSettings::class)->enabled;
    }

    public function username(string $locale): string
    {
        return $locale === $this->editions->default() ? self::USERNAME : self::USERNAME.'_'.$locale;
    }

    /** The edition an account name stands for, when it is one of ours and its edition is on. */
    public function locale(string $username): ?string
    {
        foreach ($this->editions->enabled() as $locale) {
            if ($this->username($locale) === mb_strtolower($username)) {
                return $locale;
            }
        }

        return null;
    }

    public function host(): string
    {
        $host = parse_url(config()->string('app.url'), PHP_URL_HOST);

        return is_string($host) ? $host : '';
    }

    public function handle(string $locale): string
    {
        return '@'.$this->username($locale).'@'.$this->host();
    }

    public function actorId(string $locale): string
    {
        return route('fediverse.actor', $this->username($locale));
    }

    public function keyId(string $locale): string
    {
        return $this->actorId($locale).'#main-key';
    }

    public function noteId(int $articleId): string
    {
        return route('fediverse.note', $articleId);
    }

    /** @return array<string, mixed> */
    public function actor(string $locale): array
    {
        $identity = $this->newsroom->identity($locale);
        $id = $this->actorId($locale);
        $home = url($this->editions->prefix($locale) ?: '/');
        $actor = [
            '@context' => ['https://www.w3.org/ns/activitystreams', 'https://w3id.org/security/v1'],
            'id' => $id,
            'type' => 'Organization',
            'preferredUsername' => $this->username($locale),
            'name' => $identity->name,
            'summary' => $identity->tagline !== null ? '<p>'.e($identity->tagline).'</p>' : '',
            'url' => $home,
            'inbox' => route('fediverse.inbox', $this->username($locale)),
            'outbox' => route('fediverse.outbox', $this->username($locale)),
            'followers' => route('fediverse.followers', $this->username($locale)),
            'endpoints' => ['sharedInbox' => route('fediverse.shared-inbox')],
            'manuallyApprovesFollowers' => false,
            'discoverable' => true,
            'indexable' => true,
            'publicKey' => ['id' => $this->keyId($locale), 'owner' => $id, 'publicKeyPem' => $this->keys->publicPem()],
        ];

        if ($identity->logoUrl !== null) {
            $actor['icon'] = ['type' => 'Image', 'url' => $identity->logoUrl];
        }

        return $actor;
    }

    /**
     * A story as a post: what its teaser shows anyway (headline, standfirst, link), never the text; members-only
     * stories the same, the paywall stays on the site.
     *
     * @return array<string, mixed>
     */
    public function note(ArticleSummary $article): array
    {
        $content = '<p><strong>'.e($article->headline).'</strong></p>'
            .($article->standfirst !== null && $article->standfirst !== '' ? '<p>'.e($article->standfirst).'</p>' : '')
            .'<p><a href="'.e($article->url).'">'.e($article->url).'</a></p>';

        return [
            'id' => $this->noteId($article->id),
            'type' => 'Note',
            'attributedTo' => $this->actorId($article->locale),
            'to' => [self::PUBLIC],
            'cc' => [route('fediverse.followers', $this->username($article->locale))],
            'published' => $article->publishedAt->utc()->format('Y-m-d\TH:i:s\Z'),
            'url' => $article->url,
            'content' => $content,
            'contentMap' => [$article->locale => $content],
            'sensitive' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function create(ArticleSummary $article): array
    {
        $note = $this->note($article);

        return [
            '@context' => 'https://www.w3.org/ns/activitystreams',
            'id' => $this->noteId($article->id).'#create',
            'type' => 'Create',
            'actor' => $this->actorId($article->locale),
            'published' => $note['published'],
            'to' => $note['to'],
            'cc' => $note['cc'],
            'object' => $note,
        ];
    }

    /** @return array<string, mixed> */
    public function delete(int $articleId, string $locale): array
    {
        return [
            '@context' => 'https://www.w3.org/ns/activitystreams',
            'id' => $this->noteId($articleId).'#delete',
            'type' => 'Delete',
            'actor' => $this->actorId($locale),
            'to' => [self::PUBLIC],
            'object' => ['id' => $this->noteId($articleId), 'type' => 'Tombstone'],
        ];
    }

    /**
     * @param  array<string, mixed>  $follow  the Follow as received
     * @return array<string, mixed>
     */
    public function accept(string $locale, array $follow): array
    {
        return [
            '@context' => 'https://www.w3.org/ns/activitystreams',
            'id' => $this->actorId($locale).'#accepts/'.hash('sha256', json_encode($follow) ?: ''),
            'type' => 'Accept',
            'actor' => $this->actorId($locale),
            'object' => $follow,
        ];
    }
}
