<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user()->load('memberProfile'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $accountFields = ['name', 'phone', 'email', 'preferred_locale'];
        $profileFields = Arr::except($data, [...$accountFields, 'current_password']);

        DB::transaction(function () use ($user, $data, $accountFields, $profileFields) {
            $user->fill(Arr::only($data, $accountFields));

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            if ($user->isDirty('phone')) {
                $user->phone_verified_at = null;
            }

            $user->save();

            if ($profileFields && ($user->memberProfile || array_filter($profileFields, fn ($value) => filled($value)))) {
                $user->memberProfile()->updateOrCreate([], $profileFields);
            }
        });

        $response = Redirect::route('profile.edit')->with('status', 'profile-updated');

        if (array_key_exists('preferred_locale', $data)) {
            $request->session()->put('locale', $data['preferred_locale']);
            $response->withCookie(cookie()->forever('locale', $data['preferred_locale']));
        }

        return $response;
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
