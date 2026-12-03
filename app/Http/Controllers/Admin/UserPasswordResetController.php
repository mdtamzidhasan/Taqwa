<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\ResetUserPassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetUserPasswordRequest;
use App\Models\User;
use App\Support\BangladeshiPhoneNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class UserPasswordResetController extends Controller
{
    public function create(): View
    {
        Gate::authorize('user.update');

        return view('admin.users.reset-password');
    }

    public function store(ResetUserPasswordRequest $request, ResetUserPassword $action): RedirectResponse
    {
        $identifier = $request->string('identifier')->trim()->value();
        $phone = BangladeshiPhoneNumber::normalize($identifier);

        $user = User::query()
            ->when($phone !== null, fn ($query) => $query->where('phone', $phone))
            ->when($phone === null, fn ($query) => $query->where('email', $identifier))
            ->first();

        if (! $user) {
            return back()->withErrors(['identifier' => __('No user was found matching that phone number or email address.')]);
        }

        $temporaryPassword = $action->handle($user, $request->user());

        return back()->with([
            'resetUser' => $user,
            'temporaryPassword' => $temporaryPassword,
        ]);
    }
}
