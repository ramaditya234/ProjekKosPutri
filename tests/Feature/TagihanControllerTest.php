<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\KelasKamar;
use App\Models\Penghuni;
use App\Models\Penyewaan;
use App\Models\Tagihan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagihanControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $admin = User::factory()->create([
            'role' => 'admin',
            'aktif' => true,
        ]);

        $this->actingAs($admin);
    }

    public function test_admin_tagihan_page_shows_summary_and_filters_by_status_and_search(): void
    {
        $this->travelTo('2026-12-25 12:00:00');
        $this->createTagihan('Rani Menunggak', 'K-01', '2026-12-01', '2026-12-20', 'belum_bayar');
        $this->createTagihan('Nabila Menunggu', 'K-02', '2026-12-01', '2026-12-30', 'menunggu_verifikasi');
        $this->createTagihan('Sari Lunas', 'K-03', '2026-12-01', '2026-12-30', 'lunas');
        $this->createTagihan('Dara Belum Bayar', 'K-04', '2026-12-01', '2026-12-30', 'belum_bayar');
        $this->createTagihan('Ayu Periode Lalu', 'K-05', '2026-11-01', '2026-11-10', 'lunas');

        $this->get(route('tagihan.index', ['q' => 'Rani', 'status' => 'menunggak']))
            ->assertOk()
            ->assertSee('Rani Menunggak')
            ->assertDontSee('Nabila Menunggu')
            ->assertViewHas('totalTagihan', 4)
            ->assertViewHas('totalBelumDibayar', 1)
            ->assertViewHas('totalMenunggak', 1)
            ->assertViewHas('totalLunas', 1)
            ->assertViewHas('tagihan', fn ($tagihan) => $tagihan->total() === 1);
    }

    public function test_tagihan_page_paginates_ten_rows_and_preserves_filters(): void
    {
        $this->travelTo('2026-12-25 12:00:00');

        for ($nomor = 1; $nomor <= 11; $nomor++) {
            $this->createTagihan("Penghuni {$nomor}", 'K-01', '2026-12-01', '2026-12-30', 'belum_bayar');
        }

        $this->get(route('tagihan.index', ['q' => 'Penghuni', 'status' => 'semua']))
            ->assertOk()
            ->assertViewHas('tagihan', fn ($tagihan) => $tagihan->total() === 11 && $tagihan->count() === 10)
            ->assertSee('page=2');
    }

    public function test_nomor_invoice_accessor_formats_id_and_date_fallbacks(): void
    {
        $tagihanStandar = new Tagihan([
            'jatuh_tempo' => '2026-12-10',
            'periode_mulai' => '2026-12-01',
        ]);
        $tagihanStandar->id = 2;
        $this->assertSame('#INV-202612-002', $tagihanStandar->nomor_invoice);

        $tagihanEmpatDigit = new Tagihan([
            'jatuh_tempo' => '2027-01-10',
            'periode_mulai' => '2027-01-01',
        ]);
        $tagihanEmpatDigit->id = 1234;
        $this->assertSame('#INV-202701-1234', $tagihanEmpatDigit->nomor_invoice);

        $tagihanFallbackPeriode = new Tagihan([
            'jatuh_tempo' => null,
            'periode_mulai' => '2026-11-01',
        ]);
        $tagihanFallbackPeriode->id = 7;
        $this->assertSame('#INV-202611-007', $tagihanFallbackPeriode->nomor_invoice);

        $tagihanTanpaTanggal = new Tagihan([
            'jatuh_tempo' => null,
            'periode_mulai' => null,
        ]);
        $tagihanTanpaTanggal->id = 5;
        $this->assertSame('#INV-000000-005', $tagihanTanpaTanggal->nomor_invoice);
    }

    public function test_kirim_whatsapp_enforces_status_allowlist_and_includes_invoice_and_distinct_closings(): void
    {
        $this->travelTo(Carbon::parse('2026-12-25 12:00:00', 'Asia/Jakarta'));

        $tagihanBelumBayar = $this->createTagihan('Dara Belum Bayar', 'K-01', '2026-12-01', '2026-12-30', 'belum_bayar');
        $tagihanMenunggak = $this->createTagihan('Rani Menunggak', 'K-02', '2026-12-01', '2026-12-10', 'belum_bayar');
        $tagihanMenunggu = $this->createTagihan('Nabila Menunggu', 'K-03', '2026-12-01', '2026-12-30', 'menunggu_verifikasi');
        $tagihanLunas = $this->createTagihan('Sari Lunas', 'K-04', '2026-12-01', '2026-12-30', 'lunas');

        $this->from(route('tagihan.index'))
            ->get(route('tagihan.wa', $tagihanLunas))
            ->assertRedirect(route('tagihan.index'))
            ->assertSessionHasErrors('wa');

        $this->from(route('tagihan.index'))
            ->get(route('tagihan.wa', $tagihanMenunggu))
            ->assertRedirect(route('tagihan.index'))
            ->assertSessionHasErrors('wa');

        $resBelumBayar = $this->get(route('tagihan.wa', $tagihanBelumBayar));
        $resBelumBayar->assertRedirect();
        $lokasiBelumBayar = (string) $resBelumBayar->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/6281200000000?text=', $lokasiBelumBayar);

        parse_str((string) parse_url($lokasiBelumBayar, PHP_URL_QUERY), $queryBelumBayar);
        $teksBelumBayar = (string) ($queryBelumBayar['text'] ?? '');
        $this->assertStringContainsString("• Invoice: {$tagihanBelumBayar->nomor_invoice}\n• Kamar: K-01", $teksBelumBayar);
        $this->assertStringContainsString('• Status: *BELUM BAYAR*', $teksBelumBayar);
        $this->assertStringContainsString('sebelum tanggal jatuh tempo', $teksBelumBayar);

        $resMenunggak = $this->get(route('tagihan.wa', $tagihanMenunggak));
        $resMenunggak->assertRedirect();
        $lokasiMenunggak = (string) $resMenunggak->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/6281200000000?text=', $lokasiMenunggak);

        parse_str((string) parse_url($lokasiMenunggak, PHP_URL_QUERY), $queryMenunggak);
        $teksMenunggak = (string) ($queryMenunggak['text'] ?? '');
        $this->assertStringContainsString("• Invoice: {$tagihanMenunggak->nomor_invoice}\n• Kamar: K-02", $teksMenunggak);
        $this->assertStringContainsString('• Status: *MENUNGGAK*', $teksMenunggak);
        $this->assertStringContainsString('telah melewati tanggal jatuh tempo', $teksMenunggak);

        $this->get(route('tagihan.index'))
            ->assertOk()
            ->assertSee($tagihanBelumBayar->nomor_invoice);
    }

    private function createTagihan(
        string $nama,
        string $kodeKamar,
        string $periodeMulai,
        string $jatuhTempo,
        string $status,
    ): Tagihan {
        $kelas = KelasKamar::firstOrCreate(
            ['nama' => 'Kelas Uji'],
            ['harga_kamar' => 800000, 'aktif' => true],
        );
        $kamar = Kamar::firstOrCreate(
            ['kode' => $kodeKamar],
            ['kelas_id' => $kelas->id, 'aktif' => true],
        );
        $penghuni = Penghuni::create([
            'nama' => $nama,
            'kontak' => '081200000000',
        ]);
        $penyewaan = Penyewaan::create([
            'penghuni_id' => $penghuni->id,
            'kamar_id' => $kamar->id,
            'mulai' => $periodeMulai,
            'masa_sewa' => 1,
            'tarif' => 800000,
            'status' => 'aktif',
        ]);

        return Tagihan::create([
            'penyewaan_id' => $penyewaan->id,
            'periode_mulai' => $periodeMulai,
            'periode_akhir' => Carbon::parse($periodeMulai)->endOfMonth()->toDateString(),
            'jatuh_tempo' => $jatuhTempo,
            'nominal' => 800000,
            'status_tagihan' => $status,
        ]);
    }
}
