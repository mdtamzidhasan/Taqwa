<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Spatie\Permission\Models\Permission;

class UpdatePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('permission'));
    }

    public function rules(): array
    {
        /** @var Permission $permission */
        $permission = $this->route('permission');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9\-]+\.[a-z0-9\-]+$/',
                Rule::unique('permissions', 'name')->ignore($permission->id),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => __('Permission names must follow the "area.action" format, e.g. "reports.view".'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            /** @var Permission $permission */
            $permission = $this->route('permission');

            if ($this->input('name') !== $permission->name && ! $this->user()->can('rename', $permission)) {
                $validator->errors()->add('name', __('This is a system permission relied on throughout the application and cannot be renamed.'));
            }
        });
    }
}
