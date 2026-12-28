<?php

namespace App\Http\Requests\Admin;

use App\Support\PermissionEscalationGuard;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Spatie\Permission\Models\Role;

class UpdateRoleRequest extends StoreRoleRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('role'));
    }

    public function rules(): array
    {
        /** @var Role $role */
        $role = $this->route('role');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role->id)],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $this->validateReservedName($validator);

            $disallowed = PermissionEscalationGuard::disallowed($this->user(), $this->input('permissions', []));

            if ($disallowed !== []) {
                $validator->errors()->add('permissions', __('You cannot grant permissions you do not hold yourself: :permissions', ['permissions' => implode(', ', $disallowed)]));
            }

            /** @var Role $role */
            $role = $this->route('role');

            if (in_array($role->name, config('permissions.protected_roles'), true) && $this->input('name') !== $role->name) {
                $validator->errors()->add('name', __('This role is protected and cannot be renamed.'));
            }
        });
    }
}
