<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('riwayat_verif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembayaran_id')->constrained('pembayaran')->restrictOnDelete();
            $table->foreignId('users_id')->constrained('users')->restrictOnDelete();
            $table->enum('status_awal', ['menunggu', 'diterima', 'ditolak']);
            $table->enum('status_akhir', ['menunggu', 'diterima', 'ditolak']);
            $table->text('alasan')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_verif');
    }
};
