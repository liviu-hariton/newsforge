<?php

declare(strict_types=1);

namespace App\Modules\Platform\Console;

use App\Modules\Distribution\Contracts\CrawlerPolicy;
use App\Modules\Platform\Actions\Install\CreateOwner;
use App\Modules\Platform\Actions\Install\SaveIdentity;
use App\Modules\Platform\Actions\Install\SaveSender;
use App\Modules\Platform\Actions\SaveEditions;
use App\Modules\Platform\Contracts\ServiceChecks;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Install\EnvironmentCheck;
use App\Modules\Platform\Install\InstallState;
use App\Modules\Platform\Runtime\NewsroomRuntime;
use App\Modules\Platform\Scheduler\Heartbeat;
use App\Modules\Platform\Settings\NewsroomSettings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * The install wizard's steps for scripted and container installs: checks,
 * migrations, permissions, the newsroom's identity, the owner account,
 * languages, e-mail sender, AI crawlers, then the service tests and what the
 * background work needs. The owner's password is read at a hidden prompt or
 * from NEWSFORGE_OWNER_PASSWORD, never from an argument (it would stay in the
 * shell history).
 */
#[Description('Install Newsforge from the command line')]
#[Signature('newsforge:install
        {--name= : the owner\'s name}
        {--email= : the owner\'s email address}
        {--newsroom= : the newsroom\'s name}
        {--legal-name= : the company or association that publishes the site}
        {--locale= : the main edition\'s language (ro, en)}
        {--editions= : other editions to publish, comma separated (e.g. en)}
        {--timezone= : the newsroom\'s time zone (default: APP_TIMEZONE)}
        {--mail-from= : the sender address of the newsroom\'s e-mails}
        {--mail-from-name= : the sender name (default: the newsroom\'s name)}
        {--ai-training : let crawlers that train AI models read the site (default: refused, TDM reserved)}
        {--no-ai-search : refuse AI assistants that cite and link the site too}
        {--tdm-policy= : URL of the newsroom\'s text and data mining licensing policy}
        {--demo : start with the demo newsroom (Gazeta Deltei) instead of an empty one}
        {--force : run again on an installed newsroom (migrations and permissions only)}')]
final class InstallCommand extends Command
{
    public function handle(
        InstallState $install,
        EnvironmentCheck $environment,
        CreateOwner $createOwner,
        SaveIdentity $saveIdentity,
        SaveEditions $saveEditions,
        SaveSender $saveSender,
        CrawlerPolicy $crawlers,
        NewsroomSettings $newsroom,
        NewsroomRuntime $runtime,
        ServiceChecks $services,
    ): int {
        $installed = $install->isInstalled();

        if ($installed && ! $this->option('force')) {
            $this->components->error('Newsforge is already installed. Use --force to run migrations and sync permissions and address data again.');

            return self::FAILURE;
        }

        if ($environment->blocks()) {
            $this->call('newsforge:check');

            return self::FAILURE;
        }

        // Every choice is checked before the database is touched.
        $choices = $this->choices($newsroom);

        if ($choices === null) {
            return self::FAILURE;
        }

        $this->call('migrate', ['--force' => true]);
        $this->call('permissions:sync');

        if ($installed) {
            return self::SUCCESS;
        }

        $owner = $this->ownerDetails();

        if ($owner === null) {
            return self::FAILURE;
        }

        $saveIdentity->handle($choices['newsroom'], $choices['legal_name'], $choices['locale'], $choices['timezone']);
        $user = $createOwner->handle($owner['name'], $owner['email'], $owner['password']);
        $saveEditions->handle($choices['locale'], $choices['editions']);
        $saveSender->handle($choices['mail_from'], $choices['mail_from_name'] ?? $choices['newsroom']);
        $crawlers->choose(! $this->option('no-ai-search'), (bool) $this->option('ai-training'), $choices['tdm_policy']);
        $install->markInstalled();
        $runtime->apply();

        if ($this->option('demo')) {
            $this->call('newsforge:demo');
        }

        $this->report($services);
        $this->components->info(sprintf('Newsforge is installed. Sign in at %s as %s and set up two-factor authentication.', url('/admin'), $user->email));

        return self::SUCCESS;
    }

    /**
     * @return array{newsroom: string, legal_name: string|null, locale: string, editions: list<string>, timezone: string, mail_from: string|null, mail_from_name: string|null, tdm_policy: string|null}|null
     */
    private function choices(NewsroomSettings $newsroom): ?array
    {
        $supported = SaveEditions::supported($this->laravel->make('config'));
        $text = fn (string $option): ?string => is_string($value = $this->option($option)) && trim($value) !== '' ? trim($value) : null;
        $locale = $text('locale') ?? config()->string('app.locale');

        $data = [
            // A fresh database has no settings yet to read the default from.
            'newsroom' => $text('newsroom') ?? rescue(static fn (): string => $newsroom->name, 'Newsforge', report: false),
            'legal_name' => $text('legal-name'),
            'locale' => $locale,
            'editions' => array_values(array_filter(array_map(trim(...), explode(',', $text('editions') ?? '')), static fn (string $edition): bool => $edition !== '' && $edition !== $locale)),
            'timezone' => $text('timezone') ?? config()->string('app.timezone'),
            'mail_from' => $text('mail-from'),
            'mail_from_name' => $text('mail-from-name'),
            'tdm_policy' => $text('tdm-policy'),
        ];

        $validator = Validator::make($data, [
            'newsroom' => ['required', 'string', 'max:120'],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'locale' => ['required', Rule::in($supported)],
            'editions' => ['array'],
            'editions.*' => [Rule::in($supported)],
            'timezone' => ['required', 'timezone:all'],
            'mail_from' => ['nullable', 'email', 'max:200'],
            'mail_from_name' => ['nullable', 'string', 'max:120'],
            'tdm_policy' => ['nullable', 'url:https', 'max:500'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return null;
        }

        return $data;
    }

    /** @return array{name: string, email: string, password: string}|null */
    private function ownerDetails(): ?array
    {
        $name = $this->option('name');
        $email = $this->option('email');
        $env = getenv('NEWSFORGE_OWNER_PASSWORD');
        $data = [
            'name' => is_string($name) && $name !== '' ? $name : $this->ask('Owner name'),
            'email' => is_string($email) && $email !== '' ? $email : $this->ask('Owner email address'),
            'password' => is_string($env) && $env !== '' ? $env : $this->secret('Owner password (at least 12 characters)'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return null;
        }

        /** @var array{name: string, email: string, password: string} */
        return $validator->validated();
    }

    /** The wizard's services and background work steps, as text. */
    private function report(ServiceChecks $services): void
    {
        $this->newLine();
        $this->components->twoColumnDetail('<fg=gray>Services</>');

        foreach ($services->run() as $check) {
            foreach ($check->report->steps as $step) {
                $result = match ($step->result) {
                    CheckStep::PASSED => '<fg=green>OK</>',
                    CheckStep::WARNING => '<fg=yellow>WARNING</>',
                    default => '<fg=red>FAILED</>',
                };
                $this->components->twoColumnDetail($check->label.': '.$check->report->label($step).($step->detail !== null ? ' <fg=gray>('.$step->detail.')</>' : ''), $result);
            }
        }

        $this->newLine();
        $this->line('Background work needs the scheduler in the crontab and a queue worker running as a service:');
        $this->line(sprintf('  * * * * * cd %s && php artisan schedule:run >> /dev/null 2>&1', Heartbeat::appPath()));
        $this->line(sprintf('  cd %s && php artisan horizon', Heartbeat::appPath()));
        $this->newLine();
    }
}
