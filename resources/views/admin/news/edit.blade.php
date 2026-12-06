<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-black">{{ __('Edit Story') }}</h1>
    </x-slot>

    <form method="POST" action="{{ route('admin.news.update', $newsPost) }}" enctype="multipart/form-data" class="bg-white border border-gray-200 rounded-xl p-6">
        @csrf
        @method('PUT')

        @include('admin.news._form', ['newsPost' => $newsPost])

        <div class="mt-8 flex justify-end gap-3">
            <a href="{{ route('admin.news.show', $newsPost) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium text-black hover:text-orange-700">
                {{ __('Cancel') }}
            </a>
            <x-button type="submit">{{ __('Save changes') }}</x-button>
        </div>
    </form>
</x-admin-layout>
