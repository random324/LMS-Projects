@extends('layouts.app')

@section('title', 'Riwayat & Persetujuan Revisi Presensi')

@section('content')
@php
    $hariIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulanIndo = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $formatHariTanggal = function ($date) use ($hariIndo, $bulanIndo) {
        $dt = \Carbon\Carbon::parse($date);
        return $hariIndo[$dt->dayOfWeek] . ', ' . $dt->day . ' ' . $bulanIndo[$dt->month] . ' ' . $dt->year;
    };
@endphp

<!-- KOP LAPORAN (MUNCUL SAAT DICETAK) -->
<div class="print-only" style="border-bottom: 2px solid #000; padding-bottom: 12px; margin-bottom: 18px;">
    <h2 style="font-size: 18px; margin-bottom: 4px;">LAPORAN RIWAYAT &amp; PERSETUJUAN REVISI PRESENSI DOSEN</h2>
    <div style="font-size: 12px; color: #333;">
        Portal Akademik Kampus &bull; Dicetak pada: {{ $formatHariTanggal(now()) }}
        @if($tanggal) &bull; Filter Tanggal: {{ $formatHariTanggal($tanggal) }} @endif
        @if($search) &bull; Kata Kunci: "{{ $search }}" @endif
    </div>
</div>

<div class="page-header no-print">
    <div>
        <h1 class="page-title">Riwayat &amp; Persetujuan Revisi Presensi Dosen</h1>
        <p class="page-subtitle">Tinjau permohonan pembukaan kunci absensi dosen yang dikelompokkan per hari.</p>
    </div>
    <div>
        <button type="button" onclick="window.print()" class="btn btn-outline">
            Cetak Laporan
        </button>
    </div>
</div>

<div class="card">
    <div class="card-header no-print">
        <span>Daftar Pengajuan Revisi ({{ $revisiList->total() }})</span>
        <form action="{{ route('admin.akademik.revisi') }}" method="GET" style="display: flex; gap: 8px; flex-wrap: wrap;">
            <input type="date" name="tanggal" class="form-control" value="{{ $tanggal }}" style="padding: 6px 10px; width: 160px;">
            <input type="text" name="q" class="form-control" value="{{ $search }}" placeholder="Cari dosen, kelas, status..." style="padding: 6px 12px; width: 220px;">
            <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            @if($search || $tanggal)
                <a href="{{ route('admin.akademik.revisi') }}" class="btn btn-outline btn-sm">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width: 60px;">No.</th>
                    <th>Dosen Pengaju</th>
                    <th>Mata Kuliah &amp; Kelas</th>
                    <th>Pertemuan</th>
                    <th>Alasan Pengajuan</th>
                    <th>Status</th>
                    <th class="col-aksi">Validasi Admin</th>
                </tr>
            </thead>
            <tbody>
                @php $currentGroupDate = null; @endphp
                @forelse($revisiList as $rev)
                    @php $rowDate = $rev->created_at->format('Y-m-d'); @endphp
                    @if($currentGroupDate !== $rowDate)
                        @php $currentGroupDate = $rowDate; @endphp
                        <tr class="day-group-row">
                            <td colspan="7">Hari Pengajuan: {{ $formatHariTanggal($rev->created_at) }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td style="color: var(--text-muted); font-weight: 600;">
                            {{ $revisiList->firstItem() + $loop->index }}
                        </td>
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
                        <td class="col-aksi">
                            @if($rev->status === 'pending')
                                <form action="{{ route('admin.akademik.revisi.proses', $rev->id) }}" method="POST" style="display: flex; gap: 6px; flex-wrap: wrap;">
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
                        <td colspan="7" style="text-align: center; color: var(--text-muted);">Belum ada data pengajuan revisi presensi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- INFORMASI URUTAN DATA & NAVIGASI ANGKA HALAMAN -->
    @if($revisiList->total() > 0)
        @php
            $currentPage = $revisiList->currentPage();
            $lastPage = $revisiList->lastPage();
            $startPage = max(1, $currentPage - 2);
            $endPage = min($lastPage, $currentPage + 2);
        @endphp
        <div class="no-print" style="margin-top: 22px; padding-top: 18px; border-top: 1.5px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
            <div style="font-size: 13px; color: var(--text-muted);">
                Menampilkan urutan data ke-<strong>{{ $revisiList->firstItem() }}</strong> sampai <strong>{{ $revisiList->lastItem() }}</strong>
                dari total <strong>{{ $revisiList->total() }}</strong> pengajuan
                <span style="margin-left: 6px;">(Halaman <strong>{{ $currentPage }}</strong> dari <strong>{{ $lastPage }}</strong>)</span>
            </div>

            @if($revisiList->hasPages())
                <nav style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                    @if($revisiList->onFirstPage())
                        <span class="btn btn-outline btn-sm" style="opacity: 0.45; cursor: not-allowed;">&laquo; Sebelumnya</span>
                    @else
                        <a href="{{ $revisiList->previousPageUrl() }}" class="btn btn-outline btn-sm">&laquo; Sebelumnya</a>
                    @endif

                    @for($page = $startPage; $page <= $endPage; $page++)
                        @if($page === $currentPage)
                            <span class="btn btn-primary btn-sm">{{ $page }}</span>
                        @else
                            <a href="{{ $revisiList->url($page) }}" class="btn btn-outline btn-sm">{{ $page }}</a>
                        @endif
                    @endfor

                    @if($revisiList->hasMorePages())
                        <a href="{{ $revisiList->nextPageUrl() }}" class="btn btn-outline btn-sm">Berikutnya &raquo;</a>
                    @else
                        <span class="btn btn-outline btn-sm" style="opacity: 0.45; cursor: not-allowed;">Berikutnya &raquo;</span>
                    @endif
                </nav>
            @endif
        </div>
    @endif

    <!-- TANDA TANGAN PENGESAHAN LAPORAN CETAK -->
    <div class="print-only" style="margin-top: 36px; text-align: right; font-size: 12px;">
        <div>Mengetahui, Administrator Akademik</div>
        <div style="margin-top: 52px; font-weight: 700;">{{ Auth::user()->name }}</div>
    </div>
</div>
@endsection