@extends('layouts.guest')

@section('title', 'Beranda')

@section('content')
<div style="max-width: 1100px; width: 100%; margin: 0 auto; padding: 56px 28px;">
    <!-- HERO SECTION -->
    <div style="background: var(--bg-surface); border: 1.5px solid var(--border-color); border-radius: 10px; padding: 48px 44px; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04); margin-bottom: 40px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 44px;">
        <div style="flex: 1; min-width: 290px;">
            <h1 style="font-size: 34px; font-weight: 800; line-height: 1.25; color: var(--text-main); margin-bottom: 16px; letter-spacing: -0.4px;">
                Platform Perkuliahan Digital <span style="color: var(--primary);">Terintegrasi</span>
            </h1>
            <p style="color: var(--text-muted); font-size: 15px; max-width: 540px; margin-bottom: 32px; line-height: 1.75;">
                Kelola materi perkuliahan, penugasan terstruktur, penilaian akademik, dan presensi digital dalam satu portal terpadu untuk Mahasiswa, Dosen, dan Administrator Kampus.
            </p>

            <div style="display: flex; gap: 14px; flex-wrap: wrap;">
                @auth
                    @php
                        $dashboardUrl = match(Auth::user()->role) {
                            'admin' => route('admin.dashboard'),
                            'dosen' => route('dosen.dashboard'),
                            default => route('mahasiswa.dashboard'),
                        };
                    @endphp
                    <a href="{{ $dashboardUrl }}" class="btn btn-primary" style="padding: 12px 24px; font-size: 14px;">
                        Lanjut ke Dashboard ({{ ucfirst(Auth::user()->role) }})
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-primary" style="padding: 12px 24px; font-size: 14px;">
                        Masuk dengan NIM / NIDN
                    </a>
                    <a href="#fitur-portal" class="btn btn-outline" style="padding: 12px 24px; font-size: 14px;">
                        Lihat Hak Akses Sistem
                    </a>
                @endauth
            </div>
        </div>

        <!-- PANEL INFO STATUS SISTEM -->
        <div style="width: 330px; max-width: 100%; background: var(--primary-soft); border: 1.5px solid var(--primary-border); border-radius: 8px; padding: 24px;">
            <div style="font-size: 12px; font-weight: 700; color: var(--primary-hover); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 16px;">
                Status Layanan Portal
            </div>
            <div style="background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 6px; padding: 12px 14px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                <span style="font-weight: 600;">Tahun Akademik</span>
                <span class="badge badge-blue">2026/2027 Ganjil</span>
            </div>
            <div style="background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 6px; padding: 12px 14px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                <span style="font-weight: 600;">Autentikasi</span>
                <span class="badge badge-green">Multi-Role Aktif</span>
            </div>
            <div style="background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 6px; padding: 12px 14px; display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                <span style="font-weight: 600;">Presensi Digital</span>
                <span class="badge badge-blue">Terkunci &amp; Tervalidasi</span>
            </div>
        </div>
    </div>

    <!-- 3 KARTU ROLE UTAMA -->
    <div id="fitur-portal" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 26px;">
        <div class="card" style="border-top: 4px solid var(--primary); padding: 28px; margin-bottom: 0;">
            <span class="badge badge-blue" style="margin-bottom: 12px;">ROLE MAHASISWA</span>
            <h3 style="font-size: 18px; margin-bottom: 10px;">Ruang Belajar Mandiri</h3>
            <p style="color: var(--text-muted); font-size: 14px; line-height: 1.7;">
                Gabung kelas menggunakan kode unik dosen, unduh modul per pertemuan, unggah jawaban tugas sebelum tenggat, dan pantau persentase kehadiran.
            </p>
        </div>

        <div class="card" style="border-top: 4px solid var(--primary); padding: 28px; margin-bottom: 0;">
            <span class="badge badge-blue" style="margin-bottom: 12px;">ROLE DOSEN</span>
            <h3 style="font-size: 18px; margin-bottom: 10px;">Manajemen Kelas &amp; Evaluasi</h3>
            <p style="color: var(--text-muted); font-size: 14px; line-height: 1.7;">
                Buat kelas dan kode gabung otomatis, susun materi pertemuan 1&ndash;16, koreksi tugas mahasiswa, serta kelola presensi perkuliahan terkunci.
            </p>
        </div>

        <div class="card" style="border-top: 4px solid var(--primary); padding: 28px; margin-bottom: 0;">
            <span class="badge badge-blue" style="margin-bottom: 12px;">ROLE ADMIN</span>
            <h3 style="font-size: 18px; margin-bottom: 10px;">Kontrol Data &amp; Validasi</h3>
            <p style="color: var(--text-muted); font-size: 14px; line-height: 1.7;">
                Kelola data master mahasiswa, dosen, dan mata kuliah, pantau rekap presensi harian, serta tinjau pengajuan revisi absensi dari dosen.
            </p>
        </div>
    </div>
</div>
@endsection