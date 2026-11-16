<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Requests;

use App\Enums\Permission;
use App\Modules\Platform\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RoleRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $role = $this->route('role');
        $system = $role instanceof Role && $role->isSystem();

        return [
            'name' => $system ? ['nullable'] : ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role instanceof Role ? $role->id : null)],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in(Permission::values())],
        ];
    }

    /**
     * @return list<string>
     */
    public function permissionNames(): array
    {
        return array_values(array_filter((array) $this->input('permissions', []), is_string(...)));
    }
}
