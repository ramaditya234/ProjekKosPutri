<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();
        $isMysql8013Plus = false;
        if ($driver === 'mysql') {
            $version = (string) (DB::selectOne('SELECT VERSION() AS v')->v ?? '');
            $numericVersion = preg_replace('/[^0-9.].*/', '', $version);
            if (stripos($version, 'mariadb') === false && $numericVersion !== '' && version_compare($numericVersion, '8.0.13', '>=')) {
                $isMysql8013Plus = true;
            }
        }

        Schema::create('tagihan', function (Blueprint $table) use ($driver, $isMysql8013Plus) {
            $table->id();
            $table->foreignId('penyewaan_id')->constrained('penyewaan')->restrictOnDelete();
            $table->date('periode_mulai');
            $table->date('periode_akhir');
            if ($isMysql8013Plus) {
                $table->date('tanggal_terbit')->default(DB::raw('(curdate())'));
            } elseif ($driver === 'sqlite') {
                $table->date('tanggal_terbit')->default(DB::raw('CURRENT_DATE'));
            } else {
                $table->date('tanggal_terbit')->nullable();
            }
            $table->decimal('nominal', 12, 2);
            $table->date('jatuh_tempo');
            $table->enum('status_tagihan', ['belum_bayar', 'menunggu_verifikasi', 'lunas', 'terlambat'])->default('belum_bayar');
            $table->foreignId('penerbit_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['penyewaan_id', 'periode_mulai']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tagihan');
    }
};
