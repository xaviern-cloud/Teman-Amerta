@props([
    'variant' => 'primary',
    'type' => 'button',
    'href' => null,
])

@php
    $baseClasses = 'amerta-btn relative overflow-hidden inline-flex items-center justify-center gap-2 rounded-lg px-5 py-3 text-sm font-semibold transition-all duration-150 ease-out hover:-translate-y-0.5 hover:shadow-neo-sm active:translate-y-0 active:scale-[0.98] active:shadow-none focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-amerta-primary/40 disabled:pointer-events-none disabled:opacity-40 sm:text-base';

    $variants = [
        'primary' => 'bg-amerta-primary text-white hover:bg-amerta-primary-hover',
        'secondary' => 'border border-amerta-border bg-transparent text-amerta-navy hover:bg-amerta-navy/5',
        'ghost' => 'bg-transparent text-amerta-muted hover:bg-amerta-navy/5 hover:text-amerta-navy',
        'outline' => 'border border-amerta-border bg-white text-amerta-navy hover:bg-amerta-surface',
        'yellow' => 'bg-amerta-soft text-amerta-navy hover:bg-amerta-border',
        'pink' => 'bg-amerta-pink text-white hover:brightness-95',
    ];

    $classes = $baseClasses . ' ' . ($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
