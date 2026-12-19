@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard Administrator Akademik</h1>
        <p class="page-subtitle">Ringkasan data master kampus, keaktifan perkuliahan, dan validasi presensi.</p>
    </div>
    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="{{ route('admin.mahasiswa') }}" class="btn btn-primary">+ Tambah Mahasiswa</a>
        <a href="{{ route('admin.dosen') }}" class="btn btn-outline">+ Tambah Dosen</a>
    </div>
</div>

<!-- 4 KARTU STATISTIK UTAMA -->
<div class="grid-3" style="grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));">
    <div class="stat-card">
        <div style="color: var(--text-muted); font-size: 12px; font-weight: 700;">TOTAL MAHASISWA</div>
        <div class="stat-value">{{ $totalMahasiswa }}</div>
        <a href="{{ route('admin.mahasiswa') }}" style="color: var(--primary-hover); font-size: 13px; font-weight: 600;">Kelola Data &rarr;</a>
    </div>

    <div class="stat-card">
        <div style="color: var(--text-muted); font-size: 12px; font-weight: 700;">TOTAL DOSEN AKTIF</div>
        <div class="stat-value">{{ $totalDosen }}</div>
        <a href="{{ route('admin.dosen') }}" style="color: var(--primary-hover); font-size: 13px; font-weight: 600;">Kelola Pengajar &rarr;</a>
    </div>

    <div class="stat-card">
        <div style="color: var(--text-muted); font-size: 12px; font-weight: 700;">MATA KULIAH</div>
        <div class="stat-value">{{ $totalMatkul }}</div>
        <a href="{{ route('admin.akademik') }}" style="color: var(--primary-hover); font-size: 13px; font-weight: 600;">Lihat Kurikulum &rarr;</a>
    </div>

    <div class="stat-card">
        <div style="color: var(--text-muted); font-size: 12px; font-weight: 700;">KELAS PERKULIAHAN</div>
        <div class="stat-value">{{ $totalKelas }}</div>
        <a href="{{ route('admin.akademik.kelas') }}" style="color: var(--primary-hover); font-size: 13px; font-weight: 600;">Kelola Kelas &rarr;</a>

    </div>
</div>

<!-- NOTIFIKASI AJUAN REVISI PRESENSI PENDING -->
<div class="card">
    <div class="card-header">
        <span>Permohonan Revisi Presensi Menunggu Persetujuan ({{ $revisiPending->count() }})</span>
        <a href="{{ route('admin.akademik') }}" class="btn btn-outline btn-sm">Lihat Semua Akademik</a>
    </div>

    @if($revisiPending->isEmpty())
        <p style="color: var(--text-muted);">Tidak ada permohonan pembukaan kunci presensi yang tertunda saat ini.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Dosen Pengaju</th>
                        <th>Mata Kuliah &amp; Kelas</th>
                        <th>Pertemuan</th>
                        <th>Alasan Revisi</th>
                        <th>Aksi Validasi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($revisiPending as $rev)
                        <tr>
                            <td><strong>{{ $rev->dosen->name }}</strong></td>
                            <td>
                                <div style="font-weight: 700; margin-bottom: 5px;">
                                    {{ $rev->pertemuan->kelas->mataKuliah->nama_mk }}
                                </div>
                                <span class="badge badge-blue" style="margin: 0;">Kelas {{ $rev->pertemuan->kelas->nama_kelas }}</span>
                            </td>
                            <td style="white-space: nowrap; font-weight: 600;">Pertemuan {{ $rev->pertemuan->pertemuan_ke }}</td>
                            <td>{{ $rev->alasan }}</td>
                            <td>
                                <form action="{{ route('admin.revisi.proses', $rev->id) }}" method="POST" style="display: flex; gap: 6px; flex-wrap: nowrap;">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" name="aksi" value="disetujui" class="btn btn-primary btn-sm">ACC Buka Kunci</button>
                                    <button type="submit" name="aksi" value="ditolak" class="btn btn-danger btn-sm">Tolak</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<!-- AKTIVITAS PERTEMUAN TERBARU -->
<div class="card">
    <div class="card-header">
        <span>Log Aktivitas Pertemuan Terbaru</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Mata Kuliah &amp; Kelas</th>
                    <th>Dosen</th>
                    <th>Topik Pertemuan</th>
                    <th>Status Presensi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pertemuanTerbaru as $ptm)
                    <tr>
                        <td style="white-space: nowrap;">{{ \Carbon\Carbon::parse($ptm->tanggal)->format('d M Y') }}</td>
                        <td>
                            <div style="font-weight: 700; margin-bottom: 5px;">
                                {{ $ptm->kelas->mataKuliah->nama_mk }}
                            </div>
                            <span class="badge badge-blue" style="margin: 0;">Kelas {{ $ptm->kelas->nama_kelas }}</span>
                        </td>
                        <td>{{ $ptm->kelas->dosen->name }}</td>
                        <td>
                            <span style="font-weight: 600;">Pertemuan {{ $ptm->pertemuan_ke }}:</span> {{ $ptm->judul_topik }}
                        </td>
                        <td style="white-space: nowrap;">
                            @if($ptm->status_presensi === 'terkunci')
                                <span class="badge badge-red">Terkunci ({{ $ptm->presensi_count }} data)</span>
                            @else
                                <span class="badge badge-green">Terbuka</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; color: var(--text-muted);">Belum ada data pertemuan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection