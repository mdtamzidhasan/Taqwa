<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Spatie\Permission\Models\Permission;

class StorePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Permission::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:permissions,name', 'regex:/^[a-z0-9\-]+\.[a-z0-9\-]+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => __('Permission names must follow the "area.action" format, e.g. "reports.view".'),
        ];
    }
}
