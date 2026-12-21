<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RequireKosRole;
use App\Http\Requests\KosAccountRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SandyAuthController extends Controller
{
    public function register(KosAccountRequest $request): RedirectResponse
    {
        $user = new User;
        $usesNama = Schema::hasColumn('users', 'nama');
        $user->setAttribute($usesNama ? 'nama' : 'name', $request->input('name'));
        $user->email = $request->input('email');
        $user->password = $request->input('password');
        if (Schema::hasColumn('users', 'role')) {
            $user->role = $usesNama ? 'penghuni' : config('kos_login.tenant_role', 'penyewa');
        }
        $user->save();

        return to_route('kos.waiting');
    }

    public function login(KosAccountRequest $request): RedirectResponse
    {
        if (! Auth::attemptWhen($request->only('email', 'password'), fn (User $user): bool => RequireKosRole::role($user) !== '')) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Email atau kata sandi salah, atau akun tidak aktif.']);
        }
        $request->session()->regenerate();

        return to_route('dashboard');
    }

    public function home(Request $request): View|RedirectResponse
    {
        $role = RequireKosRole::role($request->user());

        return $role === 'pending' ? view('sandy.account', ['screen' => 'pending']) : to_route('kos.'.$role);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }

    public function update(KosAccountRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->setAttribute(array_key_exists('nama', $user->getAttributes()) ? 'nama' : 'name', $request->input('name'));
        $user->email = $request->input('email');
        if ($user->isDirty('email') && array_key_exists('email_verified_at', $user->getAttributes())) {
            $user->email_verified_at = null;
        }
        if ($request->filled('password')) {
            $user->password = $request->password;
            $user->setRememberToken(Str::random(60));
        }
        $user->save();
        $request->session()->regenerate();

        return to_route('kos.profile')->with('status', 'Perubahan berhasil disimpan.');
    }

    private function broker(): PasswordBroker
    {
        $settings = config('auth.passwords.users');
        if (Schema::hasTable($settings['table'] ?? 'password_reset_tokens')) {
            return Password::broker('users');
        }

        $settings['driver'] = 'cache';
        $settings['store'] = config('cache.default');
        config(['auth.passwords.kos_cache' => $settings]);

        return Password::broker('kos_cache');
    }

    public function sendReset(KosAccountRequest $request): RedirectResponse
    {
        $this->broker()->sendResetLink($request->only('email'));

        return to_route('password.request')->with('status', 'Jika email terdaftar, tautan akan dikirim. Periksa juga folder spam.');
    }

    public function reset(KosAccountRequest $request): RedirectResponse
    {
        $status = $this->broker()->reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password): void {
            $user->password = $password;
            $user->setRememberToken(Str::random(60));
            $user->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET ? to_route('login')->with('status', 'Kata sandi berhasil diubah. Silakan masuk.') : back()->withErrors(['email' => 'Tautan tidak valid atau kedaluwarsa. Minta tautan baru.']);
    }
}
