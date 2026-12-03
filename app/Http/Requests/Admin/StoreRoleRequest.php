<?php

namespace App\Http\Requests\Admin;

use App\Support\PermissionEscalationGuard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Spatie\Permission\Models\Role;

class StoreRoleRequest extends FormRequest
{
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
            $disallowed = PermissionEscalationGuard::disallowed($this->user(), $this->input('permissions', []));

            if ($disallowed !== []) {
                $validator->errors()->add('permissions', __('You cannot grant permissions you do not hold yourself: :permissions', ['permissions' => implode(', ', $disallowed)]));
            }
        });
    }
}
