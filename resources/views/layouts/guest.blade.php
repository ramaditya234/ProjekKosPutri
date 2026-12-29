<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Masuk') — {{ config('app.name', 'Kost Putri Aisyah') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="relative min-h-screen bg-stone-950 bg-cover bg-center bg-fixed font-sans text-stone-950 antialiased" style="background-image: url('{{ asset('images/kos-bg.jpg') }}');">
    <div class="fixed inset-0 bg-black/45 backdrop-blur-[2px]" aria-hidden="true"></div>
    <div class="relative z-10 flex min-h-screen flex-col items-center justify-center px-4 py-10">
        {{-- Brand --}}
        <a href="{{ url('/') }}" class="mb-6 flex items-center gap-3">
            <div class="btn-aisya-dark flex h-12 w-12 items-center justify-center rounded-full border border-white/20 text-white">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
            </div>
            <div class="leading-tight drop-shadow-sm">
                <p class="font-display text-lg font-semibold text-white">Kost Putri Aisyah</p>
                <p class="text-xs text-white/80">Sistem Informasi Manajemen Kost</p>
            </div>
        </a>

        {{-- Kartu Form --}}
        <div class="w-full max-w-[476px] rounded-[20px] border border-neutral-200 bg-white px-5 pt-5 pb-8 shadow-[0px_9px_18px_0px_rgba(0,0,0,0.18),inset_0px_2px_4px_0px_rgba(255,255,255,0.18)] sm:px-7">
            @if(session()->hasAny(['success', 'error', 'warning', 'info']) || $errors->any())
                <div class="mb-5">
                    @include('partials.flash-alerts')
                </div>
            @endif

            @hasSection('content')
                @yield('content')
            @else
                {{ $slot ?? '' }}
            @endif
        </div>

        <p class="mt-6 text-center text-xs text-white/80 drop-shadow-sm">
            © {{ date('Y') }} Kost Putri Aisyah
        </p>
    </div>

    @stack('scripts')
</body>
</html>