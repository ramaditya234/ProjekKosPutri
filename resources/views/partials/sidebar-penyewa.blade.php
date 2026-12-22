@php
    $user = auth()->user();
@endphp

<div class="flex h-full flex-col border-r border-neutral-200 bg-white lg:shadow-[8px_0_32px_rgba(0,0,0,0.04)]">
    {{-- Brand --}}
    <div class="flex h-20 items-center justify-between border-b border-black/10 px-5">
        <a href="{{ \Illuminate\Support\Facades\Route::has('penyewa.dashboard') ? route('penyewa.dashboard') : '#' }}" class="flex min-w-0 items-center gap-3">
            <div class="btn-aisya-dark flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-white">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
            </div>
            <div class="min-w-0 leading-tight">
                <p class="truncate font-display text-base font-semibold text-stone-950">Kos Putri Aisya</p>
                <p class="truncate text-xs text-black/60">Portal Penyewa</p>
            </div>
        </a>

        <button
            type="button"
            @click="sidebarOpen = false"
            class="rounded-full p-1.5 text-neutral-500 transition hover:bg-neutral-100 lg:hidden"
            aria-label="Tutup menu"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    {{-- Navigasi Ringkas Penyewa --}}
    <nav class="flex-1 space-y-1.5 overflow-y-auto px-4 py-5">
        <x-sidebar-link routeName="penyewa.dashboard" :active="request()->routeIs('penyewa.dashboard')" label="Dashboard">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
            </svg>
        </x-sidebar-link>

        <x-sidebar-link routeName="penyewa.tagihan.index" :active="request()->routeIs('penyewa.tagihan.*', 'penyewa.pembayaran.*')" label="Tagihan & Pembayaran">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
        </x-sidebar-link>

        <x-sidebar-link routeName="penyewa.kamar.index" :active="request()->routeIs('penyewa.kamar.*')" label="Kamar Saya & Tata Tertib">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
            </svg>
        </x-sidebar-link>
    </nav>

    {{-- Profil & Keluar --}}
    <div class="space-y-1.5 border-t border-black/10 p-4">
        <div class="px-3 pb-1">
            <p class="truncate font-display text-sm font-semibold text-stone-950">{{ $user?->nama ?? 'Penyewa Demo' }}</p>
            <p class="text-xs text-neutral-500">Penyewa</p>
        </div>

        <x-sidebar-link routeName="kos.profile" :active="request()->routeIs('kos.profile')" label="Profil">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
        </x-sidebar-link>

        @if(\Illuminate\Support\Facades\Route::has('logout'))
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="flex w-full items-center gap-3.5 rounded-full px-4 py-3 font-display text-sm font-semibold text-red-700 transition hover:bg-red-50"
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        @endif
    </div>
</div>