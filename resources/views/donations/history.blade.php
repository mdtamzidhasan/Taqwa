<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-black">{{ __('Donation History') }}</h1>
    </x-slot>

    <div class="py-8 px-4 sm:px-6 lg:px-8">
        <div class="max-w-5xl space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="bg-white rounded-xl border border-gray-200 p-5">
                    <div class="text-sm font-semibold text-black">{{ __('Total donated') }}</div>
                    <div class="mt-1 text-2xl font-bold text-orange-700">৳{{ number_format((float) $totalPaid) }}</div>
                </div>
                <div class="bg-white rounded-xl border border-gray-200 p-5">
                    <div class="text-sm font-semibold text-black">{{ __('Successful donations') }}</div>
                    <div class="mt-1 text-2xl font-bold text-orange-700">{{ $paidCount }}</div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-gray-200">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between gap-4">
                    <h2 class="text-base font-bold text-black">{{ __('All my donations') }}</h2>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('dashboard.donations.statement') }}" class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-semibold text-black border border-gray-300 hover:border-orange-500 hover:text-orange-700">{{ __('Yearly statement') }}</a>
                        <a href="{{ route('dashboard.donate') }}" class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-bold text-white bg-orange-700 hover:bg-orange-800">{{ __('nav.donate') }}</a>
                    </div>
                </div>

                @if ($donations->isEmpty())
                    <p class="p-6 text-sm text-black">{{ __('You have not made any donations yet.') }}</p>
                @else
                    @include('donations.partials.table', ['donations' => $donations])
                @endif
            </div>

            <div>{{ $donations->links() }}</div>
        </div>
    </div>
</x-app-layout>
