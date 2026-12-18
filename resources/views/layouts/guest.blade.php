<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Masuk') — {{ config('app.name', 'Kos Putri Aisya') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen bg-neutral-100 font-sans text-stone-950 antialiased">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        {{-- Brand --}}
        <a href="{{ url('/') }}" class="mb-6 flex items-center gap-3">
            <div class="btn-aisya-dark flex h-12 w-12 items-center justify-center rounded-full text-white">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
            </div>
            <div class="leading-tight">
                <p class="font-display text-lg font-semibold text-stone-950">Kos Putri Aisya</p>
                <p class="text-xs text-black/60">Sistem Informasi Manajemen Kos</p>
            </div>
        </a>

        {{-- Kartu Form --}}
        <div class="w-full max-w-md rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8">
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

        <p class="mt-6 text-center text-xs text-neutral-500">
            © {{ date('Y') }} Kos Putri Aisya
        </p>
    </div>

    @stack('scripts')
</body>
</html>