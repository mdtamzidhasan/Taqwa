<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContactMessageStatus;
use App\Enums\PageStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class OperationsController extends Controller
{
    public function messages()
    {
        Gate::authorize('contact-message.view');

        return view('admin.operations.messages', ['messages' => ContactMessage::latest('id')->paginate(25)]);
    }

    public function message(ContactMessage $contactMessage)
    {
        Gate::authorize('contact-message.view');

        return view('admin.operations.message', ['message' => $contactMessage, 'statuses' => ContactMessageStatus::cases()]);
    }

    public function updateMessage(Request $request, ContactMessage $contactMessage)
    {
        Gate::authorize('contact-message.update');
        $data = $request->validate(['status' => ['required', Rule::enum(ContactMessageStatus::class)]]);
        $contactMessage->update($data + ['handled_by' => $request->user()->id, 'handled_at' => now()]);
        AuditLogger::log('contact_message.updated', $contactMessage, $request->user()->id, [], $data);

        return back()->with('status', __('Message updated.'));
    }

    public function settings()
    {
        Gate::authorize('settings.manage');

        return view('admin.operations.settings', [
            'settings' => SiteSetting::whereIn('key', ['contact_email', 'contact_phone', 'contact_address'])->pluck('value', 'key'),
            'pages' => Page::whereIn('slug', ['about', 'privacy', 'terms', 'refunds'])->get()->keyBy('slug'),
        ]);
    }

    public function updateSettings(Request $request)
    {
        Gate::authorize('settings.manage');
        $data = $request->validate([
            'content_approved' => ['accepted'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:50'],
            'contact_address' => ['required', 'string', 'max:2000'],
            'pages' => ['required', 'array:about,privacy,terms,refunds'],
            'pages.about' => ['required', 'array'],
            'pages.privacy' => ['required', 'array'],
            'pages.terms' => ['required', 'array'],
            'pages.refunds' => ['required', 'array'],
            'pages.*' => ['required', 'array:body_bn,body_en'],
            'pages.*.body_bn' => ['required', 'string', 'max:50000'],
            'pages.*.body_en' => ['required', 'string', 'max:50000'],
        ]);
        DB::transaction(function () use ($data, $request) {
            foreach (['contact_email', 'contact_phone', 'contact_address'] as $key) {
                SiteSetting::updateOrCreate(['key' => $key], ['value' => $data[$key], 'type' => 'string', 'group' => 'contact']);
            }
            foreach ($data['pages'] as $slug => $body) {
                Page::where('slug', $slug)->update($body + ['status' => PageStatus::Published->value]);
            }
            SiteSetting::updateOrCreate(['key' => 'content_approved_at'], ['value' => now()->toIso8601String(), 'type' => 'string', 'group' => 'general']);
            AuditLogger::log('site_content.updated', null, $request->user()->id, [], ['fields' => array_keys($data)]);
        });

        return back()->with('status', __('Settings updated.'));
    }

    public function audit()
    {
        Gate::authorize('audit-log.view');

        return view('admin.operations.audit', ['logs' => AuditLog::with('user')->latest('id')->paginate(50)]);
    }
}
