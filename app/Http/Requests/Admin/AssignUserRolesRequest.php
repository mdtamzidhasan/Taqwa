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
            $actor = $this->user();
            $roleIds = $this->input('roles', []);
            $roles = Role::query()->whereIn('id', $roleIds)->get();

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
