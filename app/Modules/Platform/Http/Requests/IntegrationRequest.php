<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Requests;

use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\CredentialField;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A driver's switches and credentials. A secret left blank keeps the stored
 * one (tick "clear" to remove it); a required field is required only to
 * switch the driver on.
 */
final class IntegrationRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $definition = $this->definition();
        $stored = $this->stored();
        $enabling = $this->boolean('is_enabled');
        $rules = ['is_enabled' => ['boolean'], 'is_default' => ['boolean'], 'sandbox' => ['boolean']];

        foreach ($definition->fields ?? [] as $field) {
            $needed = $enabling && $field->required && ! ($field->type === CredentialField::SECRET && isset($stored[$field->key]) && ! $this->boolean('clear.'.$field->key));
            $rules['credentials.'.$field->key] = match ($field->type) {
                CredentialField::SWITCH => ['nullable', 'boolean'],
                CredentialField::NUMBER => [$needed ? 'required' : 'nullable', 'numeric'],
                default => [$needed ? 'required' : 'nullable', 'string', 'max:5000'],
            };
        }

        return $rules;
    }

    /** @return array{is_enabled: bool, is_default: bool, sandbox: bool} */
    public function switches(): array
    {
        return ['is_enabled' => $this->boolean('is_enabled'), 'is_default' => $this->boolean('is_default'), 'sandbox' => $this->boolean('sandbox')];
    }

    /** @return array<string, mixed> the credentials to store, secrets left blank kept */
    public function credentials(DriverDefinition $definition): array
    {
        $stored = $this->stored();
        $values = [];

        foreach ($definition->fields as $field) {
            $input = $this->input('credentials.'.$field->key);
            $values[$field->key] = match ($field->type) {
                CredentialField::SWITCH => filter_var($input, FILTER_VALIDATE_BOOLEAN),
                CredentialField::NUMBER => is_numeric($input) ? (float) $input : null,
                CredentialField::SECRET => $this->boolean('clear.'.$field->key) ? null : (is_string($input) && $input !== '' ? $input : ($stored[$field->key] ?? null)),
                default => is_string($input) && trim($input) !== '' ? trim($input) : null,
            };
        }

        return $values;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        $attributes = [];

        foreach ($this->definition()->fields ?? [] as $field) {
            $label = __($field->label);
            $attributes['credentials.'.$field->key] = mb_strtolower(is_string($label) ? $label : $field->key);
        }

        return $attributes;
    }

    private function definition(): ?DriverDefinition
    {
        $family = DriverFamily::tryFrom((string) $this->route('family'));

        return $family instanceof DriverFamily ? resolve(Drivers::class)->definition($family, (string) $this->route('driver')) : null;
    }

    /** @return array<string, mixed> */
    private function stored(): array
    {
        $integration = Integration::query()->where('family', (string) $this->route('family'))->where('driver', (string) $this->route('driver'))->first();

        return array_filter($integration->credentials ?? [], static fn (mixed $value): bool => $value !== null && $value !== '');
    }
}
