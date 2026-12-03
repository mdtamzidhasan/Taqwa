<?php

namespace App\Http\Controllers;

use App\Contracts\BotProtector;
use App\Http\Requests\Public\StoreContactMessageRequest;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function show(BotProtector $botProtector): View
    {
        return view('public.contact', [
            'honeypotField' => $botProtector->honeypotFieldName(),
            'renderedAtToken' => method_exists($botProtector, 'renderedAtToken')
                ? $botProtector->renderedAtToken()
                : null,
            'timestampField' => method_exists($botProtector, 'timestampFieldName')
                ? $botProtector->timestampFieldName()
                : 'form_rendered_at',
        ]);
    }

    public function store(StoreContactMessageRequest $request): RedirectResponse
    {
        ContactMessage::create($request->safe()->only(['name', 'email', 'phone', 'subject', 'message']));

        return redirect()->route('contact')->with('status', 'contact-message-sent');
    }
}
