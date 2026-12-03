<?php

namespace App\Http\Controllers;

use App\Actions\Membership\SubmitMembershipApplication;
use App\Contracts\BotProtector;
use App\Http\Requests\Membership\StoreMemberApplicationRequest;
use App\Models\MemberApplication;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class MembershipApplicationController extends Controller
{
    public function create(BotProtector $botProtector): View
    {
        return view('public.membership.create', [
            'honeypotField' => $botProtector->honeypotFieldName(),
            'renderedAtToken' => method_exists($botProtector, 'renderedAtToken')
                ? $botProtector->renderedAtToken()
                : null,
            'timestampField' => method_exists($botProtector, 'timestampFieldName')
                ? $botProtector->timestampFieldName()
                : 'form_rendered_at',
        ]);
    }

    public function store(StoreMemberApplicationRequest $request, SubmitMembershipApplication $action): RedirectResponse
    {
        /** @var MemberApplication $application */
        $application = $action->handle($request->validated(), $request->file('identity_document_file'));

        return redirect()
            ->route('membership.success', $application->application_number)
            ->with('applicationNumber', $application->application_number);
    }

    public function success(string $applicationNumber): View
    {
        return view('public.membership.success', [
            'applicationNumber' => $applicationNumber,
        ]);
    }
}
