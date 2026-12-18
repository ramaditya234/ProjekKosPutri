@php
    $isAdminPanel = ($panel ?? 'admin') === 'admin';
    $pembayaranRouteExists = \Illuminate\Support\Facades\Route::has('admin.pembayaran.index');
    $profileRouteExists = \Illuminate\Support\Facades\Route::has('profile.edit');
    $pendingCount = (int) ($pendingVerifikasiCount ?? 0);
@endphp

<header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-black/10 bg-white px-4 sm:px-6 lg:px-10">
    <div class="flex min-w-0 items-center gap-3">
        <button
            type="button"
            @click="sidebarOpen = true"
            class="rounded-full p-2 text-neutral-600 transition hover:bg-neutral-100 lg:hidden"
            aria-label="Buka menu navigasi"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <div class="truncate">
            @hasSection('header')
                @yield('header')
            @elseif(isset($header))
                {{ $header }}
            @else
                <h1 class="truncate font-display text-lg font-semibold text-stone-950 sm:text-xl">
                    @yield('title', 'Dashboard')
                </h1>
            @endif
        </div>
    </div>

    <div class="flex shrink-0 items-center gap-2.5">
        @yield('topbar-actions')

        @if($isAdminPanel)
            <a
                href="{{ $pembayaranRouteExists ? route('admin.pembayaran.index') : '#' }}"
                title="{{ $pembayaranRouteExists ? 'Lihat antrean verifikasi pembayaran' : 'Route admin.pembayaran.index belum dibuat' }}"
                aria-label="Antrean verifikasi pembayaran"
                class="relative flex h-10 w-10 items-center justify-center rounded-full border border-black/15 text-stone-950 transition hover:bg-neutral-100"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                @if($pendingCount > 0)
                    <span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white">
                        {{ $pendingCount > 99 ? '99+' : $pendingCount }}
                    </span>
                @endif
            </a>
        @endif

        <a
            href="{{ $profileRouteExists ? route('profile.edit') : '#' }}"
            title="{{ $profileRouteExists ? 'Profil saya' : 'Route profile.edit belum dibuat' }}"
            aria-label="Profil pengguna"
            class="btn-aisya-dark flex h-10 w-10 items-center justify-center rounded-full text-white transition hover:opacity-90"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
        </a>
    </div>
</header>