@php
    $profile = $screen === 'profile';
    [$title, $subtitle, $target, $submit] = match ($screen) {
        'login' => ['Selamat datang kembali','Masuk untuk melanjutkan ke akunmu.','login','Masuk'],
        'register' => ['Daftar akun penyewa','Admin akan mencocokkan data sewa.','register','Daftar'],
        'forgot' => ['Lupa kata sandi?','Masukkan email akunmu untuk menerima tautan pemulihan.','password.email','Kirim tautan'],
        'reset' => ['Atur ulang kata sandi','Gunakan kata sandi baru minimal 8 karakter.','password.update','Simpan kata sandi'],
        'profile' => ['Profil & Kata Sandi','Ubah informasi akun dan jaga keamanan akses.','kos.profile','Simpan perubahan'],
        'waiting','pending' => ['Menunggu Pengaitan',($screen === 'waiting' ? 'Pendaftaran berhasil. ' : '').'Admin akan mencocokkan identitasmu. Data sewa dan tagihan masih terkunci.',null,null],
        'access' => ['Akun '.ucfirst($role),'Selamat datang, '.auth()->user()->nama.'.',null,null],
    };
@endphp
@extends($screen === 'access' && ($role ?? null) === 'penyewa' ? 'layouts.penyewa' : 'layouts.guest')

@section('title', $title)

@push('scripts')
    <script defer src="{{ asset('sandy/auth.js') }}"></script>
@endpush

@section('content')
    <div class="flex flex-col gap-6">
        <div>
            <a
                href="{{ $profile ? route('dashboard') : url('/') }}"
                class="inline-flex items-center gap-2 font-display text-sm font-normal text-black transition hover:text-neutral-600"
            >
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                <span>{{ $profile ? 'Kembali' : 'Kembali ke Beranda' }}</span>
            </a>
        </div>

        <div>
            <h1 class="font-display text-3xl font-semibold leading-tight text-black sm:text-4xl">{{ $title }}</h1>
            <p class="mt-2 text-base font-normal leading-6 text-gray-600">{{ $subtitle }}</p>
        </div>

        @if(session('status'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @if($target)
            <form method="post" action="{{ route($target) }}" class="flex flex-col gap-4">
                @csrf
                @if($profile) @method('PATCH') @endif
                @if($screen === 'reset') <input type="hidden" name="token" value="{{ request()->route('token') }}"> @endif

                @if($profile || $screen === 'register')
                    <div class="flex flex-col gap-1.5">
                        <label for="name" class="font-display text-sm font-medium text-black">
                            {{ $profile ? 'Nama' : 'Nama lengkap' }}
                        </label>
                        <input
                            id="name"
                            name="name"
                            autocomplete="name"
                            required
                            maxlength="100"
                            placeholder="Masukkan nama lengkap"
                            value="{{ old('name', auth()->user()?->nama) }}"
                            class="h-12 w-full rounded-full border border-black/20 bg-white px-4 text-sm text-stone-950 placeholder:text-neutral-400 focus:border-stone-950 focus:outline-none focus:ring-2 focus:ring-stone-950/10"
                        >
                    </div>
                @endif

                <div class="flex flex-col gap-1.5">
                    <label for="email" class="font-display text-sm font-medium text-black">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        required
                        maxlength="100"
                        placeholder="Masukkan alamat email"
                        autocomplete="email"
                        value="{{ old('email', auth()->user()?->email ?? (is_string(request()->query('email')) ? request()->query('email') : '')) }}"
                        class="h-12 w-full rounded-full border border-black/20 bg-white px-4 text-sm text-stone-950 placeholder:text-neutral-400 focus:border-stone-950 focus:outline-none focus:ring-2 focus:ring-stone-950/10"
                    >
                </div>

                @if($profile)
                    @include('sandy.secret', ['key' => 'current_password', 'label' => 'Kata sandi saat ini', 'current' => true])
                @endif

                @if($screen !== 'forgot')
                    <div class="flex flex-col gap-1.5">
                        @include('sandy.secret', ['key' => 'password', 'label' => $profile || $screen === 'reset' ? 'Kata sandi baru' : 'Kata Sandi', 'current' => $screen === 'login'])
                        @if($screen === 'login')
                            <div class="flex justify-end pt-0.5">
                                <a href="{{ route('password.request') }}" class="text-sm font-normal text-neutral-500 transition hover:text-black">
                                    Lupa kata sandi?
                                </a>
                            </div>
                        @else
                            @include('sandy.secret', ['key' => 'password_confirmation', 'label' => 'Konfirmasi Kata Sandi', 'current' => false])
                            @if($profile)
                                <small class="text-xs text-neutral-500">Kosongkan kedua kolom terakhir jika kata sandi tetap sama.</small>
                            @endif
                        @endif
                    </div>
                @endif

                <button
                    type="submit"
                    class="btn-aisya-dark mt-2 inline-flex h-11 w-full cursor-pointer items-center justify-center rounded-full border border-black/60 px-5 font-display text-base font-medium text-white transition hover:opacity-90"
                >
                    {{ $submit }}
                </button>
            </form>
        @endif

        @if($screen === 'login' || $screen === 'register')
            <div class="flex items-center gap-3">
                <div class="h-px flex-1 bg-neutral-300"></div>
                <span class="font-display text-sm font-medium text-neutral-400">
                    {{ $screen === 'login' ? 'Belum punya akun?' : 'Sudah punya akun?' }}
                </span>
                <div class="h-px flex-1 bg-neutral-300"></div>
            </div>

            <a
                href="{{ $screen === 'login' ? route('register') : route('login') }}"
                class="inline-flex h-11 w-full items-center justify-center rounded-full border border-black/15 bg-stone-50 px-5 font-display text-sm font-medium text-black transition hover:bg-neutral-100"
            >
                {{ $screen === 'login' ? 'Daftar akun baru' : 'Masuk ke akun' }}
            </a>
        @elseif($profile)
            <div class="text-center">
                <a href="{{ route('dashboard') }}" class="text-sm font-medium text-neutral-600 underline underline-offset-4 hover:text-black">
                    Batal
                </a>
            </div>
        @elseif(in_array($screen, ['access', 'pending']))
            <div class="flex flex-col gap-3">
                <a
                    href="{{ route('kos.profile') }}"
                    class="btn-aisya-dark inline-flex h-11 w-full items-center justify-center rounded-full border border-black/60 px-5 font-display text-base font-medium text-white transition hover:opacity-90"
                >
                    Profil &amp; Kata Sandi
                </a>
                <form method="post" action="{{ route('logout') }}" class="text-center">
                    @csrf
                    <button type="submit" class="cursor-pointer text-sm font-medium text-red-700 underline underline-offset-4 hover:text-red-800">
                        Keluar
                    </button>
                </form>
            </div>
        @else
            <div class="text-center">
                <a href="{{ route('login') }}" class="text-sm font-medium text-neutral-600 underline underline-offset-4 hover:text-black">
                    Kembali ke Masuk
                </a>
            </div>
        @endif
    </div>
@endsection
