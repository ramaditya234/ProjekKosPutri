<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\KelasKamar;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Penyewaan;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\Verifikasi\Pemeriksaan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TagihanPenyewaTest extends TestCase
{
    use RefreshDatabase;

    private User $penyewa;

    private Tagihan $tagihan;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2026-12-28 12:00:00');
        Storage::fake('local');
        $this->penyewa = $this->akun('Siti', '081200000001');
        $kelas = KelasKamar::create(['nama' => 'Non-AC 3 x 3,5', 'harga_kamar' => 700000, 'aktif' => true]);
        $kamar = Kamar::create(['kelas_id' => $kelas->id, 'kode' => 'A-01', 'aktif' => true]);
        $sewa = Penyewaan::create([
            'penghuni_id' => $this->penyewa->penghuni_id,
            'kamar_id' => $kamar->id,
            'mulai' => '2026-12-01',
            'selesai' => '2027-01-01',
            'masa_sewa' => 1,
            'tarif' => 700000,
            'status' => 'aktif',
        ]);
        $this->tagihan = Tagihan::create([
            'penyewaan_id' => $sewa->id, 'nominal' => 700000,
            'periode_mulai' => '2026-12-01', 'periode_akhir' => '2026-12-31',
            'tanggal_terbit' => '2026-12-01', 'jatuh_tempo' => '2026-12-10',
            'status_tagihan' => 'belum_bayar',
        ]);
        $this->url = route('penyewa.pembayaran.create', $this->tagihan->id);
    }

    private function akun(string $nama, string $kontak): User
    {
        $penghuni = Penghuni::create(compact('nama', 'kontak'));

        return User::factory()->create([
            'nama' => $nama, 'role' => 'penghuni', 'aktif' => true, 'penghuni_id' => $penghuni->id,
        ]);
    }

    private function data(): array
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a5HkAAAAASUVORK5CYII=');

        return [
            'nominal' => '700000', 'tgl_transfer' => '2026-12-05',
            'metode_pembayaran' => 'Transfer Bank',
            'bukti_tf' => UploadedFile::fake()->createWithContent('bukti.png', $png),
        ];
    }

    private function putuskan(Pembayaran $bayar, string $status, ?string $alasan = null): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'aktif' => true]);
        $layanan = app(Pemeriksaan::class);
        $item = $layanan->daftar()->where('p.id', $bayar->id)->firstOrFail();
        $layanan->proses($bayar->id, $admin->id, $status, $alasan, $layanan->versi($item));
    }

    public function test_tagihan_lunas_tanpa_lampiran_tidak_meminta_pembayaran_ulang(): void
    {
        $this->tagihan->update(['status_tagihan' => 'lunas']);
        $this->tagihan->pembayaran()->create([
            'users_id' => $this->penyewa->id, 'nominal' => 700000,
            'tgl_transfer' => '2026-12-05', 'status' => 'diterima',
        ]);
        $this->actingAs($this->penyewa)->get('/penyewa/tagihan')->assertOk()
            ->assertSee('A-01')->assertSee('Rp700.000')->assertSee('LUNAS')
            ->assertSee('Tidak tersedia')->assertDontSee('K-02')->assertDontSee('Konfirmasi Pembayaran')
            ->assertViewHas('tagihanTerbaru', fn ($t) => $t['sisa_tagihan'] === 0 && $t['sudah_dibayar'] === 700000);
        $this->get($this->url)->assertRedirect();
        $this->post($this->url, $this->data())->assertSessionHasErrors('nominal');
        $this->assertDatabaseCount('pembayaran', 1);
    }

    public function test_pengajuan_penuh_menunggu_lalu_disetujui(): void
    {
        $this->actingAs($this->penyewa)->get('/penyewa/tagihan')->assertOk()->assertSee('MENUNGGAK');
        $this->get($this->url)->assertOk()->assertSee('Rp700.000');
        $this->post($this->url, $this->data())->assertSessionHasNoErrors()->assertRedirect();
        $bayar = Pembayaran::sole();
        Storage::disk('local')->assertExists($bayar->bukti_tf);
        $this->get(route('penyewa.pembayaran.bukti', $bayar->id))->assertOk();
        $this->get('/penyewa/tagihan')->assertSee('MENUNGGU')->assertDontSee('Konfirmasi Pembayaran');
        $this->post($this->url, $this->data())->assertSessionHasErrors('nominal');
        $this->assertDatabaseCount('pembayaran', 1);
        $this->putuskan($bayar, 'diterima');
        $this->get('/penyewa/tagihan')->assertSee('LUNAS')->assertSee('DISETUJUI');
    }

    public function test_penolakan_menampilkan_alasan_dan_membolehkan_kirim_ulang(): void
    {
        $this->actingAs($this->penyewa)->post($this->url, $this->data())->assertSessionHasNoErrors();
        $this->putuskan(Pembayaran::sole(), 'ditolak', 'Tanggal tidak terbaca');
        $this->get('/penyewa/tagihan')->assertSee('Tanggal tidak terbaca')->assertSee('Konfirmasi Pembayaran');
        $this->post($this->url, $this->data())->assertSessionHasNoErrors();
        $this->assertDatabaseCount('pembayaran', 2);
        $this->assertSame('menunggu_verifikasi', $this->tagihan->refresh()->status_tagihan);
    }

    public function test_akun_lain_tidak_melihat_tagihan_atau_bukti(): void
    {
        $this->actingAs($this->penyewa)->post($this->url, $this->data())->assertSessionHasNoErrors();
        $bayar = Pembayaran::sole();
        $this->actingAs($this->akun('Dina', '081200000002'))->get('/penyewa/tagihan')
            ->assertOk()->assertSee('Belum ada riwayat pembayaran')->assertDontSee('A-01')->assertDontSee('K-02');
        $this->get('/penyewa/tagihan?tagihan='.$this->tagihan->id)->assertNotFound();
        $this->get($this->url)->assertNotFound();
        $this->post($this->url, $this->data())->assertNotFound();
        $this->get(route('penyewa.pembayaran.bukti', $bayar->id))->assertNotFound();
    }

    public function test_nominal_sebagian_tanggal_mendatang_dan_berkas_salah_ditolak(): void
    {
        $this->actingAs($this->penyewa);
        foreach (['nominal' => '350000', 'tgl_transfer' => '2027-01-02', 'bukti_tf' => UploadedFile::fake()->create('teks.txt', 1, 'text/plain')] as $key => $value) {
            $this->post($this->url, [$key => $value] + $this->data())->assertSessionHasErrors($key);
        }
        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_pilihan_periode_milik_penyewa(): void
    {
        $lama = $this->tagihan->replicate();
        $this->tagihan->penyewaan->update(['mulai' => '2026-11-01', 'masa_sewa' => 2]);
        $lama->periode_mulai = '2026-11-01';
        $lama->periode_akhir = '2026-11-30';
        $lama->tanggal_terbit = '2026-11-01';
        $lama->jatuh_tempo = '2026-11-10';
        $lama->save();
        $this->actingAs($this->penyewa)->get('/penyewa/tagihan')
            ->assertOk()->assertViewHas('tagihanTerbaru', fn ($t) => $t['id'] === $this->tagihan->id);
        $this->get('/penyewa/tagihan?tagihan='.$lama->id)
            ->assertOk()->assertViewHas('tagihanTerbaru', fn ($t) => $t['id'] === $lama->id);
    }

    public function test_akses_hanya_penyewa_terkait(): void
    {
        $this->get('/penyewa/tagihan')->assertRedirect(route('login'));
        foreach (['admin', 'pemilik', 'penghuni'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'penghuni_id' => null]))
                ->get('/penyewa/tagihan')->assertForbidden();
        }
    }
}
