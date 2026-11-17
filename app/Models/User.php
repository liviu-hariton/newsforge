<?php

declare(strict_types=1);

namespace App\Models;

use App\Modules\Platform\Data\AlertType;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * A staff account for the admin. Customers have their own model and guard
 * (Customers module).
 *
 * @property array<string, array{mail?: bool, browser?: bool}>|null $notification_prefs
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
final class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /** Whether this person wants this kind of alert by e-mail or in the browser (their choice, else the default). */
    public function wantsAlert(AlertType $type, string $channel): bool
    {
        $prefs = is_array($this->notification_prefs) ? $this->notification_prefs : [];
        $forType = is_array($prefs[$type->value] ?? null) ? $prefs[$type->value] : [];
        $choice = $forType[$channel] ?? null;

        return is_bool($choice) ? $choice : ($channel === 'mail' ? $type->mailByDefault() : true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'notification_prefs' => 'array',
        ];
    }
}
