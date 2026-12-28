<x-admin-layout :title="__('Contact Messages')" :breadcrumbs="[[__('Contact Messages')]]">
    <x-admin.page-header :title="__('Contact Messages')" :description="__('admin.messages.description')" />

    <x-admin.card flush>
        @if ($messages->isEmpty())
            <x-admin.empty-state icon="inbox" :title="__('No messages yet.')" :description="__('admin.messages.empty_hint')" />
        @else
            <x-admin.table :caption="__('admin.messages.list')">
                <x-slot name="head">
                    <x-admin.th>{{ __('admin.messages.subject') }}</x-admin.th>
                    <x-admin.th>{{ __('admin.messages.sender') }}</x-admin.th>
                    <x-admin.th>{{ __('Status') }}</x-admin.th>
                    <x-admin.th>{{ __('admin.messages.received') }}</x-admin.th>
                    <x-admin.th align="right"><span class="sr-only">{{ __('admin.actions') }}</span></x-admin.th>
                </x-slot>
                @foreach ($messages as $message)
                    @php $subject = $message->subject ?: __('admin.messages.no_subject'); @endphp
                    <tr role="row">
                        <x-admin.td primary class="md:w-[42%]">
                            <div>
                                <a href="{{ route('admin.contact-messages.show', $message) }}" class="rounded hover:text-orange-800 hover:underline {{ $message->status->value === 'new' ? 'font-bold' : 'font-medium' }}">{{ $subject }}</a>
                                <p class="mt-0.5 line-clamp-1 text-xs text-stone-600">{{ \Illuminate\Support\Str::limit($message->message, 120) }}</p>
                            </div>
                        </x-admin.td>
                        <x-admin.td :label="__('admin.messages.sender')">
                            <div class="flex items-center gap-2.5"><x-admin.avatar size="sm" :name="$message->name" class="hidden md:inline-flex" /><span class="font-medium">{{ $message->name }}</span></div>
                        </x-admin.td>
                        <x-admin.td :label="__('Status')"><x-admin.status :value="$message->status" /></x-admin.td>
                        <x-admin.td :label="__('admin.messages.received')" class="text-stone-600">{{ \App\Support\LocalizedDate::format($message->created_at, pattern: 'j M Y, g:i A') }}</x-admin.td>
                        <x-admin.td actions>
                            <x-admin.row-actions>
                                <x-admin.button variant="secondary" size="sm" icon="eye" :href="route('admin.contact-messages.show', $message)">{{ __('View') }}<span class="sr-only">{{ $subject }}</span></x-admin.button>
                            </x-admin.row-actions>
                        </x-admin.td>
                    </tr>
                @endforeach
            </x-admin.table>
        @endif
    </x-admin.card>

    <x-admin.pagination :paginator="$messages" />
</x-admin-layout>
