<?php

declare(strict_types=1);

namespace App\Modules\Media;

use App\Enums\Permission;
use App\Modules\Ai\Contracts\AiFeatures;
use App\Modules\Ai\Data\AiFeatureDefinition;
use App\Modules\Api\Contracts\ApiResources;
use App\Modules\Media\Ai\AltText;
use App\Modules\Media\Api\MediaResource;
use App\Modules\Media\Contracts\MediaImport;
use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Media\Contracts\MediaUsages;
use App\Modules\Media\Library\EloquentMediaLibrary;
use App\Modules\Media\Library\ImportedMedia;
use App\Modules\Media\Library\UsageRegistry;
use App\Modules\Media\Models\MediaItem;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use Illuminate\Support\Facades\Route;
use Override;

/**
 * The media library, conversions, IPTC and C2PA metadata, galleries.
 */
final class MediaServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->bind(MediaLibrary::class, EloquentMediaLibrary::class);
        $this->app->bind(MediaImport::class, ImportedMedia::class);
        $this->app->singleton(MediaUsages::class, UsageRegistry::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        // Its records in the REST API.
        $this->app->make(ApiResources::class)->add(MediaResource::class);

        Route::model('item', MediaItem::class);
        // Alt text proposed from the picture (Settings → AI); only for models that read images.
        $this->app->make(AiFeatures::class)->add(new AiFeatureDefinition(AltText::KEY, 'media.alt_ai.label', 'media.alt_ai.help_feature', AiFeatureDefinition::QUICK, null, 15));
        $this->loadRoutesFrom($this->path('Routes/admin.php'));

        $this->app->make(AdminMenu::class)->add(new MenuItem(
            label: 'media.menu',
            route: 'admin.media.index',
            icon: 'photo',
            active: 'admin.media.*',
            order: 60,
            permissions: [Permission::MediaUpload->value],
            group: MenuGroup::Newsroom,
        ));
    }
}
