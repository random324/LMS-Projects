<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bidang_keahlians', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120)->unique();
            $table->timestamps();
        });

        $now = now();
        $awal = [
            'Algoritma & Matematika Komputasi',
            'Basis Data & Sistem Informasi',
            'Interaksi Manusia & Desain UI/UX',
            'Jaringan & Keamanan Siber',
            'Kecerdasan Buatan & Data Science',
            'Komputasi Awan & DevOps',
            'Manajemen & Tata Kelola TI',
            'Pemrograman & Pengembangan Web',
            'Rekayasa Perangkat Lunak',
            'Sistem Cerdas & IoT',
        ];

        DB::table('bidang_keahlians')->insert(
            array_map(fn ($nama) => [
                'nama' => $nama,
                'created_at' => $now,
                'updated_at' => $now,
            ], $awal)
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('bidang_keahlians');
    }
};
