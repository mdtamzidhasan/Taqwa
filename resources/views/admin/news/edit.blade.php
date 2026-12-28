<x-admin-layout :title="__('Edit Story')" :breadcrumbs="[[__('nav.news'), route('admin.news.index')], [\Illuminate\Support\Str::limit($newsPost->title_en, 40), route('admin.news.show', $newsPost)], [__('Edit')]]">
    <x-admin.page-header :title="__('Edit Story')" :description="$newsPost->title_en" :back="route('admin.news.show', $newsPost)" :backLabel="__('Story Details')" />

    <form method="POST" action="{{ route('admin.news.update', $newsPost) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.news._form', ['newsPost' => $newsPost, 'submitLabel' => __('Save changes'), 'cancelUrl' => route('admin.news.show', $newsPost)])
    </form>
</x-admin-layout>
