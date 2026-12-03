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
            ->where('application_number', $request->string('application_number'))
            ->where('phone', $request->string('phone'))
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
        ]);
    }
}
