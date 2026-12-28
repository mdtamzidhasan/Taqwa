<x-admin-layout :title="__('New Story')" :breadcrumbs="[[__('nav.news'), route('admin.news.index')], [__('New Story')]]">
    <x-admin.page-header :title="__('New Story')" :description="__('admin.news.create_description')" :back="route('admin.news.index')" :backLabel="__('nav.news')" />

    <form method="POST" action="{{ route('admin.news.store') }}" enctype="multipart/form-data">
        @csrf
        @include('admin.news._form', ['newsPost' => null, 'submitLabel' => __('Save as draft'), 'cancelUrl' => route('admin.news.index')])
    </form>
</x-admin-layout>
