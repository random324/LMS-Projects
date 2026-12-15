@extends('layouts.app')

@section('title', 'Mata Kuliah & Monitoring Absensi')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Mata Kuliah &amp; Monitoring Presensi</h1>
        <p class="page-subtitle">Kelola kurikulum mata kuliah, validasi revisi absensi dosen, dan pantau kehadiran harian.</p>
    </div>
</div>

<!-- BAGIAN 1: MANAJEMEN MATA KULIAH -->
<div class="card">
    <div class="card-header">
        <span>Data Master Mata Kuliah</span>
    </div>
    <form action="{{ route('admin.matakuliah.store') }}" method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; align-items: end; margin-bottom: 22px;">
        @csrf
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Kode MK</label>
            <input type="text" name="kode_mk" class="form-control" placeholder="Contoh: SI304" required>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Nama Mata Kuliah</label>
            <input type="text" name="nama_mk" class="form-control" placeholder="Contoh: Basis Data Terdistribusi" required>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Bobot SKS</label>
            <input type="number" name="sks" class="form-control" min="1" max="6" value="3" required>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Semester</label>
            <input type="number" name="semester" class="form-control" min="1" max="8" value="3" required>
        </div>
        <div>
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 10px;">+ Tambah MK</button>
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Mata Kuliah</th>
                    <th>SKS</th>
                    <th>Semester</th>
                    <th>Kelas Aktif</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($mataKuliahList as $mk)
                    <tr>
                        <td><strong>{{ $mk->kode_mk }}</strong></td>
                        <td>{{ $mk->nama_mk }}</td>
                        <td style="white-space: nowrap;">{{ $mk->sks }} SKS</td>
                        <td style="white-space: nowrap;">Semester {{ $mk->semester }}</td>
                        <td style="white-space: nowrap;"><span class="badge badge-blue">{{ $mk->kelas_count }} Kelas</span></td>
                        <td>
                            <form action="{{ route('admin.matakuliah.destroy', $mk->id) }}" method="POST" onsubmit="return confirm('Hapus mata kuliah {{ $mk->nama_mk }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: var(--text-muted);">Belum ada data mata kuliah.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- BAGIAN 2: PERSETUJUAN REVISI ABSENSI DOSEN -->
<div class="card">
    <div class="card-header">
        <span>Riwayat &amp; Persetujuan Revisi Presensi Dosen</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Dosen</th>
                    <th>Mata Kuliah &amp; Kelas</th>
                    <th>Pertemuan</th>
                    <th>Alasan Pengajuan</th>
                    <th>Status</th>
                    <th>Validasi Admin</th>
                </tr>
            </thead>
            <tbody>
                @forelse($revisiList as $rev)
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
                        <td style="white-space: nowrap;">
                            @if($rev->status === 'pending')
                                <span class="badge badge-yellow">Menunggu</span>
                            @elseif($rev->status === 'disetujui')
                                <span class="badge badge-green">Disetujui</span>
                            @else
                                <span class="badge badge-red">Ditolak</span>
                            @endif
                        </td>
                        <td>
                            @if($rev->status === 'pending')
                                <form action="{{ route('admin.revisi.proses', $rev->id) }}" method="POST" style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="catatan_admin" class="form-control" placeholder="Catatan singkat..." style="padding: 5px 8px; width: 150px; font-size: 12px;">
                                    <button type="submit" name="aksi" value="disetujui" class="btn btn-primary btn-sm">Setujui</button>
                                    <button type="submit" name="aksi" value="ditolak" class="btn btn-danger btn-sm">Tolak</button>
                                </form>
                            @else
                                <span style="font-size: 12px; color: var(--text-muted);">{{ $rev->catatan_admin ?? 'Telah diproses' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: var(--text-muted);">Belum ada pengajuan revisi absensi dari dosen.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- BAGIAN 3: MONITORING REKAP PRESENSI PERKULIAHAN -->
<div class="card">
    <div class="card-header">
        <span>Monitoring Rekap Kehadiran Perkuliahan</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Mata Kuliah &amp; Kelas</th>
                    <th>Pertemuan</th>
                    <th>Rekap Kehadiran</th>
                    <th>Status Kunci</th>
                </tr>
            </thead>
            <tbody>
                @forelse($monitoringPertemuan as $ptm)
                    @php
                        $hadir = $ptm->presensi->where('status', 'hadir')->count();
                        $izinSakit = $ptm->presensi->whereIn('status', ['izin', 'sakit'])->count();
                        $alpha = $ptm->presensi->where('status', 'alpha')->count();
                    @endphp
                    <tr>
                        <td style="white-space: nowrap;">{{ \Carbon\Carbon::parse($ptm->tanggal)->format('d M Y') }}</td>
                        <td>
                            <div style="font-weight: 700; margin-bottom: 5px;">
                                {{ $ptm->kelas->mataKuliah->nama_mk }}
                            </div>
                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <span class="badge badge-blue" style="margin: 0;">Kelas {{ $ptm->kelas->nama_kelas }}</span>
                                <span style="font-size: 12px; color: var(--text-muted);">&bull; {{ $ptm->kelas->dosen->name }}</span>
                            </div>
                        </td>
                        <td style="white-space: nowrap; font-weight: 600;">Pertemuan {{ $ptm->pertemuan_ke }}</td>
                        <td style="white-space: nowrap;">
                            <span class="badge badge-green">Hadir: {{ $hadir }}</span>
                            <span class="badge badge-yellow">Izin/Sakit: {{ $izinSakit }}</span>
                            <span class="badge badge-red">Alpha: {{ $alpha }}</span>
                        </td>
                        <td style="white-space: nowrap;">
                            @if($ptm->status_presensi === 'terkunci')
                                <span class="badge badge-red">Terkunci</span>
                            @else
                                <span class="badge badge-blue">Terbuka</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; color: var(--text-muted);">Belum ada catatan presensi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection