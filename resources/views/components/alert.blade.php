@props([
    'type' => 'info',
    'title' => null,
    'dismissible' => true,
])

@php
    $styles = [
        'success' => [
            'wrapper' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
            'icon' => 'text-emerald-600',
            'button' => 'text-emerald-600 hover:bg-emerald-100',
            'path' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        'error' => [
            'wrapper' => 'border-rose-200 bg-rose-50 text-rose-800',
            'icon' => 'text-rose-600',
            'button' => 'text-rose-600 hover:bg-rose-100',
            'path' => 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        'warning' => [
            'wrapper' => 'border-amber-200 bg-amber-50 text-yellow-800',
            'icon' => 'text-yellow-700',
            'button' => 'text-yellow-700 hover:bg-amber-100',
            'path' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
        ],
        'info' => [
            'wrapper' => 'border-neutral-200 bg-white text-stone-800',
            'icon' => 'text-stone-700',
            'button' => 'text-neutral-500 hover:bg-neutral-100',
            'path' => 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
    ];

    $style = $styles[$type] ?? $styles['info'];
@endphp

<div
    x-data="{ show: true }"
    x-show="show"
    x-cloak
    x-transition.opacity.duration.200ms
    role="alert"
    {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-2xl border px-4 py-3 text-sm ' . $style['wrapper']]) }}
>
    <svg class="mt-0.5 h-5 w-5 shrink-0 {{ $style['icon'] }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $style['path'] }}" />
    </svg>

    <div class="min-w-0 flex-1">
        @if($title)
            <p class="font-display font-semibold">{{ $title }}</p>
        @endif
        <div class="{{ $title ? 'mt-0.5' : '' }}">
            {{ $slot }}
        </div>
    </div>

    @if($dismissible)
        <button
            type="button"
            @click="show = false"
            class="shrink-0 rounded-full p-1 transition {{ $style['button'] }}"
            aria-label="Tutup notifikasi"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    @endif
</div>