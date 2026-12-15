<?php

declare(strict_types=1);

namespace App\Modules;

use App\Modules\Ads\AdsServiceProvider;
use App\Modules\Ai\AiServiceProvider;
use App\Modules\Analytics\AnalyticsServiceProvider;
use App\Modules\Api\ApiServiceProvider;
use App\Modules\Audience\AudienceServiceProvider;
use App\Modules\Comments\CommentsServiceProvider;
use App\Modules\Contacts\ContactsServiceProvider;
use App\Modules\Content\ContentServiceProvider;
use App\Modules\Distribution\DistributionServiceProvider;
use App\Modules\Editorial\EditorialServiceProvider;
use App\Modules\Engagement\EngagementServiceProvider;
use App\Modules\Fediverse\FediverseServiceProvider;
use App\Modules\Fronts\FrontsServiceProvider;
use App\Modules\Import\ImportServiceProvider;
use App\Modules\Listings\ListingsServiceProvider;
use App\Modules\Live\LiveServiceProvider;
use App\Modules\Media\MediaServiceProvider;
use App\Modules\Membership\MembershipServiceProvider;
use App\Modules\Newsletters\NewslettersServiceProvider;
use App\Modules\Planning\PlanningServiceProvider;
use App\Modules\Platform\PlatformServiceProvider;
use App\Modules\Podcasts\PodcastsServiceProvider;
use App\Modules\Push\PushServiceProvider;
use App\Modules\Search\SearchServiceProvider;
use App\Modules\Social\SocialServiceProvider;
use App\Modules\Storylines\StorylinesServiceProvider;
use App\Modules\Submissions\SubmissionsServiceProvider;
use App\Modules\Taxonomy\TaxonomyServiceProvider;
use App\Modules\Tips\TipsServiceProvider;
use App\Modules\Transcripts\TranscriptsServiceProvider;
use App\Modules\Trust\TrustServiceProvider;
use App\Modules\Wire\WireServiceProvider;

/**
 * The modules that make up Newsforge (PLAN › Architecture). Adding a module
 * means creating app/Modules/<Name> with a <Name>ServiceProvider, Contracts/
 * and Data/, and listing its provider here.
 */
final class Modules
{
    /** @var list<class-string<ModuleServiceProvider>> */
    public const array PROVIDERS = [
        AdsServiceProvider::class,
        AiServiceProvider::class,
        AnalyticsServiceProvider::class,
        ApiServiceProvider::class,
        AudienceServiceProvider::class,
        CommentsServiceProvider::class,
        ContactsServiceProvider::class,
        ContentServiceProvider::class,
        DistributionServiceProvider::class,
        EditorialServiceProvider::class,
        EngagementServiceProvider::class,
        FrontsServiceProvider::class,
        ImportServiceProvider::class,
        ListingsServiceProvider::class,
        LiveServiceProvider::class,
        MediaServiceProvider::class,
        MembershipServiceProvider::class,
        NewslettersServiceProvider::class,
        PlanningServiceProvider::class,
        PlatformServiceProvider::class,
        PodcastsServiceProvider::class,
        SubmissionsServiceProvider::class,
        StorylinesServiceProvider::class,
        PushServiceProvider::class,
        FediverseServiceProvider::class,
        SocialServiceProvider::class,
        SearchServiceProvider::class,
        TaxonomyServiceProvider::class,
        TipsServiceProvider::class,
        TranscriptsServiceProvider::class,
        TrustServiceProvider::class,
        WireServiceProvider::class,
    ];

    /**
     * Module names, e.g. "Content", derived from the provider namespaces.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return array_map(
            static fn (string $provider): string => explode('\\', $provider)[2],
            self::PROVIDERS,
        );
    }
}
