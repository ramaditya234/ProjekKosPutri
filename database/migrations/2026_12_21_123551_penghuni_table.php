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
        Schema::create('penghuni', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('nik', 20)->nullable()->unique();
            $table->text('alamat')->nullable();
            $table->string('kontak', 30);
            $table->string('kontak_darurat', 20)->nullable();
            $table->string('pekerjaan', 60)->nullable();
            $table->string('foto_ktp', 255)->nullable();
            $table->timestamps();
        });
      
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('penghuni_id')
                ->references('id')
                ->on('penghuni')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'penghuni_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropForeign(['penghuni_id']);
            });
        }
        Schema::dropIfExists('penghuni');
    }
};
