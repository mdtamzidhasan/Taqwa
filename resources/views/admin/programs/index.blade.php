<x-admin-layout>
    <x-slot name="header"><h1 class="text-lg font-semibold">{{ __('programs.manage') }}</h1></x-slot>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4"><h2 class="text-2xl font-bold">{{ __('nav.programs') }}</h2><div class="flex gap-3">
@can('category.manage')<a href="{{ route('admin.program-categories.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold">{{ __('programs.categories') }}</a>
@endcan
@can('program.create')<a href="{{ route('admin.programs.create') }}" class="rounded-lg bg-orange-700 px-4 py-2 text-sm font-semibold text-white">{{ __('programs.create') }}</a>
@endcan</div></div>

@if(session('status'))<x-alert type="success">{{ session('status') }}</x-alert>
@endif
        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white"><table class="w-full text-left text-sm"><thead><tr class="border-b"><th class="p-4">{{ __('programs.title_en') }}</th><th class="p-4">{{ __('programs.category') }}</th><th class="p-4">{{ __('programs.status') }}</th><th class="p-4">{{ __('Details') }}</th></tr></thead><tbody>

@forelse($programs as $program)<tr class="border-b"><td class="p-4"><div class="font-semibold">{{ $program->title_en }}</div><div class="mt-1 text-gray-600">{{ $program->title_bn }}</div></td><td class="p-4">{{ $program->programCategory?->trans('name') ?? '—' }}</td><td class="p-4">{{ __('programs.'.($program->status->value === 'archived' ? 'archived_status' : $program->status->value)) }}</td><td class="p-4"><div class="flex flex-wrap items-center gap-3">
@can('program.update')<a href="{{ route('admin.programs.edit', $program) }}" class="font-semibold text-orange-700">{{ __('programs.edit') }}</a>
@endcan
@if($program->status->value === 'published')<a href="{{ route('programs.show', $program) }}" class="underline">{{ __('programs.details') }}</a>
@endif
@can('program.archive')
@if($program->status->value !== 'archived')<form method="POST" action="{{ route('admin.programs.archive', $program) }}" x-data @submit="if (!confirm(@js(__('programs.archive_confirm')))) $event.preventDefault()">
@csrf<button type="submit" class="text-red-700 underline">{{ __('programs.archive') }}</button></form>
@endif
@endcan</div></td></tr>

@empty<tr><td colspan="4" class="p-8 text-center">{{ __('programs.no_programs') }}</td></tr>
@endforelse
        </tbody></table></div>{{ $programs->links() }}
    </div>
</x-admin-layout>
