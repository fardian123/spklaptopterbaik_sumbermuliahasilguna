@props(['field', 'label', 'sort' => null, 'dir' => 'asc'])

@php
    $active = $sort === $field;
    $next = ($active && $dir === 'asc') ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['sort' => $field, 'dir' => $next, 'page' => null]);
@endphp

<th scope="col" aria-sort="{{ $active ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' }}">
    <a href="{{ $url }}" class="text-reset text-decoration-none">
        {{ $label }}@if ($active) <i class="bi {{ $dir === 'asc' ? 'bi-caret-up-fill' : 'bi-caret-down-fill' }}" aria-hidden="true"></i>@endif
    </a>
</th>