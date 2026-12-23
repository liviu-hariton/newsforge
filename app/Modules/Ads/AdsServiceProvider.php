<?php

declare(strict_types=1);

namespace App\Modules\Ads;

use App\Enums\Permission;
use App\Modules\Ads\Contracts\Ads;
use App\Modules\Ads\Drivers\DemoAdServer;
use App\Modules\Ads\Drivers\GoogleAdManagerDriver;
use App\Modules\Ads\Support\AdPicker;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Contracts\Consent;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\ConsentPurpose;
use App\Modules\Platform\Data\CredentialField;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use Override;

/**
 * Ads (PLAN › Reader revenue): named slots, direct and house campaigns by
 * section and dates, an ad server (Google Ad Manager); nothing loads without
 * consent to advertising, nothing for ad-free members, every ad labelled
 * with who it is from (DSA Art. 26).
 */
final class AdsServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->scoped(Ads::class, AdPicker::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/public.php'));
        $this->loadRoutesFrom($this->path('Routes/admin.php'));
        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'ads.admin.menu', route: 'admin.ads.index', icon: 'speakerphone', active: 'admin.ads.*', order: 50, permissions: [Permission::AdsManage->value], group: MenuGroup::Readership));

        $drivers = $this->app->make(Drivers::class);
        $drivers->register(new DriverDefinition(DriverFamily::Ads, DemoAdServer::KEY, 'Demo', DemoAdServer::class, demo: true));
        $drivers->register(new DriverDefinition(DriverFamily::Ads, GoogleAdManagerDriver::KEY, 'Google Ad Manager', GoogleAdManagerDriver::class, [
            CredentialField::text('ad_unit_path', 'ads.gam.fields.ad_unit_path', help: 'ads.gam.help.ad_unit_path'),
        ]));

        $this->app->make(Consent::class)->register(new ConsentPurpose('ads', 'consent.purposes.ads.label', 'consent.purposes.ads.help', fn (): bool => $this->app->make(Ads::class)->running(), 20));
    }
}
