@props([
    'label' => 'Hapus',
    'type' => 'button',
])

@php
    $classes = 'h-8 px-2.5 rounded-lg border border-rose-200 bg-white text-xs font-semibold text-rose-600 hover:bg-rose-50 inline-flex items-center gap-1 transition-colors whitespace-nowrap cursor-pointer';
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => $classes, 'title' => 'Hapus data']) }}>
    <span class="material-symbols-outlined text-[15px]">delete</span>
    <span>{{ $slot->isNotEmpty() ? $slot : $label }}</span>
</button>
