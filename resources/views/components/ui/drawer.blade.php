@props([
    'label' => 'Panel navigasi dan filter peta',
    'initiallyOpen' => true,
])

@php
    $drawerBodyId = ($attributes->get('id') ?? 'drawer').'-body';
@endphp

<aside
    x-data="{
        open: @js($initiallyOpen),
        touchStartY: null,
        onTouchStart(e) {
            this.touchStartY = e.touches?.[0]?.clientY ?? null;
        },
        onTouchEnd(e) {
            if (this.touchStartY === null) return;
            const endY = e.changedTouches?.[0]?.clientY ?? this.touchStartY;
            const dy = endY - this.touchStartY;
            this.touchStartY = null;
            if (dy > 36) this.open = false;
            else if (dy < -36) this.open = true;
        }
    }"
    x-on:open-map-drawer.window="open = true"
    x-on:close-map-drawer.window="open = false"
    x-on:toggle-map-drawer.window="open = !open"
    aria-label="{{ $label }}"
    {{ $attributes->merge(['class' => 'pointer-events-none fixed inset-x-3 bottom-[max(0.75rem,env(safe-area-inset-bottom))] z-20 flex flex-col md:inset-x-auto md:top-4 md:bottom-4 md:left-4 md:w-[400px]']) }}
>
    <div
        @touchstart.passive="onTouchStart($event)"
        @touchend.passive="onTouchEnd($event)"
        class="pointer-events-auto rounded-[20px] border border-[var(--border)] bg-[var(--base)] px-4 pb-3 pt-2.5 shadow-[var(--shadow)] md:pt-3"
    >
        {{-- Handle Geser Bottom-Sheet Khusus Mobile --}}
        <div class="mb-2 flex justify-center md:hidden" aria-hidden="true">
            <span class="h-1 w-10 rounded-full bg-[var(--border-control)]/45"></span>
        </div>

        <div class="flex items-center justify-between gap-2">
            <div class="min-w-0 flex-1">
                {{ $header ?? '' }}
            </div>
            <button
                type="button"
                id="btn-toggle-drawer"
                @click="open = !open"
                :aria-expanded="open.toString()"
                aria-controls="{{ $drawerBodyId }}"
                :aria-label="open ? 'Tutup panel daftar dan filter puskesmas' : 'Buka panel daftar dan filter puskesmas'"
                class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-full border border-[var(--border)] bg-[var(--base)] text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--surface)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
            >
                <x-lucide-chevron-down x-show="open" class="size-5 md:hidden" aria-hidden="true" />
                <x-lucide-chevron-up x-show="!open" x-cloak class="size-5 md:hidden" aria-hidden="true" />
                <x-lucide-panel-left-close x-show="open" class="hidden size-5 md:block" aria-hidden="true" />
                <x-lucide-panel-left-open x-show="!open" x-cloak class="hidden size-5 md:block" aria-hidden="true" />
            </button>
        </div>
    </div>

    <div
        id="{{ $drawerBodyId }}"
        x-show="open"
        x-transition.duration.150ms
        class="pointer-events-auto mt-2.5 flex max-h-[min(46dvh,calc(100dvh-16rem))] flex-col overflow-y-auto overscroll-y-contain rounded-[20px] border border-[var(--border)] bg-[var(--base)] p-4 shadow-[var(--shadow)] md:max-h-full md:flex-1"
    >
        {{ $slot }}
    </div>
</aside>
