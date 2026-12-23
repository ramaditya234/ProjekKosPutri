@props([
    'routeName' => null,
    'active' => false,
    'label' => '',
])

@php
    $routeExists = $routeName && \Illuminate\Support\Facades\Route::has($routeName);
    $href = $routeExists ? route($routeName) : '#';
@endphp

<a
    href="{{ $href }}"
    @if(!$routeExists) title="Route {{ $routeName }} belum dibuat" @endif
    @class([
        'flex items-center gap-3.5 rounded-full px-4 py-3 font-display text-sm transition duration-150',
        'relative z-10 btn-aisya-dark border border-black/20 font-semibold text-white' => $active,
        'relative z-0 border border-transparent font-semibold text-neutral-600 hover:bg-neutral-100 hover:text-stone-950' => !$active,
        // biarkan baris opacity-60 / disabled sesuai versi yang sedang kamu pakai
    ])
>
    <span class="shrink-0 {{ $active ? 'text-white' : 'text-neutral-500' }}">
        {{ $slot }}
    </span>
    <span class="truncate">{{ $label }}</span>
</a>