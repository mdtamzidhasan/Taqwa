<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Support\AdminAccessChecker;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Spatie\Permission\Models\Role;

class AssignUserRolesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('user.assign-role');
    }

    public function rules(): array
    {
        return [
            'roles' => ['array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $actor = $this->user();
            $roleIds = $this->input('roles', []);
            $roles = Role::query()->whereIn('id', $roleIds)->get();

            // Check existing roles too: a limited admin cannot remove a protected
            // or higher-privilege role by omitting it from the submitted list.
            $roles = $roles->merge($this->route('user')->roles)->unique('id');

            foreach ($roles as $role) {
                if (! $actor->can('assign', $role)) {
                    $validator->errors()->add('roles', __('You cannot assign the ":role" role.', ['role' => $role->name]));
                }
            }

            /** @var User $target */
            $target = $this->route('user');

            if (
                $target->is($actor)
                && $target->defaultDashboardRouteName() === 'admin.dashboard'
                && ! AdminAccessChecker::rolesGrantAdminAccess($roleIds)
                && ! AdminAccessChecker::permissionsGrantAdminAccess($target->getDirectPermissions()->pluck('name'))
            ) {
                $validator->errors()->add('roles', __('You cannot remove your own administration access.'));
            }
        });
    }
}
