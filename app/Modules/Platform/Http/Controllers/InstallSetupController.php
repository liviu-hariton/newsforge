<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Modules\Distribution\Contracts\CrawlerPolicy;
use App\Modules\Platform\Actions\Install\SaveSender;
use App\Modules\Platform\Actions\Install\SendTestMail;
use App\Modules\Platform\Actions\SaveEditions;
use App\Modules\Platform\Contracts\ServiceChecks;
use App\Modules\Platform\Http\Middleware\InstallerOpen;
use App\Modules\Platform\Install\BackgroundWork;
use App\Modules\Platform\Install\InstallState;
use App\Modules\Platform\Install\Wizard;
use App\Modules\Platform\Runtime\NewsroomRuntime;
use App\Modules\Platform\Scheduler\Heartbeat;
use App\Modules\Platform\Settings\EditionSettings;
use App\Modules\Platform\Settings\NewsroomSettings;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Console\Kernel as Artisan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The install wizard's second half, once the owner exists: languages and
 * editions, e-mail, services, AI crawlers and TDM, background work, and the
 * start (empty or the demo newsroom). Every choice can be changed later in
 * Settings; only the main edition is fixed here.
 */
final readonly class InstallSetupController
{
    public function __construct(private Wizard $wizard) {}

    public function languages(EditionSettings $editions, Config $config): View
    {
        return $this->page('languages', 'platform.install.languages', [
            'defaultLocale' => $editions->default_locale,
            'enabled' => $editions->locales,
            'locales' => SaveEditions::supported($config),
        ]);
    }

    public function saveLanguages(Request $request, SaveEditions $save, EditionSettings $editions, Config $config): RedirectResponse
    {
        $request->validate([
            'locales' => ['array'],
            'locales.*' => ['string', Rule::in(SaveEditions::supported($config))],
        ]);

        $save->handle($editions->default_locale, array_values(array_filter((array) $request->input('locales', []), is_string(...))));

        return to_route($this->wizard->next('languages'));
    }

    public function email(NewsroomSettings $settings, Config $config): View
    {
        $owner = $this->wizard->owner();

        return $this->page('email', 'platform.install.email', [
            'mailer' => $config->string('mail.default'),
            'host' => $config->get('mail.mailers.'.$config->string('mail.default').'.host'),
            'fromAddress' => $settings->mail_from_address ?? $config->get('mail.from.address'),
            'fromName' => $settings->mail_from_name ?? $settings->name,
            'testTo' => $owner?->email,
        ]);
    }

    public function saveEmail(Request $request, SaveSender $save): RedirectResponse
    {
        $request->validate([
            'from_address' => ['required', 'email', 'max:200'],
            'from_name' => ['required', 'string', 'max:120'],
        ]);

        $save->handle(trim($request->string('from_address')->value()), trim($request->string('from_name')->value()));

        return to_route($this->wizard->next('email'));
    }

    public function testEmail(Request $request, SaveSender $save, SendTestMail $send): RedirectResponse
    {
        $request->validate([
            'from_address' => ['required', 'email', 'max:200'],
            'from_name' => ['required', 'string', 'max:120'],
            'test_to' => ['required', 'email', 'max:200'],
        ]);

        // The test goes out as the sender being set up, so it is saved first.
        $save->handle(trim($request->string('from_address')->value()), trim($request->string('from_name')->value()));
        $error = $send->handle($request->string('test_to')->value());

        return to_route('install.email')->withInput()->with('mail_test', $error === null
            ? ['ok' => true, 'message' => __('platform.install.mail.test_sent', ['email' => $request->string('test_to')->value()])]
            : ['ok' => false, 'message' => $error]);
    }

    public function services(ServiceChecks $checks): View
    {
        return $this->page('services', 'platform.install.services', ['checks' => $checks->run()]);
    }

    public function crawlers(CrawlerPolicy $policy, Config $config): View
    {
        return $this->page('crawlers', 'platform.install.crawlers', [
            'searchBots' => $policy->searchBots(),
            'trainingBots' => $policy->trainingBots(),
            'tdmPolicyUrl' => $policy->tdmPolicyUrl(),
            'bots' => (array) $config->get('newsforge.seo.bots', []),
        ]);
    }

    public function saveCrawlers(Request $request, CrawlerPolicy $policy): RedirectResponse
    {
        $request->validate([
            'search_bots' => ['boolean'],
            'training_bots' => ['boolean'],
            'tdm_policy_url' => ['nullable', 'url:https', 'max:500'],
        ]);

        $policy->choose(
            $request->boolean('search_bots'),
            $request->boolean('training_bots'),
            $request->filled('tdm_policy_url') ? $request->string('tdm_policy_url')->value() : null,
        );

        return to_route($this->wizard->next('crawlers'));
    }

    public function background(BackgroundWork $work): View
    {
        return $this->page('background', 'platform.install.background', [
            'scheduler' => $work->schedulerRuns(),
            'queue' => $work->queueState(),
            'connection' => $work->queueConnection(),
            'path' => Heartbeat::appPath(),
        ]);
    }

    public function start(): View
    {
        return $this->page('start', 'platform.install.start');
    }

    public function finish(Request $request, InstallState $install, NewsroomRuntime $runtime, Artisan $artisan): RedirectResponse
    {
        $request->validate(['start' => ['required', 'in:empty,demo']]);

        $install->markInstalled();
        $request->session()->forget(InstallerOpen::SESSION_KEY);
        $runtime->apply();

        // "Start with the demo newsroom": Gazeta Deltei, built through the app's own actions.
        if ($request->input('start') === 'demo') {
            $artisan->call('newsforge:demo');
        }

        return to_route('login')->with('status', __('platform.install.done'));
    }

    /**
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     */
    private function page(string $step, string $view, array $data = []): View
    {
        return view($view, [
            'step' => $step,
            'number' => $this->wizard->number($step),
            'total' => count(Wizard::STEPS),
            'next' => $this->wizard->next($step),
            'back' => $this->wizard->previous($step),
            ...$data,
        ]);
    }
}
