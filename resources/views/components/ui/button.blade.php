@props([
    'variant' => 'primary',
    'type' => 'button',
    'href' => null,
    'loading' => false,
    'loadingText' => 'Memproses...',
    'disabled' => false,
])

@php
    $base = 'inline-flex min-h-11 items-center justify-center gap-2 text-sm transition-colors duration-150 motion-reduce:transition-none cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2 disabled:bg-[var(--border)] disabled:text-[var(--text-muted)] disabled:border-[var(--border)] disabled:cursor-not-allowed';

    $variants = [
        'primary' => 'rounded-full px-5 py-2.5 font-semibold bg-[var(--accent)] text-[var(--base)] shadow-[var(--shadow-soft)] hover:bg-[var(--accent-hover)]',
        'secondary' => 'rounded-full px-5 py-2.5 font-semibold bg-[var(--base)] text-[var(--text)] border border-[var(--border-control)] hover:border-[var(--border-control-hover)] hover:bg-[var(--surface)]',
        'ghost' => 'rounded-full px-4 py-2.5 font-semibold bg-transparent text-[var(--accent)] hover:bg-[var(--accent-tint)]',
        'danger' => 'rounded-full px-5 py-2.5 font-semibold bg-[var(--error)] text-[var(--base)] shadow-[var(--shadow-soft)] hover:bg-[var(--error-hover)]',
        'link' => 'rounded-[6px] px-0 py-2.5 font-medium bg-transparent text-[var(--accent)] hover:underline focus-visible:underline',
    ];

    $classes = $base . ' ' . ($variants[$variant] ?? $variants['primary']);
    $isDisabled = $disabled || $loading;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button
        type="{{ $type }}"
        @if ($isDisabled) disabled @endif
        @if ($loading) aria-busy="true" @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        @if ($loading)
            <x-lucide-loader-2 class="size-4 shrink-0 animate-spin motion-reduce:animate-none" aria-hidden="true" />
            <span>{{ $loadingText }}</span>
        @else
            {{ $slot }}
        @endif
    </button>
@endif
