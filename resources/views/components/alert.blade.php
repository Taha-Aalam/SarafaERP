@props(['tone' => 'success'])

@php
    $role = $tone === 'error' ? 'alert' : 'status';
    $toneClass = $tone === 'error'
        ? 'bg-rose-50 border-rose-200 text-rose-800'
        : 'bg-emerald-50 border-emerald-200 text-emerald-800';
@endphp

<div role="{{ $role }}" {{ $attributes->merge(['class' => "mb-4 border {$toneClass} px-4 py-3 rounded-lg text-sm"]) }}>
    {{ $slot }}
</div>
