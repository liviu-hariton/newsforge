<?php

declare(strict_types=1);

use App\Modules\Ai\Settings\AiSettings;
use App\Modules\Audience\Settings\ReaderSettings;
use App\Modules\Comments\Settings\CommentSettings;
use App\Modules\Distribution\Settings\DistributionSettings;
use App\Modules\Engagement\Settings\QuestionSettings;
use App\Modules\Listings\Settings\ListingSettings;
use App\Modules\Membership\Settings\DonationSettings;
use App\Modules\Membership\Settings\InvoiceSettings;
use App\Modules\Membership\Settings\MembershipSettings;
use App\Modules\Membership\Settings\PaywallSettings;
use App\Modules\Platform\Settings\EditionSettings;
use App\Modules\Platform\Settings\NewsroomSettings;
use App\Modules\Platform\Settings\SchedulerSettings;
use App\Modules\Platform\Settings\StorageSettings;
use App\Modules\Search\Settings\SearchSettings;
use App\Modules\Submissions\Settings\SubmissionSettings;
use App\Modules\Tips\Settings\TipSettings;
use App\Modules\Trust\Settings\OwnershipSettings;
use Spatie\LaravelData\Data;
use Spatie\LaravelSettings\SettingsCasts\DataCast;
use Spatie\LaravelSettings\SettingsCasts\DateTimeInterfaceCast;
use Spatie\LaravelSettings\SettingsCasts\DateTimeZoneCast;
use Spatie\LaravelSettings\SettingsRepositories\DatabaseSettingsRepository;
use Spatie\LaravelSettings\SettingsRepositories\RedisSettingsRepository;

return [

    /*
     * Each settings class used in your application must be registered, you can
     * put them (manually) here.
     */
    'settings' => [
        SchedulerSettings::class,
        EditionSettings::class,
        NewsroomSettings::class,
        DistributionSettings::class,
        SearchSettings::class,
        OwnershipSettings::class,
        TipSettings::class,
        MembershipSettings::class,
        PaywallSettings::class,
        InvoiceSettings::class,
        DonationSettings::class,
        CommentSettings::class,
        StorageSettings::class,
        ListingSettings::class,
        AiSettings::class,
        ReaderSettings::class,
        QuestionSettings::class,
        SubmissionSettings::class,
    ],

    /*
     * The path where the settings classes will be created.
     */
    'setting_class_path' => app_path('Settings'),

    /*
     * In these directories settings migrations will be stored and ran when migrating. A settings
     * migration created via the make:settings-migration command will be stored in the first path or
     * a custom defined path when running the command.
     */
    'migrations_paths' => [
        database_path('settings'),
        app_path('Modules/Platform/Database/Settings'),
        app_path('Modules/Distribution/Database/Settings'),
        app_path('Modules/Search/Database/Settings'),
        app_path('Modules/Trust/Database/Settings'),
        app_path('Modules/Tips/Database/Settings'),
        app_path('Modules/Membership/Database/Settings'),
        app_path('Modules/Comments/Database/Settings'),
        app_path('Modules/Listings/Database/Settings'),
        app_path('Modules/Ai/Database/Settings'),
        app_path('Modules/Audience/Database/Settings'),
        app_path('Modules/Engagement/Database/Settings'),
        app_path('Modules/Submissions/Database/Settings'),
        app_path('Modules/Push/Database/Settings'),
        app_path('Modules/Fediverse/Database/Settings'),
    ],

    /*
     * When no repository was set for a settings class the following repository
     * will be used for loading and saving settings.
     */
    'default_repository' => 'database',

    /*
     * Settings will be stored and loaded from these repositories.
     */
    'repositories' => [
        'database' => [
            'type' => DatabaseSettingsRepository::class,
            'model' => null,
            'table' => null,
            'connection' => null,
        ],
        'redis' => [
            'type' => RedisSettingsRepository::class,
            'connection' => null,
            'prefix' => null,
        ],
    ],

    /*
     * The encoder and decoder will determine how settings are stored and
     * retrieved in the database. By default, `json_encode` and `json_decode`
     * are used.
     */
    'encoder' => null,
    'decoder' => null,

    /*
     * The contents of settings classes can be cached through your application,
     * settings will be stored within a provided Laravel store and can have an
     * additional prefix.
     */
    'cache' => [
        'enabled' => (bool) env('SETTINGS_CACHE_ENABLED', false),
        'store' => null,
        'prefix' => null,
        'ttl' => null,

        /*
         * When enabled, uses Laravel's memoized cache driver (requires Laravel 12.9+)
         * to keep resolved values in memory during a single request.
         */
        'memo' => env('SETTINGS_CACHE_MEMO', false),
    ],

    /*
     * These global casts will be automatically used whenever a property within
     * your settings class isn't a default PHP type.
     */
    'global_casts' => [
        DateTimeInterface::class => DateTimeInterfaceCast::class,
        DateTimeZone::class => DateTimeZoneCast::class,
        //        Spatie\DataTransferObject\DataTransferObject::class => Spatie\LaravelSettings\SettingsCasts\DtoCast::class,
        Data::class => DataCast::class,
    ],

    /*
     * The package will look for settings in these paths and automatically
     * register them.
     */
    'auto_discover_settings' => [
        app_path('Settings'),
    ],

    /*
     * Automatically discovered settings classes can be cached, so they don't
     * need to be searched each time the application boots up.
     */
    'discovered_settings_cache_path' => base_path('bootstrap/cache'),
];
