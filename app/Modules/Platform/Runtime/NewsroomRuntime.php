<?php

declare(strict_types=1);

namespace App\Modules\Platform\Runtime;

use App\Modules\Platform\Install\InstallState;
use App\Modules\Platform\Settings\NewsroomSettings;
use DateTimeZone;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\DatabaseManager;

/**
 * Applies the newsroom's time zone and e-mail sender (Settings → Newsroom,
 * the install wizard) over the server's .env. Unset values keep the .env.
 *
 * The time zone also goes to the database session: dates are written without
 * an offset, so PostgreSQL must read them in the zone they were written in.
 */
final readonly class NewsroomRuntime
{
    public function __construct(
        private Repository $config,
        private DatabaseManager $db,
        private InstallState $install,
    ) {}

    /** Reads the settings; a fresh install or an unreadable database keeps the .env. */
    public function apply(): void
    {
        if (! $this->install->isInstalled()) {
            return;
        }

        rescue(fn () => $this->configure(resolve(NewsroomSettings::class)), report: false);
    }

    public function configure(NewsroomSettings $settings): void
    {
        if (self::validTimezone($settings->timezone)) {
            $this->useTimezone($settings->timezone);
        }

        if ($settings->mail_from_address !== null && $settings->mail_from_address !== '') {
            $this->config->set('mail.from.address', $settings->mail_from_address);
        }

        if ($settings->mail_from_name !== null && $settings->mail_from_name !== '') {
            $this->config->set('mail.from.name', $settings->mail_from_name);
        }
    }

    /** @phpstan-assert-if-true non-empty-string $timezone */
    public static function validTimezone(?string $timezone): bool
    {
        return $timezone !== null && in_array($timezone, DateTimeZone::listIdentifiers(), true);
    }

    private function useTimezone(string $timezone): void
    {
        $this->config->set('app.timezone', $timezone);
        date_default_timezone_set($timezone);

        // Later connections (a queue worker reconnecting) set it themselves; an open one is told now.
        $name = $this->db->getDefaultConnection();
        $this->config->set("database.connections.{$name}.timezone", $timezone);

        if (array_key_exists($name, $this->db->getConnections())) {
            $this->db->connection($name)->statement('SET TIME ZONE '.$this->db->connection($name)->getPdo()->quote($timezone));
        }
    }
}
