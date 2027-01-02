<x-admin-layout :title="__('admin.manual_payment.title')" :breadcrumbs="[[__('admin.manual_payment.title')]]">
    <x-admin.page-header :title="__('admin.manual_payment.title')" :description="__('admin.manual_payment.description')" />

    @if (! $member)
        {{-- Step 1: find the member --}}
        <x-admin.card :title="__('admin.manual_payment.find_member')" icon="search">
            <form method="GET" action="{{ route('admin.manual-payments.create') }}" role="search" class="flex flex-wrap items-end gap-4">
                <x-admin.input name="search" icon="search" wrap="w-full sm:flex-1" :label="__('admin.manual_payment.search_label')" :value="$search" required autofocus />
                <x-admin.button type="submit" icon="search">{{ __('Search') }}</x-admin.button>
            </form>
        </x-admin.card>

        @if ($results)
            <x-admin.card flush>
                @if ($results->isEmpty())
                    <x-admin.empty-state icon="users" :title="__('admin.users.no_results')" :description="__('admin.users.no_results_hint')" />
                @else
                    <x-admin.table :caption="__('Users')">
                        <x-slot name="head">
                            <x-admin.th>{{ __('Name') }}</x-admin.th>
                            <x-admin.th>{{ __('Member code') }}</x-admin.th>
                            <x-admin.th>{{ __('Phone / Email') }}</x-admin.th>
                            <x-admin.th align="right"><span class="sr-only">{{ __('admin.actions') }}</span></x-admin.th>
                        </x-slot>
                        @foreach ($results as $user)
                            <tr role="row">
                                <x-admin.td primary class="font-semibold">{{ $user->name }}</x-admin.td>
                                <x-admin.td :label="__('Member code')">{{ $user->member_code ?: '—' }}</x-admin.td>
                                <x-admin.td :label="__('Phone / Email')">{{ $user->phone ?: ($user->email ?: '—') }}</x-admin.td>
                                <x-admin.td actions>
                                    <x-admin.row-actions>
                                        <x-admin.button size="sm" icon="credit-card" :href="route('admin.manual-payments.create', ['user' => $user->id])">{{ __('admin.manual_payment.title') }}<span class="sr-only">{{ $user->name }}</span></x-admin.button>
                                    </x-admin.row-actions>
                                </x-admin.td>
                            </tr>
                        @endforeach
                    </x-admin.table>
                @endif
            </x-admin.card>
        @endif
    @else
        {{-- Step 2: payment details --}}
        <x-admin.card :title="__('Member')" icon="user" class="max-w-3xl">
            <x-slot name="actions">
                <a href="{{ route('admin.manual-payments.create') }}" class="rounded text-sm font-semibold text-orange-700 hover:text-orange-800 hover:underline">{{ __('admin.manual_payment.change_member') }}</a>
            </x-slot>
            <x-admin.details :items="[
                __('Name') => $member->name,
                __('Member code') => $member->member_code ?: '—',
                __('Phone number') => $member->phone ?: '—',
                __('admin.member_types.title') => $member->member_type->label(),
            ]" />
        </x-admin.card>

        <x-admin.card :title="__('admin.manual_payment.details')" icon="credit-card" class="max-w-3xl">
            <form method="POST" action="{{ route('admin.manual-payments.store') }}" class="space-y-5">
                @csrf
                <input type="hidden" name="submission_token" value="{{ old('submission_token', (string) \Illuminate\Support\Str::uuid()) }}">
                <input type="hidden" name="user_id" value="{{ $member->id }}">

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-admin.select name="donation_category_id" :label="__('public.donations.fund')" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('donation_category_id') === (string) $category->id)>{{ $category->trans('name') }}</option>
                        @endforeach
                    </x-admin.select>
                    @if ($months->isNotEmpty())
                    <x-admin.select name="donation_month" :label="__('For month')" required>
                        @foreach ($months as $key => $month)
                            <option value="{{ $key }}" @selected(old('donation_month') === $key)>{{ \App\Support\LocalizedDate::format($month, pattern: 'F Y') }}@if (in_array($key, $paidMonths, true)) ({{ __('Paid') }})@endif</option>
                        @endforeach
                    </x-admin.select>
                    @endif
                    <x-admin.input name="amount" type="number" prefix="৳" min="1" step="0.01" inputmode="decimal" :label="__('public.donations.amount')" :value="old('amount')" required />
                    <x-admin.select name="payment_method" :label="__('Payment method')" required>
                        @foreach ($methods as $method)
                            <option value="{{ $method->value }}" @selected(old('payment_method') === $method->value)>{{ $method->label() }}</option>
                        @endforeach
                    </x-admin.select>
                    <x-admin.input name="paid_on" type="date" :max="now()->toDateString()" :label="__('admin.manual_payment.paid_on')" :value="old('paid_on', now()->toDateString())" required />
                    <x-admin.input name="reference" maxlength="100" :label="__('admin.manual_payment.reference')" :hint="__('admin.manual_payment.reference_hint')" :value="old('reference')" />
                </div>
                <x-admin.textarea name="note" rows="3" maxlength="500" :label="__('Note')" :hint="__('admin.manual_payment.note_hint')" :value="old('note')" />

                <x-admin.button type="submit" icon="check">{{ __('admin.manual_payment.submit') }}</x-admin.button>
            </form>
        </x-admin.card>
    @endif
</x-admin-layout>
