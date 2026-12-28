<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Verifikasi\Pemeriksaan;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VerifikasiPembayaranTest extends TestCase
{
    private User $admin;

    private string $url = '/admin/verifikasi/10';

    protected function setUp(): void
    {
        parent::setUp();
        // Gunakan koneksi khusus setiap tes, terpisah dari konfigurasi database aplikasi.
        $nama = 'verifikasi_test';
        config([
            'database.connections.'.$nama => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'verifikasi.koreksi' => false,
            'session.driver' => 'array',
            'cache.default' => 'array',
        ]);
        DB::purge($nama);
        DB::setDefaultConnection($nama);
        $db = DB::connection();
        if ($db->getDriverName() !== 'sqlite' || $db->getDatabaseName() !== ':memory:'
            || $db->selectOne('PRAGMA database_list')->file !== '') {
            $this->fail('Tes dihentikan karena koneksi SQLite dalam memori tidak aktif.');
        }

        Storage::fake('local');
        Storage::disk('local')->put('bukti-transfer/test.pdf', "%PDF-1.4\n%%EOF");
        $db->unprepared(<<<'SQL'
CREATE TABLE users(id INTEGER PRIMARY KEY,nama TEXT,role TEXT,aktif INTEGER,penghuni_id INTEGER);
CREATE TABLE kamar(id INTEGER PRIMARY KEY,kode TEXT);
CREATE TABLE penghuni(id INTEGER PRIMARY KEY,nama TEXT);
CREATE TABLE penyewaan(id INTEGER PRIMARY KEY,kamar_id INTEGER,penghuni_id INTEGER);
CREATE TABLE tagihan(id INTEGER PRIMARY KEY,penyewaan_id INTEGER,nominal INTEGER,status_tagihan TEXT,periode_mulai TEXT,periode_akhir TEXT,jatuh_tempo TEXT);
CREATE TABLE pembayaran(id INTEGER PRIMARY KEY,tagihan_id INTEGER,users_id INTEGER,nominal INTEGER,tgl_transfer TEXT,status TEXT,bukti_tf TEXT,metode_pembayaran TEXT);
CREATE TABLE riwayat_verif(id INTEGER PRIMARY KEY,pembayaran_id INTEGER,users_id INTEGER,status_awal TEXT,status_akhir TEXT,alasan TEXT,created_at TEXT);
INSERT INTO users VALUES(1,'Admin Kos','admin',1,NULL),(2,'Rani','penghuni',1,6);
INSERT INTO penghuni VALUES(6,'Rani');
INSERT INTO kamar VALUES(3,'K-19');
INSERT INTO penyewaan VALUES(4,3,6);
INSERT INTO tagihan VALUES(5,4,800000,'menunggu_verifikasi','2026-12-01','2026-12-31','2026-12-05');
INSERT INTO pembayaran VALUES(10,5,2,800000,'2026-12-04','menunggu','bukti-transfer/test.pdf','Transfer Bank QA');
SQL);
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 7)->setTime(12, 0));
        $this->admin = User::findOrFail(1);

        // Gunakan sesi dan token yang sama untuk seluruh permintaan dalam satu tes.
        $this->startSession();
        $sesi = $this->app['session']->driver();
        $this->withCookie($sesi->getName(), $sesi->getId());
        $this->withHeader('X-CSRF-TOKEN', $sesi->token());
    }

    private function data(string $aksi = 'diterima', ?string $alasan = null): array
    {
        $svc = app(Pemeriksaan::class);

        return ['keputusan' => $aksi, 'alasan' => $alasan, 'versi' => $svc->versi($svc->daftar()->where('p.id', 10)->firstOrFail())];
    }

    public function test_hanya_admin_aktif(): void
    {
        $this->get('/admin/verifikasi')->assertRedirect(route('login'));
        $this->actingAs(User::findOrFail(2))->get($this->url)->assertForbidden();
        $this->get($this->url.'/bukti')->assertForbidden();
        $this->post($this->url, $this->data())->assertForbidden();
        $this->admin->aktif = 0;
        $this->actingAs($this->admin)->get('/admin/verifikasi')->assertForbidden();
    }

    public function test_tampilan_filter_dan_bukti(): void
    {
        $this->actingAs($this->admin);
        $this->get('/admin/verifikasi?q=Rani')->assertOk()->assertSee('K-19');
        $this->get('/admin/verifikasi?status=diterima')->assertOk()->assertDontSee('K-19');
        $this->get($this->url)->assertOk()->assertSee('Rp800.000');
        $this->get($this->url.'/bukti')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get('/admin/verifikasi/999')->assertNotFound();
    }

    public function test_pesan_bukti_tidak_tersedia_mengikuti_status_pengajuan(): void
    {
        $this->actingAs($this->admin);
        DB::table('pembayaran')->where('id', 10)->update(['bukti_tf' => null]);
        $this->get($this->url)->assertOk()
            ->assertSee('Pengajuan ini tidak dapat disetujui.');

        foreach (['diterima', 'ditolak'] as $status) {
            DB::table('pembayaran')->where('id', 10)->update(['status' => $status]);
            $this->get($this->url)->assertOk()
                ->assertSee('Lampiran bukti transfer tidak tersedia.')
                ->assertDontSee('Pengajuan ini tidak dapat disetujui.');
        }
    }

    public function test_detail_metode_dan_waktu_verifikasi_wib(): void
    {
        DB::table('riwayat_verif')->insert([
            'pembayaran_id' => 10, 'users_id' => 1,
            'status_awal' => 'menunggu', 'status_akhir' => 'ditolak',
            'created_at' => '2026-12-27 21:19:07',
        ]);
        DB::table('pembayaran')->where('id', 10)->update(['status' => 'ditolak']);

        $this->actingAs($this->admin)->get($this->url)->assertOk()
            ->assertSee('Transfer Bank QA')
            ->assertSee('28/12/2026 04:19:07 WIB');

        DB::table('pembayaran')->where('id', 10)->update(['metode_pembayaran' => null]);
        $this->get($this->url)->assertOk()->assertSee('Tidak tersedia');
    }

    public function test_setuju_dan_cegah_pengiriman_ganda(): void
    {
        $input = $this->data() + ['users_id' => 2, 'nominal' => 1];
        $this->actingAs($this->admin)->post($this->url, $input)->assertSessionHasNoErrors()->assertRedirect($this->url);
        $this->assertDatabaseHas('tagihan', ['status_tagihan' => 'lunas']);
        $this->assertDatabaseHas('pembayaran', ['status' => 'diterima']);
        $this->assertDatabaseHas('riwayat_verif', ['users_id' => 1, 'status_awal' => 'menunggu', 'status_akhir' => 'diterima']);
        $this->post($this->url, $input)->assertSessionHasErrors('keputusan');
        $this->assertDatabaseCount('riwayat_verif', 1);
        $this->get($this->url)->assertSee('Koreksi belum diaktifkan');
        $this->post($this->url, $this->data('ditolak', 'Koreksi'))->assertForbidden();
    }

    public function test_tolak_wajib_alasan_dan_cek_tunggakan(): void
    {
        $this->actingAs($this->admin)->post($this->url, $this->data('ditolak'))->assertSessionHasErrors('keputusan');
        $this->post($this->url, $this->data('ditolak', 'Tidak ada mutasi'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('riwayat_verif', ['alasan' => 'Tidak ada mutasi']);
        $this->assertDatabaseHas('tagihan', ['status_tagihan' => 'terlambat']);
    }

    public function test_belum_lewat_tempo(): void
    {
        DB::table('tagihan')->update(['jatuh_tempo' => '2026-12-07']);
        $this->actingAs($this->admin)->post($this->url, $this->data('ditolak', 'Tidak terbaca'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tagihan', ['status_tagihan' => 'belum_bayar']);
    }

    public function test_koreksi_menyimpan_riwayat_awal(): void
    {
        config(['verifikasi.koreksi' => true]);
        $this->actingAs($this->admin)->post($this->url, $this->data())->assertSessionHasNoErrors();
        $this->post($this->url, $this->data('ditolak'))->assertSessionHasErrors('keputusan');
        $this->post($this->url, $this->data('ditolak', 'Mutasi berbeda'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tagihan', ['status_tagihan' => 'terlambat']);
        $this->assertDatabaseHas('riwayat_verif', ['status_awal' => 'diterima', 'status_akhir' => 'ditolak']);
        $this->post($this->url, $this->data('diterima', 'Mutasi dikonfirmasi'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tagihan', ['status_tagihan' => 'lunas']);
        $this->assertDatabaseCount('riwayat_verif', 3);
    }

    public function test_nominal_tidak_sesuai_dan_akun_berbeda(): void
    {
        $this->actingAs($this->admin);
        foreach ([400000, 800001, 0] as $nominal) {
            DB::table('pembayaran')->update(['nominal' => $nominal]);
            $this->post($this->url, $this->data())->assertSessionHasErrors('keputusan');
        }
        DB::table('pembayaran')->update(['nominal' => 800000, 'users_id' => 1]);
        $this->post($this->url, $this->data())->assertSessionHasErrors('keputusan');
        $this->assertDatabaseCount('riwayat_verif', 0);
    }

    public function test_bukti_berubah_atau_tidak_aman(): void
    {
        $input = $this->data();
        Storage::disk('local')->put('bukti-transfer/test.pdf', "%PDF-1.4\nbaru");
        $this->actingAs($this->admin)->post($this->url, $input)->assertSessionHasErrors('keputusan');
        foreach (['../rahasia.pdf', 'bukti-transfer/hilang.jpg', 'bukti-transfer/data.svg'] as $path) {
            DB::table('pembayaran')->update(['bukti_tf' => $path]);
            $this->get($this->url.'/bukti')->assertNotFound();
            $this->post($this->url, $this->data())->assertSessionHasErrors('keputusan');
        }
    }

    public function test_dua_pengajuan_aktif(): void
    {
        DB::table('pembayaran')->insert(['id' => 11, 'tagihan_id' => 5, 'status' => 'menunggu']);
        $this->actingAs($this->admin)->post($this->url, $this->data())->assertSessionHasErrors('keputusan');
        $this->assertDatabaseCount('riwayat_verif', 0);
    }

    public function test_audit_gagal_membatalkan_semua_perubahan(): void
    {
        DB::unprepared("CREATE TRIGGER gagal BEFORE INSERT ON riwayat_verif BEGIN SELECT RAISE(ABORT, 'audit gagal'); END");
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($this->admin)->post($this->url, $this->data());
            $this->fail('Audit semestinya gagal');
        } catch (QueryException $e) {
            $this->assertStringContainsString('audit gagal', $e->getMessage());
        }
        $this->assertDatabaseHas('pembayaran', ['status' => 'menunggu']);
        $this->assertDatabaseHas('tagihan', ['status_tagihan' => 'menunggu_verifikasi']);
        $this->assertDatabaseCount('riwayat_verif', 0);
    }
}
