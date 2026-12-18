@props([
    'name',
    'title' => null,
    'maxWidth' => 'lg',
    'show' => false,
])

@php
    $widths = [
        'sm'  => 'sm:max-w-sm',
        'md'  => 'sm:max-w-md',
        'lg'  => 'sm:max-w-lg',
        'xl'  => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
    ];
    $maxWidthClass = $widths[$maxWidth] ?? $widths['lg'];
@endphp

<div
    x-data="{ show: @js($show) }"
    x-init="$watch('show', value => document.body.classList.toggle('overflow-hidden', value))"
    x-on:open-modal.window="if ($event.detail === @js($name)) show = true"
    x-on:close-modal.window="if ($event.detail === @js($name)) show = false"
    x-on:close.stop="show = false"
    x-on:keydown.escape.window="if (show) show = false"
    x-show="show"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto px-4 py-6"
    role="dialog"
    aria-modal="true"
>
    {{-- Backdrop --}}
    <div
        x-show="show"
        x-transition.opacity.duration.200ms
        @click="show = false"
        class="fixed inset-0 bg-black/50"
    ></div>

    {{-- Kotak Modal --}}
    <div
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-2 sm:scale-95"
        class="relative z-10 w-full {{ $maxWidthClass }} overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-xl"
    >
        @if($title)
            <div class="flex items-center justify-between border-b border-neutral-200 px-5 py-4">
                <h3 class="font-display text-base font-semibold text-stone-950">{{ $title }}</h3>
                <button
                    type="button"
                    @click="show = false"
                    class="rounded-full p-1.5 text-neutral-400 transition hover:bg-neutral-100 hover:text-stone-950"
                    aria-label="Tutup modal"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        @endif

        <div class="p-5">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="flex items-center justify-end gap-2.5 border-t border-neutral-200 bg-neutral-50 px-5 py-3.5">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>