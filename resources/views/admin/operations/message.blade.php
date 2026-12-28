<x-admin-layout><x-slot name="header">{{ $message->subject }}</x-slot>
<div class="p-6 space-y-4"><p>{{ $message->name }} · {{ $message->email }} · {{ $message->phone }}</p><p class="whitespace-pre-wrap">{{ $message->message }}</p>
@can('contact-message.update')<form method="POST" action="{{ route('admin.contact-messages.update', $message) }}">@csrf @method('PATCH')<select name="status">@foreach($statuses as $status)<option value="{{ $status->value }}" @selected($message->status === $status)>{{ $status->value }}</option>@endforeach</select><x-primary-button>{{ __('Save') }}</x-primary-button></form>@endcan
<a class="underline" href="{{ route('admin.contact-messages.index') }}">{{ __('Back') }}</a></div></x-admin-layout>
