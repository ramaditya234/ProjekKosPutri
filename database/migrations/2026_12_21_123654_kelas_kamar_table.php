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
        Schema::create('kelas_kamar', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 80)->unique();
            $table->string('ukuran', 30)->nullable();
            $table->decimal('harga_kamar', 12, 2);
            $table->text('fasilitas_umum')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kelas_kamar');
    }
};
