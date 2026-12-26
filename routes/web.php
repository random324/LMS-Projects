<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfilController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\MahasiswaController;

// Halaman Publik (Bisa diakses tanpa login)
Route::get('/', function () {
    return view('welcome');
})->name('home');

// Rute Tamu (Hanya untuk yang belum login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.proses');
});

// Rute Terproteksi (Wajib Login + Cek Ganti Password Awal)
Route::middleware(['auth', 'force.password'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Halaman Profil (Semua Role)
    Route::get('/profil', [ProfilController::class, 'index'])->name('profil.index');
    Route::put('/profil', [ProfilController::class, 'updateProfil'])->name('profil.update');
    Route::put('/profil/password', [ProfilController::class, 'updatePassword'])->name('profil.password');

    // Modul Admin
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

        // Manajemen Mahasiswa + Import CSV
        Route::get('/mahasiswa', [AdminController::class, 'mahasiswa'])->name('mahasiswa');
        Route::post('/mahasiswa', [AdminController::class, 'storeMahasiswa'])->name('mahasiswa.store');
        Route::get('/mahasiswa/template-csv', [AdminController::class, 'downloadTemplateMahasiswa'])->name('mahasiswa.template');
        Route::post('/mahasiswa/import', [AdminController::class, 'importMahasiswa'])->name('mahasiswa.import');
        Route::put('/mahasiswa/{id}', [AdminController::class, 'updateMahasiswa'])->name('mahasiswa.update');
        Route::delete('/mahasiswa/{id}', [AdminController::class, 'destroyMahasiswa'])->name('mahasiswa.destroy');

        // Manajemen Dosen + Import CSV
        Route::get('/dosen', [AdminController::class, 'dosen'])->name('dosen');
        Route::post('/dosen', [AdminController::class, 'storeDosen'])->name('dosen.store');
        Route::get('/dosen/template-csv', [AdminController::class, 'downloadTemplateDosen'])->name('dosen.template');
        Route::post('/dosen/import', [AdminController::class, 'importDosen'])->name('dosen.import');
        Route::put('/dosen/{id}', [AdminController::class, 'updateDosen'])->name('dosen.update');
        Route::delete('/dosen/{id}', [AdminController::class, 'destroyDosen'])->name('dosen.destroy');

        // Master Bidang Keahlian (Tambah & Hapus)
        Route::post('/bidang-keahlian', [AdminController::class, 'storeBidang'])->name('bidang.store');
        Route::delete('/bidang-keahlian/{id}', [AdminController::class, 'destroyBidang'])->name('bidang.destroy');

        // Redirect cadangan jika mengakses /admin/akademik langsung
        Route::get('/akademik', fn () => redirect()->route('admin.akademik.matakuliah'))->name('akademik');

        // 3 Halaman Anak dari Mata Kuliah & Absensi
        Route::prefix('akademik')->name('akademik.')->group(function () {
            Route::get('/mata-kuliah', [AdminController::class, 'mataKuliah'])->name('matakuliah');
            Route::post('/mata-kuliah', [AdminController::class, 'storeMataKuliah'])->name('matakuliah.store');
            Route::put('/mata-kuliah/{id}', [AdminController::class, 'updateMataKuliah'])->name('matakuliah.update');
            Route::delete('/mata-kuliah/{id}', [AdminController::class, 'destroyMataKuliah'])->name('matakuliah.destroy');

            Route::get('/kelas', [AdminController::class, 'kelas'])->name('kelas');
            Route::patch('/kelas/toggle-semua', [AdminController::class, 'toggleSemuaKelas'])->name('kelas.toggle-semua');
            Route::post('/kelas', [AdminController::class, 'storeKelas'])->name('kelas.store');
            Route::put('/kelas/{id}', [AdminController::class, 'updateKelas'])->name('kelas.update');
            Route::delete('/kelas/{id}', [AdminController::class, 'destroyKelas'])->name('kelas.destroy');

            Route::get('/revisi-presensi', [AdminController::class, 'revisiPresensi'])->name('revisi');
            Route::put('/revisi-presensi/{id}', [AdminController::class, 'prosesRevisi'])->name('revisi.proses');

            Route::get('/monitoring-presensi', [AdminController::class, 'monitoringPresensi'])->name('monitoring');
        });
    });

    // Modul Dosen (Tahap 8)
    Route::middleware('role:dosen')->prefix('dosen')->name('dosen.')->group(function () {
        // Dashboard & Kelas yang Diampu
        Route::get('/dashboard', [DosenController::class, 'dashboard'])->name('dashboard');
        Route::get('/kelas/{kelas}', [DosenController::class, 'kelasShow'])->name('kelas.show');
        Route::post('/kelas/{kelas}/pertemuan', [DosenController::class, 'storePertemuan'])->name('pertemuan.store');

        // Materi per Pertemuan
        Route::post('/pertemuan/{pertemuan}/materi', [DosenController::class, 'storeMateri'])->name('materi.store');
        Route::delete('/materi/{materi}', [DosenController::class, 'destroyMateri'])->name('materi.destroy');

        // Tugas & Penilaian
        Route::get('/tugas', [DosenController::class, 'tugasIndex'])->name('tugas');
        Route::post('/tugas', [DosenController::class, 'storeTugas'])->name('tugas.store');
        Route::delete('/tugas/{tugas}', [DosenController::class, 'destroyTugas'])->name('tugas.destroy');
        Route::patch('/pengumpulan/{pengumpulan}/nilai', [DosenController::class, 'simpanNilai'])->name('tugas.nilai');

        // Presensi Perkuliahan & Pengajuan Revisi
        Route::get('/presensi', [DosenController::class, 'presensiIndex'])->name('presensi');
        Route::post('/presensi/{pertemuan}/simpan', [DosenController::class, 'simpanPresensi'])->name('presensi.simpan');
        Route::patch('/presensi/{pertemuan}/kunci', [DosenController::class, 'kunciPresensi'])->name('presensi.kunci');
        Route::post('/presensi/{pertemuan}/revisi', [DosenController::class, 'ajukanRevisi'])->name('presensi.revisi');
    });
    // Modul Mahasiswa (Tahap 9)
    Route::middleware('role:mahasiswa')->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
        // Dashboard & Gabung Kelas
        Route::get('/dashboard', [MahasiswaController::class, 'dashboard'])->name('dashboard');
        Route::post('/kelas/gabung-kode', [MahasiswaController::class, 'gabungByKode'])->name('kelas.gabung-kode');
        Route::post('/kelas/{kelas}/gabung', [MahasiswaController::class, 'gabungKelas'])->name('kelas.gabung');

        // Detail Kelas (Pertemuan, Materi, Tugas, Presensi)
        Route::get('/kelas/{kelas}', [MahasiswaController::class, 'kelasShow'])->name('kelas.show');

        // Tugas & Pengumpulan Jawaban
        Route::get('/tugas', [MahasiswaController::class, 'tugasIndex'])->name('tugas');
        Route::post('/tugas/{tugas}/kumpul', [MahasiswaController::class, 'kumpulTugas'])->name('tugas.kumpul');

        // Presensi Mandiri & Rekap Kehadiran
        Route::get('/presensi', [MahasiswaController::class, 'presensiIndex'])->name('presensi');
        Route::post('/presensi/{pertemuan}/absen', [MahasiswaController::class, 'absenMandiri'])->name('presensi.absen');
    });

});
