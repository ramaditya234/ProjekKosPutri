@php
    $profile = $screen === 'profile';
    [$title, $subtitle, $target, $submit] = match ($screen) {
        'login' => ['Selamat datang kembali','Masuk untuk melanjutkan ke akunmu.','login','Masuk'],
        'register' => ['Daftar akun penyewa','Admin akan mencocokkan data sewa.','register','Daftar'],
        'forgot' => ['Lupa kata sandi?','Masukkan email akunmu untuk menerima tautan pemulihan.','password.email','Kirim tautan'],
        'reset' => ['Atur ulang kata sandi','Gunakan kata sandi baru minimal 8 karakter.','password.update','Simpan kata sandi'],
        'profile' => ['Profil & Kata Sandi','Ubah informasi akun dan jaga keamanan akses.','kos.profile','Simpan perubahan'],
        'waiting','pending' => ['Menunggu Pengaitan',($screen === 'waiting' ? 'Pendaftaran berhasil. ' : '').'Admin akan mencocokkan identitasmu. Data sewa dan tagihan masih terkunci.',null,null],
        'access' => ['Akun '.ucfirst($role),'Selamat datang, '.(auth()->user()->nama ?? auth()->user()->name).'.',null,null],
    };
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | Kos Putri Aisyah</title>
    <link rel="stylesheet" href="{{ asset('sandy/auth.css') }}">
    <script defer src="{{ asset('sandy/auth.js') }}"></script>
</head>
<body>
<main>
    <a class="back" href="{{ $profile ? route('dashboard') : url('/') }}"><span aria-hidden="true">←</span> {{ $profile ? 'Kembali' : 'Kembali ke Beranda' }}</a>
    <h1>{{ $title }}</h1>
    <p>{{ $subtitle }}</p>
    @if(session('status')) <p class="notice" role="status">{{ session('status') }}</p> @endif
    @if($errors->any())
        <div class="errors" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif
    @if($target)
        <form method="post" action="{{ route($target) }}">
            @csrf
            @if($profile) @method('PATCH') @endif
            @if($screen === 'reset') <input type="hidden" name="token" value="{{ request()->route('token') }}"> @endif
            @if($profile || $screen === 'register')
                <label for="name">{{ $profile ? 'Nama' : 'Nama lengkap' }}</label>
                <input id="name" name="name" autocomplete="name" required maxlength="100" placeholder="Masukkan nama lengkap" value="{{ old('name',auth()->user()?->nama ?? auth()->user()?->name) }}">
            @endif
            <label for="email">Email</label>
            <input id="email" type="email" name="email" required maxlength="100" placeholder="Masukkan email" autocomplete="email" value="{{ old('email',auth()->user()?->email ?? (is_string(request()->query('email')) ? request()->query('email') : '')) }}">
            @if($profile)
                @include('sandy.secret',['key'=>'current_password','label'=>'Kata sandi saat ini','current'=>true])
            @endif
            @if($screen !== 'forgot')
                @include('sandy.secret',['key'=>'password','label'=>$profile || $screen==='reset' ? 'Kata sandi baru' : 'Kata Sandi','current'=>$screen==='login'])
                @if($screen === 'login')
                    <a class="forgot" href="{{ route('password.request') }}">Lupa kata sandi?</a>
                @else
                    @include('sandy.secret',['key'=>'password_confirmation','label'=>'Konfirmasi Kata Sandi','current'=>false])
                    @if($profile)<small>Kosongkan kedua kolom terakhir jika kata sandi tetap sama.</small>@endif
                @endif
            @endif
            <button class="primary">{{ $submit }}</button>
        </form>
    @endif
    <footer>
        @if($screen === 'login') Belum punya akun? <a href="{{ route('register') }}">Daftar</a>
        @elseif($screen === 'register') Sudah punya akun? <a href="{{ route('login') }}">Masuk</a>
        @elseif($profile) <a href="{{ route('dashboard') }}">Batal</a>
        @elseif(in_array($screen,['access','pending']))
            <a class="primary" href="{{ route('kos.profile') }}">Profil & Kata Sandi</a>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="link">Keluar</button></form>
        @else <a href="{{ route('login') }}">Kembali ke Masuk</a>
        @endif
    </footer>
</main>
</body>
</html>
