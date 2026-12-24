@props([
    'href' => null,
    'icon' => 'add',
    'label' => 'Tambah',
    'type' => 'button',
])

@php
    $classes = 'h-10 px-4 rounded-xl bg-[#2E7D32] hover:bg-[#1B5E20] text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 shadow-sm transition-colors whitespace-nowrap flex-shrink-0 cursor-pointer';
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        <span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>
        <span>{{ $slot->isNotEmpty() ? $slot : $label }}</span>
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        <span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>
        <span>{{ $slot->isNotEmpty() ? $slot : $label }}</span>
    </button>
@endif
