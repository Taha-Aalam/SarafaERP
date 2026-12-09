@props([
    'size' => 24,
    'variant' => 'dark',
])

@php
    $accent = $variant === 'light' ? '#B45309' : '#FBBF24';
    $px = (int) $size;
@endphp

<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="{{ $px }}" height="{{ $px }}" fill="none" stroke="currentColor" stroke-width="11" stroke-linecap="round" aria-hidden="true" focusable="false" {{ $attributes->merge(['class' => 'shrink-0 inline-block']) }}><path d="M73 27C61 13 35 15 30 32c-4 14 9 20 22 25 14 6 23 12 19 27-3 16-38 15-46-4"/><rect x="56" y="47.5" width="30" height="5" rx="2.5" fill="{{ $accent }}" stroke="none"/><circle cx="73" cy="27" r="5.5" fill="{{ $accent }}" stroke="none"/></svg>
