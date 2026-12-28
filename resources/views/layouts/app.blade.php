{{-- Member area. Same shell and components as the admin panel, with the member menu. --}}
<x-admin.shell member :title="$title" :breadcrumbs="$breadcrumbs">{{ $slot }}</x-admin.shell>
