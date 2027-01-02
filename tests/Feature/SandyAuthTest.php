<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SandyAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || config('database.connections.sqlite.url')) {
            $this->markTestSkipped('Gunakan phpunit-sandy.xml dan SQLite dalam memori.');
        }
        $this->artisan('migrate')->assertSuccessful();
    }

    private function roles(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('role')->default('penghuni');
                $table->integer('penghuni_id')->nullable();
                $table->boolean('aktif')->default(true);
            });
        }
    }

    public function test_guest_forms_and_access(): void
    {
        $this->get('/login')->assertOk()->assertSee('Selamat datang kembali')->assertDontSee('Google');
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();
        $this->get('/profil')->assertRedirect('/login');
        $this->get('/akses/admin')->assertRedirect('/login');
    }

    public function test_registration_login_pending_and_logout(): void
    {
        $data = ['name' => 'Sandy', 'email' => 'Sandy@example.com', 'password' => 'password', 'password_confirmation' => 'password'];
        $this->post('/register', $data)->assertRedirect('/menunggu-pengaitan');
        $this->get('/menunggu-pengaitan')->assertOk();
        $this->assertGuest();
        $this->post('/register', $data)->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $data['email'], 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', $data)->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->get('/dashboard')->assertOk()->assertSee('Menunggu Pengaitan');
        $this->get('/akses/penyewa')->assertForbidden();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_cannot_self_assign_role_or_room(): void
    {
        $this->roles();
        $this->post('/register', ['name' => 'Sandy', 'email' => 'a@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'role' => 'admin', 'penghuni_id' => 9])->assertRedirect('/menunggu-pengaitan');
        $user = User::firstOrFail();
        $this->assertSame('penghuni', $user->role);
        $this->assertNull($user->penghuni_id);
        $this->actingAs($user)->get('/akses/admin')->assertForbidden();
        $this->get('/akses/penyewa')->assertForbidden();
    }

    public function test_role_boundaries(): void
    {
        $this->roles();
        $penghuniId = DB::table('penghuni')->insertGetId([
            'nama' => 'Penghuni Uji',
            'kontak' => '081200000000',
        ]);

        foreach (['pemilik', 'admin', 'penghuni'] as $role) {
            $user = User::factory()->create([
                'role' => $role,
                'penghuni_id' => $role === 'penghuni' ? $penghuniId : null,
            ]);
            $routeRole = $role === 'penghuni' ? 'penyewa' : $role;
            $this->actingAs($user)->get('/dashboard')->assertRedirect('/akses/'.$routeRole);
            $response = $this->get('/akses/'.$routeRole)->assertOk();

            $profile = $this->get(route('kos.profile'))->assertOk();
            $profile->assertSee('Profil '.ucfirst($routeRole));
            $profile->assertSee($routeRole === 'penyewa'
                ? 'Portal Penyewa'
                : 'Dashboard '.ucfirst($routeRole));

            if ($routeRole === 'penyewa') {
                $response->assertSee('Portal Penyewa');
            }
            $this->get($role === 'admin' ? '/akses/pemilik' : '/akses/admin')->assertForbidden();
        }
    }

    public function test_disabled_account(): void
    {
        $this->roles();
        $user = User::factory()->create(['aktif' => false]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_profile_password_and_identity(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/profil')->assertOk();
        $data = ['email' => 'new@example.com', 'name' => 'Sandy', 'password' => 'newPass123', 'password_confirmation' => 'newPass123'];
        $this->patch('/profil', $data + ['current_password' => 'invalid'])->assertSessionHasErrors('current_password');
        $this->patch('/profil', $data + ['current_password' => 'password'])->assertRedirect('/profil');
        $this->assertSame('new@example.com', $user->refresh()->email);
        $this->assertTrue(Hash::check('newPass123', $user->password));
    }

    public function test_password_recovery(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        $notice = Notification::sent($user, ResetPassword::class)->first();
        $this->assertNotNull($notice);
        $this->get('/reset-password/'.$notice->token)->assertOk();
        $data = ['email' => $user->email, 'token' => $notice->token, 'password' => 'newPass123', 'password_confirmation' => 'newPass123'];
        $this->post('/reset-password', $data)->assertRedirect('/login');
        $this->assertTrue(Hash::check('newPass123', $user->refresh()->password));
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
    }

    public function test_throttle(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', [])->assertSessionHasErrors('email');
        }
        $this->post('/login', [])->assertStatus(429);
    }

    public function test_db_kosputri_without_laravel_support_tables(): void
    {
        Schema::drop('password_reset_tokens');

        Notification::fake();
        $data = ['name' => 'Sandy', 'email' => 'sandy@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'role' => 'admin', 'penghuni_id' => 7];
        $this->post('/register', $data)->assertRedirect('/menunggu-pengaitan');
        $user = User::firstOrFail();
        $this->assertSame('penghuni', $user->role);
        $this->assertNull($user->penghuni_id);
        $this->post('/login', $data)->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertSee('Menunggu Pengaitan');
        $this->get('/akses/admin')->assertForbidden();
        $this->get('/profil')->assertSee('Sandy');
        $this->patch('/profil', ['name' => 'Sandy Baru', 'email' => 'baru@example.com', 'current_password' => 'password'])->assertRedirect('/profil');
        $this->assertSame('Sandy Baru', $user->refresh()->nama);
        $this->post('/logout');
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        $notice = Notification::sent($user, ResetPassword::class)->first();
        $this->assertNotNull($notice);
        $reset = ['email' => $user->email, 'token' => $notice->token, 'password' => 'Baru12345', 'password_confirmation' => 'Baru12345'];
        $this->post('/reset-password', $reset)->assertRedirect('/login');
        $this->post('/reset-password', $reset)->assertSessionHasErrors('email');
        $this->post('/login', $reset)->assertRedirect('/dashboard');
    }

    public function test_operational_route_role_boundaries(): void
    {
        $this->roles();
        $penghuniId = DB::table('penghuni')->insertGetId([
            'nama' => 'Penghuni Uji',
            'kontak' => '081200000000',
        ]);

        $penghuni = User::factory()->create([
            'role' => 'penghuni',
            'penghuni_id' => $penghuniId,
            'aktif' => true,
        ]);
        $pemilik = User::factory()->create([
            'role' => 'pemilik',
            'penghuni_id' => null,
            'aktif' => true,
        ]);
        $admin = User::factory()->create([
            'role' => 'admin',
            'penghuni_id' => null,
            'aktif' => true,
        ]);
        $adminNonaktif = User::factory()->create([
            'role' => 'admin',
            'penghuni_id' => null,
            'aktif' => false,
        ]);

        // 1. Guest wajib diarahkan ke login (302)
        foreach (['/penghuni', '/penyewaan', '/tagihan', '/admin/kamar', '/admin/laporan', '/pemilik/laporan', '/pemilik/dashboard'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        // 2. Penyewa/penghuni aktif ditolak semua (403)
        foreach (['/penghuni', '/penyewaan', '/tagihan', '/admin/kamar', '/admin/laporan', '/pemilik/laporan', '/pemilik/dashboard'] as $url) {
            $this->actingAs($penghuni)->get($url)->assertForbidden();
        }

        // 3. Pemilik: boleh baca /penyewaan, buka /pemilik/dashboard & /pemilik/laporan, ditolak operasional & /admin/laporan
        $this->actingAs($pemilik)->get('/penyewaan')->assertOk()->assertDontSee('Tambah Sewa');
        $this->actingAs($pemilik)->get('/pemilik/dashboard')->assertOk();
        $this->actingAs($pemilik)->get('/pemilik/laporan')->assertOk();
        foreach (['/penyewaan/create', '/penghuni', '/tagihan', '/admin/kamar', '/admin/laporan'] as $url) {
            $this->actingAs($pemilik)->get($url)->assertForbidden();
        }
        $this->actingAs($pemilik)->post('/penyewaan', [])->assertForbidden();

        // 4. Admin aktif: boleh operasional & /admin/laporan, ditolak /pemilik/dashboard & /pemilik/laporan
        foreach (['/penghuni', '/penyewaan', '/penyewaan/create', '/tagihan', '/admin/kamar', '/admin/laporan'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($admin)->get('/pemilik/laporan')->assertForbidden();
        $this->actingAs($admin)->get('/pemilik/dashboard')->assertForbidden();

        // 5. Admin nonaktif (aktif = false): wajib ditolak di semua rute (bukti CekRole tidak bocor)
        $this->actingAs($adminNonaktif)->get('/admin/kamar')->assertForbidden();
        $this->actingAs($adminNonaktif)->get('/penyewaan')->assertForbidden();
    }
}
