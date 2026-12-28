<x-admin-layout><x-slot name="header">{{ __('Contact Messages') }}</x-slot>
<div class="p-6 space-y-4">@forelse($messages as $message)
<article class="p-4 border rounded"><a class="font-semibold underline" href="{{ route('admin.contact-messages.show', $message) }}">{{ $message->subject }}</a><p>{{ $message->name }} · {{ $message->status->value }} · {{ $message->created_at->format('Y-m-d H:i') }}</p></article>
@empty<p>{{ __('No messages yet.') }}</p>@endforelse{{ $messages->links() }}</div></x-admin-layout>
