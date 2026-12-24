@props([
    'href' => null,
    'label' => 'Edit',
    'type' => 'button',
])

@php
    $classes = 'h-8 px-2.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-emerald-50 hover:text-[#2E7D32] hover:border-emerald-200 inline-flex items-center gap-1 transition-colors whitespace-nowrap cursor-pointer';
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes, 'title' => 'Edit data']) }}>
        <span class="material-symbols-outlined text-[15px]">edit</span>
        <span>{{ $slot->isNotEmpty() ? $slot : $label }}</span>
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes, 'title' => 'Edit data']) }}>
        <span class="material-symbols-outlined text-[15px]">edit</span>
        <span>{{ $slot->isNotEmpty() ? $slot : $label }}</span>
    </button>
@endif
