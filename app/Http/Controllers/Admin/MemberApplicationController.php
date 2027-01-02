<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Membership\AddMembershipNote;
use App\Actions\Membership\ApproveMembershipApplication;
use App\Actions\Membership\RejectMembershipApplication;
use App\Exceptions\MembershipApplicationAlreadyProcessed;
use App\Exceptions\MembershipApplicationConflict;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AddMembershipNoteRequest;
use App\Http\Requests\Admin\ApproveMemberApplicationRequest;
use App\Http\Requests\Admin\IndexMemberApplicationsRequest;
use App\Http\Requests\Admin\RejectMemberApplicationRequest;
use App\Models\MemberApplication;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class MemberApplicationController extends Controller
{
    public function index(IndexMemberApplicationsRequest $request): View
    {
        $applications = MemberApplication::query()
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('submitted_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('submitted_at', '<=', $request->date('to')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');

                $query->where(function ($query) use ($search) {
                    $query->where('application_number', 'like', "%{$search}%")
                        ->orWhere('full_name_en', 'like', "%{$search}%")
                        ->orWhere('full_name_bn', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest('submitted_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.member-applications.index', [
            'applications' => $applications,
        ]);
    }

    public function show(MemberApplication $memberApplication): View
    {
        Gate::authorize('view', $memberApplication);

        $memberApplication->load(['reviewLogs.reviewedBy', 'reviewedBy', 'createdUser']);

        return view('admin.member-applications.show', [
            'application' => $memberApplication,
        ]);
    }

    public function addNote(AddMembershipNoteRequest $request, MemberApplication $memberApplication, AddMembershipNote $action): RedirectResponse
    {
        $action->handle($memberApplication, $request->user(), $request->string('note'));

        return back()->with('status', __('Note added.'));
    }

    public function approve(ApproveMemberApplicationRequest $request, MemberApplication $memberApplication, ApproveMembershipApplication $action): RedirectResponse
    {
        try {
            $action->handle($memberApplication, $request->user(), $request->memberType(), $request->contributionStart());
        } catch (MembershipApplicationAlreadyProcessed $exception) {
            return back()->withErrors(['application' => $exception->getMessage()]);
        } catch (MembershipApplicationConflict $exception) {
            return back()->withErrors(['application' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.member-applications.show', $memberApplication)
            ->with('status', __('Application approved.'));
    }

    public function reject(RejectMemberApplicationRequest $request, MemberApplication $memberApplication, RejectMembershipApplication $action): RedirectResponse
    {
        try {
            $action->handle($memberApplication, $request->user(), $request->string('rejection_reason'));
        } catch (MembershipApplicationAlreadyProcessed $exception) {
            return back()->withErrors(['application' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.member-applications.show', $memberApplication)
            ->with('status', __('Application rejected.'));
    }
}
