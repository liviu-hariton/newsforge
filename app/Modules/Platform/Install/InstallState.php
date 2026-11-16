<?php

declare(strict_types=1);

namespace App\Modules\Platform\Install;

use App\Modules\Platform\Settings\InstallSettings;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Is this newsroom installed, and the one-time setup token that guards the
 * wizard until it is. A freshly uploaded newsroom is reachable by anyone who
 * finds the URL first, so the wizard asks for a token only the server owner
 * can read (storage/app/install-token).
 */
final readonly class InstallState
{
    public function __construct(private Application $app) {}

    /**
     * Fails closed: the marker file written at install time always wins, so an
     * installed newsroom whose database is briefly unreachable never reopens the
     * wizard. Without the marker, the database decides (and the marker is
     * restored); a database that cannot be read means a fresh newsroom.
     */
    public function isInstalled(): bool
    {
        if (is_file($this->markerPath())) {
            return true;
        }

        $installed = rescue(fn (): bool => $this->settings()->installed_at !== null, false, report: false);

        if ($installed) {
            $this->writeMarker();
        }

        return $installed;
    }

    public function markInstalled(): void
    {
        $settings = $this->settings();
        $settings->installed_at = now()->toIso8601String();
        $settings->save();

        $this->writeMarker();

        if (is_file($this->tokenPath())) {
            File::delete($this->tokenPath());
        }
    }

    public function markerPath(): string
    {
        return $this->app->storagePath('app/installed');
    }

    /** The token, created on first use. */
    public function token(): string
    {
        $path = $this->tokenPath();

        if (! is_file($path)) {
            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0755, true);
            }

            // Created owner-only from the first byte (no chmod window), and
            // exclusively: a concurrent request reads the winner's token.
            $umask = umask(0077);

            try {
                $handle = @fopen($path, 'x');

                if ($handle !== false) {
                    fwrite($handle, Str::random(40));
                    fclose($handle);
                }
            } finally {
                umask($umask);
            }
        }

        return trim((string) file_get_contents($path));
    }

    public function tokenMatches(string $given): bool
    {
        return is_file($this->tokenPath()) && hash_equals($this->token(), trim($given));
    }

    public function tokenPath(): string
    {
        return $this->app->storagePath('app/install-token');
    }

    private function writeMarker(): void
    {
        $path = $this->markerPath();

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, now()->toIso8601String()."\n");
    }

    private function settings(): InstallSettings
    {
        return $this->app->make(InstallSettings::class);
    }
}
