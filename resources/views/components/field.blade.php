@props([
    'name',
    'label',
    'type' => 'text',
    'id' => null,
    'hint' => null,
    'value' => null,
])

@php
    $fieldId = $id ?? $name;
    $hasError = $errors->has($name);
    $describedBy = $hasError ? "{$fieldId}-error" : ($hint ? "{$fieldId}-hint" : null);
    $aria = $hasError ? ' aria-invalid="true"' : '';
    $aria .= $describedBy ? ' aria-describedby="' . $describedBy . '"' : '';
    $baseClass = 'w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white placeholder:text-slate-500 focus:ring-2 focus:ring-amber-700 focus:outline-none';
    $isRequired = $attributes->has('required');
    $attributes = $attributes->except(['id', 'class'])->merge(['class' => $baseClass . ' ' . $attributes->get('class', '')]);
@endphp

<div class="space-y-2">
    <label for="{{ $fieldId }}" class="block text-xs font-medium text-slate-700">{{ $label }}@if($isRequired)<span aria-hidden="true"> *</span>@endif</label>

    @if($type === 'select')
        <select id="{{ $fieldId }}" name="{{ $name }}" {!! $aria !!} {{ $attributes }}>{{ $slot }}</select>
    @elseif($type === 'textarea')
        <textarea id="{{ $fieldId }}" name="{{ $name }}" {!! $aria !!} {{ $attributes }}>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $fieldId }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" {!! $aria !!} {{ $attributes }}>
    @endif

    @if($hint)
        <p id="{{ $fieldId }}-hint" class="text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $fieldId }}-error" class="text-xs text-rose-600" role="alert">{{ $message }}</p>
    @enderror
</div>
