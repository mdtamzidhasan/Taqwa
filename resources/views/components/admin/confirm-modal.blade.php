{{-- One per page (in the admin layout). Any <form data-confirm="…"> asks here before it is sent; see admin.js. --}}
<dialog id="admin-confirm" class="adm-dialog" aria-labelledby="admin-confirm-title" aria-describedby="admin-confirm-body"
        data-title="{{ __('admin.confirm_title') }}" data-button="{{ __('admin.confirm') }}">
    <div class="p-5">
        <div class="flex items-start gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-700"><x-icon name="warning" /></span>
            <div class="min-w-0">
                <h2 id="admin-confirm-title" data-title class="text-base font-semibold"></h2>
                <p id="admin-confirm-body" data-body class="mt-1 text-sm text-stone-600"></p>
            </div>
        </div>
        <form method="dialog" class="mt-5 flex flex-wrap justify-end gap-2">
            <x-admin.button type="submit" variant="secondary">{{ __('Cancel') }}</x-admin.button>
            <x-admin.button variant="danger" data-accept><span data-label></span></x-admin.button>
        </form>
    </div>
</dialog>
