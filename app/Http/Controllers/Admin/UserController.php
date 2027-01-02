<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Gender;
use App\Enums\IdentityDocumentType;
use App\Enums\MemberType;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('user.view');

        $users = User::query()
            ->with('roles')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');

                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('member_code', 'like', "%{$search}%");
                });
            })
            ->when(MemberType::tryFrom((string) $request->string('type')), fn ($query, $type) => $query->where('member_type', $type))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
        ]);
    }

    public function show(User $user): View
    {
        Gate::authorize('view', $user);

        $user->load(['roles', 'memberProfile']);

        return view('admin.users.show', [
            'targetUser' => $user,
            'donationCount' => $user->donations()->count(),
        ]);
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        $user->load('memberProfile');

        return view('admin.users.edit', [
            'targetUser' => $user,
            'statuses' => UserStatus::cases(),
            'genders' => Gender::cases(),
            'identityDocumentTypes' => IdentityDocumentType::cases(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $userFields = Arr::only($data, ['name', 'phone', 'email', 'status', 'preferred_locale']);
        $profileFields = Arr::only($data, UpdateUserRequest::PROFILE_FIELDS);

        DB::transaction(function () use ($request, $user, $userFields, $profileFields) {
            $user->fill($userFields);

            $wasMonthlyDonor = $user->isMonthlyDonor();
            $user->member_type = $request->memberType() ?? $user->member_type;

            if ($user->isMonthlyDonor()) {
                // A new monthly donor starts now unless told otherwise, so months
                // before the change are never counted as missed.
                $contributionStart = $request->contributionStart()
                    ?? ($wasMonthlyDonor ? null : User::defaultContributionStart(now()));

                // Left at the default, it keeps following the month of joining.
                if ($contributionStart && ! $contributionStart->equalTo($user->contributionStartMonth())) {
                    $user->contribution_starts_on = $contributionStart;
                }
            }

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $userChanges = $user->getDirty();
            $old = Arr::only($user->getOriginal(), array_keys($userChanges));
            $user->save();

            // Only create a member profile when the admin actually entered profile data.
            $profile = $user->memberProfile;
            $profileChanged = [];

            if ($profile || array_filter($profileFields, fn ($value) => filled($value))) {
                $profile ??= $user->memberProfile()->make();
                $profile->fill($profileFields);
                $profileChanged = array_keys($profile->getDirty());
                $profile->save();
            }

            if ($userChanges || $profileChanged) {
                AuditLogger::log('user.updated', $user, $request->user()->id,
                    $this->stringify($old),
                    $this->stringify(Arr::except($userChanges, ['email_verified_at'])) + ($profileChanged ? ['profile_fields' => $profileChanged] : []),
                );
            }
        });

        return redirect()->route('admin.users.show', $user)->with('status', __('User updated.'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        // Gate::before lets Super Admin bypass the policy, so block self-deletion explicitly.
        abort_if($user->is($request->user()), 403, __('You cannot delete your own account from here.'));

        Gate::authorize('delete', $user);

        AuditLogger::log('user.deleted', $user, $request->user()->id, [
            'name' => $user->name,
            'phone' => $user->phone,
            'email' => $user->email,
            'member_code' => $user->member_code,
        ]);

        $user->delete();

        return redirect()->route('admin.users.index')->with('status', __('User ":name" deleted.', ['name' => $user->name]));
    }

    /**
     * Enums and dates are stored as plain strings in the audit log.
     */
    protected function stringify(array $values): array
    {
        return array_map(fn ($value) => match (true) {
            $value instanceof \BackedEnum => $value->value,
            $value === null => null,
            default => (string) $value,
        }, $values);
    }
}
