<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
       
        if (Schema::hasColumn('users', 'name') && ! Schema::hasColumn('users', 'nama')) {
            Schema::table('users', function (Blueprint $table) {
                $table->renameColumn('name', 'nama');
            });
        }

        Schema::table('users', function (Blueprint $table) {
          
            if (! Schema::hasColumn('users', 'penghuni_id')) {
                $table->unsignedBigInteger('penghuni_id')->nullable()->unique()->after('id');
            }

            
            if (! Schema::hasColumn('users', 'kontak')) {
                $table->string('kontak', 20)->nullable()->after('password');
            }

           
            if (! Schema::hasColumn('users', 'role')) {
                $table->enum('role', ['pemilik', 'admin', 'penghuni'])->default('penghuni')->after('kontak');
            }

           
            if (! Schema::hasColumn('users', 'aktif')) {
                $table->boolean('aktif')->default(true)->after('role');
            }

            
            if (Schema::hasColumn('users', 'email_verified_at')) {
                $table->dropColumn('email_verified_at');
            }
        });
    }

    public function down(): void
    {
        
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'penghuni_id')) {
                $table->dropUnique(['penghuni_id']);
                $table->dropColumn('penghuni_id');
            }

            foreach (['kontak', 'role', 'aktif'] as $kolom) {
                if (Schema::hasColumn('users', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }

            if (! Schema::hasColumn('users', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable()->after('email');
            }
        });

        if (Schema::hasColumn('users', 'nama') && ! Schema::hasColumn('users', 'name')) {
            Schema::table('users', function (Blueprint $table) {
                $table->renameColumn('nama', 'name');
            });
        }
    }
};