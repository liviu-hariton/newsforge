<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Contracts;

use App\Modules\Newsletters\Data\OutgoingEmail;
use App\Modules\Newsletters\Data\SendResult;

/**
 * Sends reader e-mail (PLAN › Newsletters: ESP drivers). Laravel's own mailer
 * when no provider is switched on; Brevo, Mailgun or another from Settings →
 * Integrations → E-mail. A failure for one address never stops the rest.
 */
interface EmailServiceProvider
{
    /**
     * @param  list<OutgoingEmail>  $emails
     * @return list<SendResult> one per e-mail, in order
     */
    public function send(array $emails): array;
}
