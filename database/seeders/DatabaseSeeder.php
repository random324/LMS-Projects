<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Materi;
use App\Models\Pertemuan;
use App\Models\Presensi;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat Akun Admin
        User::create([
            'nomor_induk' => 'ADM001',
            'name' => 'Administrator Akademik',
            'email' => 'admin@kampus.ac.id',
            'prodi' => 'Biro Administrasi Akademik',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'must_change_password' => false,
        ]);

        // 2. Buat Akun Dosen
        $dosen1 = User::create([
            'nomor_induk' => '0011058801',
            'name' => 'Dr. Budi Santoso, M.Kom.',
            'email' => 'budi.dosen@kampus.ac.id',
            'prodi' => 'Sistem Informasi',
            'password' => Hash::make('dosen123'),
            'role' => 'dosen',
            'must_change_password' => false,
        ]);

        $dosen2 = User::create([
            'nomor_induk' => '0022089002',
            'name' => 'Siti Rahmawati, S.Kom., M.T.',
            'email' => 'siti.dosen@kampus.ac.id',
            'prodi' => 'Teknik Informatika',
            'password' => Hash::make('dosen123'),
            'role' => 'dosen',
            'must_change_password' => false,
        ]);

        // 3. Buat Akun Mahasiswa
        $mhs1 = User::create([
            'nomor_induk' => '202501001',
            'name' => 'Andi Pratama',
            'email' => 'andi.mhs@kampus.ac.id',
            'prodi' => 'Sistem Informasi',
            'password' => Hash::make('mhs123'),
            'role' => 'mahasiswa',
            'must_change_password' => false,
        ]);

        // Akun mahasiswa kedua diset wajib ganti password untuk menguji fitur First-Login Reset
        $mhs2 = User::create([
            'nomor_induk' => '202501002',
            'name' => 'Nadia Putri',
            'email' => 'nadia.mhs@kampus.ac.id',
            'prodi' => 'Sistem Informasi',
            'password' => Hash::make('mhs123'),
            'role' => 'mahasiswa',
            'must_change_password' => true,
        ]);

        // 4. Buat Data Master Mata Kuliah
        $mk1 = MataKuliah::create([
            'kode_mk' => 'SI201',
            'nama_mk' => 'Pemrograman Web Lanjut',
            'sks' => 3,
            'semester' => 3,
        ]);

        $mk2 = MataKuliah::create([
            'kode_mk' => 'SI202',
            'nama_mk' => 'Interaksi Manusia dan Komputer',
            'sks' => 3,
            'semester' => 3,
        ]);

        MataKuliah::create([
            'kode_mk' => 'SI203',
            'nama_mk' => 'Analisis dan Perancangan Sistem',
            'sks' => 4,
            'semester' => 3,
        ]);

        // 5. Buat Kelas & Kode Gabung Unik
        $kelas1 = Kelas::create([
            'mata_kuliah_id' => $mk1->id,
            'dosen_id' => $dosen1->id,
            'nama_kelas' => 'IF-4A',
            'kode_gabung' => 'WEB2026',
            'tahun_ajaran' => '2026/2027 Ganjil',
        ]);

        Kelas::create([
            'mata_kuliah_id' => $mk2->id,
            'dosen_id' => $dosen2->id,
            'nama_kelas' => 'IF-4B',
            'kode_gabung' => 'IMK2026',
            'tahun_ajaran' => '2026/2027 Ganjil',
        ]);

        // Daftarkan Andi Pratama ke kelas WEB2026 (kelas IMK2026 sengaja kosong untuk uji fitur gabung kelas)
        $kelas1->mahasiswa()->attach($mhs1->id);

        // 6. Buat Contoh Pertemuan, Materi, Presensi, dan Tugas di Kelas WEB2026
        $pertemuan1 = Pertemuan::create([
            'kelas_id' => $kelas1->id,
            'pertemuan_ke' => 1,
            'judul_topik' => 'Pengenalan Arsitektur MVC & Instalasi Laravel',
            'tanggal' => now()->subDays(7)->toDateString(),
            'status_presensi' => 'terkunci',
        ]);

        Materi::create([
            'pertemuan_id' => $pertemuan1->id,
            'judul_materi' => 'Modul 01 - Konsep Dasar MVC Laravel',
            'deskripsi' => 'Slide pengantar arsitektur Model-View-Controller dan struktur direktori Laravel.',
            'link_eksternal' => 'https://laravel.com/docs',
        ]);

        Presensi::create([
            'pertemuan_id' => $pertemuan1->id,
            'mahasiswa_id' => $mhs1->id,
            'status' => 'hadir',
        ]);

        $pertemuan2 = Pertemuan::create([
            'kelas_id' => $kelas1->id,
            'pertemuan_ke' => 2,
            'judul_topik' => 'Database Migration & Eloquent ORM',
            'tanggal' => now()->toDateString(),
            'status_presensi' => 'terbuka',
        ]);

        Tugas::create([
            'pertemuan_id' => $pertemuan2->id,
            'judul_tugas' => 'Tugas 1: Rancangan Skema Database',
            'instruksi' => 'Buatlah ERD dan file migration untuk studi kasus sistem informasi perpustakaan dalam format PDF.',
            'deadline' => now()->addDays(5),
        ]);
    }
}