<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Support\AdminAccessChecker;
use App\Support\PermissionEscalationGuard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AssignUserPermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('permission.manage')
            && $this->route('user')->roles()->whereIn('name', config('permissions.protected_roles', []))
                ->get()->every(fn ($role) => $this->user()->hasRole($role->name));
    }

    public function rules(): array
    {
        return [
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

            $actor = $this->user();
            $requested = $this->input('permissions', []);

            $disallowed = PermissionEscalationGuard::disallowed($actor, $requested);

            if ($disallowed !== []) {
                $validator->errors()->add('permissions', __('You cannot grant permissions you do not hold yourself: :permissions', ['permissions' => implode(', ', $disallowed)]));
            }

            /** @var User $target */
            $target = $this->route('user');

            if (
                $target->is($actor)
                && $target->defaultDashboardRouteName() === 'admin.dashboard'
                && ! AdminAccessChecker::permissionsGrantAdminAccess($requested)
                && ! $target->roles()->get()->contains(fn ($role) => $role->name === 'Super Admin' || $role->hasPermissionTo('dashboard.view'))
            ) {
                $validator->errors()->add('permissions', __('You cannot remove your own administration access.'));
            }
        });
    }
}
