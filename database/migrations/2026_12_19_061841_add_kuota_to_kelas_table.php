<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            if (!Schema::hasColumn('kelas', 'maks_mahasiswa')) {
                $table->unsignedInteger('maks_mahasiswa')->default(40)->after('tahun_ajaran');
            }

            if (!Schema::hasColumn('kelas', 'dibuka_untuk_mahasiswa')) {
                $table->boolean('dibuka_untuk_mahasiswa')->default(true)->after('maks_mahasiswa');
            }
        });
    }

    public function down(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('kelas', 'maks_mahasiswa')) {
                $cols[] = 'maks_mahasiswa';
            }
            if (Schema::hasColumn('kelas', 'dibuka_untuk_mahasiswa')) {
                $cols[] = 'dibuka_untuk_mahasiswa';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
