<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions;

use App\Modules\Platform\Settings\NewsroomSettings;
use Illuminate\Contracts\Filesystem\Factory as Storage;
use Illuminate\Http\UploadedFile;

/**
 * Settings → Newsroom: who publishes the site. Logos are kept on the public
 * disk under newsroom/; a replaced or removed one is deleted.
 */
final readonly class SaveNewsroom
{
    public function __construct(private NewsroomSettings $settings, private Storage $storage) {}

    /**
     * @param  array{name: string, tagline: array<string, string>, legal_name: string|null, email: string|null, phone: string|null, address: string|null, founding_year: int|null, profiles: list<string>, show_powered_by: bool}  $identity
     * @param  array{logo: UploadedFile|null, logo_dark: UploadedFile|null, remove_logo: bool, remove_logo_dark: bool}  $logos
     */
    public function handle(array $identity, array $logos): void
    {
        $s = $this->settings;

        $s->name = $identity['name'];
        $s->tagline = $identity['tagline'];
        $s->legal_name = $identity['legal_name'];
        $s->email = $identity['email'];
        $s->phone = $identity['phone'];
        $s->address = $identity['address'];
        $s->founding_year = $identity['founding_year'];
        $s->profiles = $identity['profiles'];
        $s->show_powered_by = $identity['show_powered_by'];

        $s->logo_path = $this->logo($s->logo_path, $logos['logo'], $logos['remove_logo'], 'logo');
        $s->logo_dark_path = $this->logo($s->logo_dark_path, $logos['logo_dark'], $logos['remove_logo_dark'], 'logo-dark');

        $s->save();
    }

    private function logo(?string $current, ?UploadedFile $upload, bool $remove, string $name): ?string
    {
        if (! $upload instanceof UploadedFile && ! $remove) {
            return $current;
        }

        $disk = $this->storage->disk('public');

        if ($current !== null && str_starts_with($current, 'newsroom/')) {
            $disk->delete($current);
        }

        if (! $upload instanceof UploadedFile) {
            return null;
        }

        // A new name each time, so browsers and the CDN never show the old logo.
        $path = sprintf('newsroom/%s-%s.%s', $name, bin2hex(random_bytes(4)), $upload->guessExtension() ?? 'png');
        $disk->putFileAs('', $upload, $path);

        return $path;
    }
}
