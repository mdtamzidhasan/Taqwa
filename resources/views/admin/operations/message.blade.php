@php $subject = $message->subject ?: __('admin.messages.no_subject'); @endphp

<x-admin-layout :title="$subject" :breadcrumbs="[[__('Contact Messages'), route('admin.contact-messages.index')], [$subject]]">
    <x-admin.page-header :title="$subject" :back="route('admin.contact-messages.index')" :backLabel="__('admin.messages.back')">
        <x-slot name="meta">
            <x-admin.status :value="$message->status" />
            <x-admin.contact-line icon="calendar">{{ \App\Support\LocalizedDate::format($message->created_at, pattern: 'j M Y, g:i A') }}</x-admin.contact-line>
        </x-slot>
    </x-admin.page-header>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <x-admin.card :title="__('admin.messages.message')" icon="chat" class="lg:col-span-2">
            <p class="whitespace-pre-wrap break-words leading-relaxed">{{ $message->message }}</p>
        </x-admin.card>

        <div class="min-w-0 space-y-6">
            <x-admin.card :title="__('admin.messages.sender')" icon="user">
                <div class="flex items-center gap-3">
                    <x-admin.avatar :name="$message->name" />
                    <span class="min-w-0 break-words font-semibold">{{ $message->name }}</span>
                </div>
                <div class="mt-4 space-y-2">
                    @if ($message->email)<x-admin.contact-line icon="envelope" :href="'mailto:'.$message->email">{{ $message->email }}</x-admin.contact-line>@endif
                    @if ($message->phone)<x-admin.contact-line icon="phone" :href="'tel:'.$message->phone">{{ $message->phone }}</x-admin.contact-line>@endif
                </div>
            </x-admin.card>

            @can('contact-message.update')
                <x-admin.card :title="__('admin.messages.update_status')" icon="refresh">
                    <form method="POST" action="{{ route('admin.contact-messages.update', $message) }}" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        <x-admin.select name="status" :label="__('Status')" :hint="__('admin.messages.status_hint')">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected($message->status === $status)>{{ __(ucfirst($status->value)) }}</option>
                            @endforeach
                        </x-admin.select>
                        <x-admin.button type="submit" icon="check" class="w-full">{{ __('Save') }}</x-admin.button>
                    </form>
                    @if ($message->handledBy)
                        <p class="mt-3 text-xs text-stone-600">{{ __('admin.messages.handled', ['name' => $message->handledBy->name]) }}@if ($message->handled_at) · {{ \App\Support\LocalizedDate::format($message->handled_at, pattern: 'j M Y, g:i A') }}@endif</p>
                    @endif
                </x-admin.card>
            @endcan
        </div>
    </div>
</x-admin-layout>
