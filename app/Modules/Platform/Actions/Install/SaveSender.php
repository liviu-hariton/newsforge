<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Install;

use App\Modules\Platform\Runtime\NewsroomRuntime;
use App\Modules\Platform\Settings\NewsroomSettings;

/** Who the newsroom's e-mails come from (install wizard, Settings → Newsroom). Empty keeps the server's .env. */
final readonly class SaveSender
{
    public function __construct(private NewsroomSettings $settings, private NewsroomRuntime $runtime) {}

    public function handle(?string $address, ?string $name): void
    {
        $this->settings->mail_from_address = $address === '' ? null : $address;
        $this->settings->mail_from_name = $name === '' ? null : $name;
        $this->settings->save();

        $this->runtime->configure($this->settings);
    }
}
