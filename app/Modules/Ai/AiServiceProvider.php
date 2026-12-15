<?php

declare(strict_types=1);

namespace App\Modules\Ai;

use App\Enums\Permission;
use App\Modules\Ai\Assistant\GatedAssistant;
use App\Modules\Ai\Console\UsageCommand;
use App\Modules\Ai\Contracts\AiDisclosures;
use App\Modules\Ai\Contracts\AiFeatures;
use App\Modules\Ai\Contracts\Assistant;
use App\Modules\Ai\Contracts\Glossary;
use App\Modules\Ai\Providers\DemoAiProvider;
use App\Modules\Ai\Providers\LaravelAiProvider;
use App\Modules\Ai\Support\DatabaseDisclosures;
use App\Modules\Ai\Support\FeatureRegistry;
use App\Modules\Ai\Support\SettingsGlossary;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Contracts\SettingsSections;
use App\Modules\Platform\Data\CredentialField;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use App\Modules\Platform\Data\SettingsSection;
use Override;

/**
 * The Ai\Assistant gate, AI features and AI Act Article 50 records (PLAN › AI features). Providers are integrations
 * the newsroom switches on with its own keys; modules add their features through AiFeatures; every feature is off
 * until someone switches it on in Settings → AI.
 */
final class AiServiceProvider extends ModuleServiceProvider
{
    /** Integration key => provider name (laravel/ai drivers). */
    public const array PROVIDERS = [
        'openai' => 'OpenAI',
        'anthropic' => 'Anthropic',
        'gemini' => 'Google Gemini',
        'mistral' => 'Mistral',
        'groq' => 'Groq',
        'deepseek' => 'DeepSeek',
        'xai' => 'xAI',
        'openrouter' => 'OpenRouter',
    ];

    #[Override]
    public function register(): void
    {
        $this->app->singleton(AiFeatures::class, FeatureRegistry::class);
        $this->app->bind(Assistant::class, GatedAssistant::class);
        $this->app->bind(AiDisclosures::class, DatabaseDisclosures::class);
        $this->app->bind(Glossary::class, SettingsGlossary::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/admin.php'));

        if ($this->app->runningInConsole()) {
            $this->commands([UsageCommand::class]);
        }

        $drivers = $this->app->make(Drivers::class);
        $drivers->register(new DriverDefinition(DriverFamily::Ai, DemoAiProvider::KEY, 'Demo', DemoAiProvider::class, demo: true));

        foreach (self::PROVIDERS as $key => $name) {
            $drivers->register(new DriverDefinition(DriverFamily::Ai, $key, $name, LaravelAiProvider::class, [
                CredentialField::secret('api_key', 'ai.integrations.api_key', help: 'ai.integrations.api_key_help'),
            ]));
        }

        $drivers->register(new DriverDefinition(DriverFamily::Ai, LaravelAiProvider::COMPATIBLE, 'OpenAI-compatible', LaravelAiProvider::class, [
            CredentialField::text('url', 'ai.integrations.url', help: 'ai.integrations.url_help'),
            CredentialField::secret('api_key', 'ai.integrations.api_key', required: false, help: 'ai.integrations.api_key_optional'),
        ]));

        $this->app->make(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition('ai:usage', 'ai:usage', '15 * * * *', 'ai.scheduler.group', 'ai.scheduler.usage.label', 'ai.scheduler.usage.help'));
        $this->app->make(SettingsSections::class)->add(new SettingsSection('ai.admin.title', 'ai.admin.section_text', 'admin.ai.index', 'nf-ai', Permission::AiManage->value, 94));
    }
}
