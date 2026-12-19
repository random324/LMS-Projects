<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'bidang_keahlian')) {
                $table->string('bidang_keahlian', 150)->nullable()->after('prodi');
            }
        });

        Schema::table('mata_kuliah', function (Blueprint $table) {
            if (!Schema::hasColumn('mata_kuliah', 'bidang_keahlian')) {
                $table->string('bidang_keahlian', 150)->nullable()->after('nama_mk');
            }
        });

        Schema::table('kelas', function (Blueprint $table) {
            if (!Schema::hasColumn('kelas', 'hari')) {
                $table->string('hari', 20)->nullable()->after('tahun_ajaran');
            }
            if (!Schema::hasColumn('kelas', 'jam_mulai')) {
                $table->time('jam_mulai')->nullable()->after('hari');
            }
            if (!Schema::hasColumn('kelas', 'jam_berakhir')) {
                $table->time('jam_berakhir')->nullable()->after('jam_mulai');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'bidang_keahlian')) {
                $table->dropColumn('bidang_keahlian');
            }
        });

        Schema::table('mata_kuliah', function (Blueprint $table) {
            if (Schema::hasColumn('mata_kuliah', 'bidang_keahlian')) {
                $table->dropColumn('bidang_keahlian');
            }
        });

        Schema::table('kelas', function (Blueprint $table) {
            $cols = [];
            foreach (['hari', 'jam_mulai', 'jam_berakhir'] as $col) {
                if (Schema::hasColumn('kelas', $col)) {
                    $cols[] = $col;
                }
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
