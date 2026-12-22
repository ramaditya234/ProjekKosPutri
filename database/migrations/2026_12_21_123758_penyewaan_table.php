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
        Schema::create('penyewaan', function (Blueprint $table) {
           $table->id();
            $table->foreignId('penghuni_id')->constrained('penghuni')->restrictOnDelete();
            $table->foreignId('kamar_id')->constrained('kamar')->restrictOnDelete();
            $table->date('mulai');
            $table->date('selesai')->nullable();
            $table->unsignedInteger('masa_sewa')->default(1);
            $table->decimal('tarif', 12, 2);
            $table->decimal('biaya_tambahan', 12, 2)->nullable();
            $table->enum('status', ['aktif', 'selesai', 'dibatalkan'])->default('aktif');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penyewaan');
    }
};
