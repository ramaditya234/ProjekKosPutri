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
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tagihan_id')->constrained('tagihan')->restrictOnDelete();
            $table->foreignId('users_id')->constrained('users')->restrictOnDelete();
            $table->decimal('nominal', 12, 2);
            $table->date('tgl_transfer');
            $table->string('metode_pembayaran', 40)->nullable();
            $table->string('bukti_tf', 255)->nullable();
            $table->enum('status', ['menunggu', 'diterima', 'ditolak'])->default('menunggu');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        if (DB::getDriverName() === 'mysql') {
            $version = (string) (DB::selectOne('SELECT VERSION() AS v')->v ?? '');
            $numericVersion = preg_replace('/[^0-9.].*/', '', $version);
            if (stripos($version, 'mariadb') === false && $numericVersion !== '' && version_compare($numericVersion, '8.0.13', '>=')) {
                DB::statement("ALTER TABLE `pembayaran` ADD UNIQUE INDEX `uq_pembayaran_aktif` ((CASE WHEN `status` IN ('menunggu', 'diterima') THEN `tagihan_id` ELSE NULL END))");
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
