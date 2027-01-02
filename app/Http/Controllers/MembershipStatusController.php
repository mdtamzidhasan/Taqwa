<?php

namespace App\Http\Controllers;

use App\Enums\MemberApplicationStatus;
use App\Http\Requests\Membership\CheckMembershipStatusRequest;
use App\Models\MemberApplication;
use Illuminate\Contracts\View\View;

class MembershipStatusController extends Controller
{
    public function show(): View
    {
        return view('public.membership.status');
    }

    public function check(CheckMembershipStatusRequest $request): View
    {
        $application = MemberApplication::query()
            ->where('phone', $request->validated('phone'))
            ->whereDate('date_of_birth', $request->validated('date_of_birth'))
            // Someone who was rejected can apply again; show the newest application.
            ->latest('id')
            ->first();

        $result = null;

        if ($application) {
            $result = [
                'application_number' => $application->application_number,
                'status' => $application->status,
                'submitted_at' => $application->submitted_at,
                'rejection_reason' => $application->status === MemberApplicationStatus::Rejected
                    ? $application->rejection_reason
                    : null,
            ];
        }

        return view('public.membership.status', [
            'result' => $result,
            'notFound' => $application === null,
            'searched' => $request->validated(),
        ]);
    }
}
