<?php

namespace App\Http\Requests\Admin;

use App\Support\PermissionEscalationGuard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Spatie\Permission\Models\Role;

class StoreRoleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }

    protected function validateReservedName(Validator $validator): void
    {
        $name = $this->input('name');
        $reserved = array_map('strtolower', config('permissions.protected_roles', []));
        if (is_string($name) && in_array(strtolower($name), $reserved, true) && ! $this->user()->hasRole('Super Admin')) {
            $validator->errors()->add('name', __('This role is protected and cannot be renamed.'));
        }
    }

    public function authorize(): bool
    {
        return $this->user()->can('create', Role::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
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
        });
    }
}
