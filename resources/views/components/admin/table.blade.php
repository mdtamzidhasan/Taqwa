@props(['caption'])

{{-- Real table from md up; below that CSS turns each row into a card labelled by td[data-label]. --}}
<div {{ $attributes->merge(['class' => 'overflow-x-auto']) }}>
    <table class="adm-table" role="table">
        <caption class="sr-only">{{ $caption }}</caption>
        <thead role="rowgroup"><tr role="row">{{ $head }}</tr></thead>
        <tbody role="rowgroup">{{ $slot }}</tbody>
    </table>
</div>
