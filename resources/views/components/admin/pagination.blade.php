@props(['paginator'])

@if ($paginator->total() > 0)
    <div {{ $attributes }}>{{ $paginator->onEachSide(1)->links('admin.partials.pagination') }}</div>
@endif
