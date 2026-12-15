@extends('layouts.app')

@section('title', 'Monitoring Rekap Kehadiran Perkuliahan')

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
<div class="print-only" style="border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 14px;">
    <h2 style="font-size: 16px; margin-bottom: 3px;">LAPORAN MONITORING REKAP KEHADIRAN PERKULIAHAN</h2>
    <div style="font-size: 11px; color: #333;">
        Portal Akademik Kampus &bull; Dicetak pada: {{ $formatHariTanggal(now()) }}
        &bull; Total Data: {{ $allMonitoringPertemuan->count() }} Pertemuan
        @if($tanggal) &bull; Filter Tanggal: {{ $formatHariTanggal($tanggal) }} @endif
        @if($search) &bull; Kata Kunci: "{{ $search }}" @endif
    </div>
</div>

<div class="page-header no-print">
    <div>
        <h1 class="page-title">Monitoring Rekap Kehadiran Perkuliahan</h1>
        <p class="page-subtitle">Pantau rekapitulasi presensi mahasiswa yang dikelompokkan per hari perkuliahan.</p>
    </div>
    <div>
        <button type="button" onclick="window.print()" class="btn btn-outline">
            Cetak Laporan ({{ $allMonitoringPertemuan->count() }} Data)
        </button>
    </div>
</div>

<div class="card">
    <div class="card-header no-print">
        <span>Rekap Presensi Pertemuan ({{ $monitoringPertemuan->total() }})</span>
        <form action="{{ route('admin.akademik.monitoring') }}" method="GET" style="display: flex; gap: 8px; flex-wrap: wrap;">
            <input type="date" name="tanggal" class="form-control" value="{{ $tanggal }}" style="padding: 6px 10px; width: 160px;">
            <input type="text" name="q" class="form-control" value="{{ $search }}" placeholder="Cari matkul, kelas, dosen..." style="padding: 6px 12px; width: 220px;">
            <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            @if($search || $tanggal)
                <a href="{{ route('admin.akademik.monitoring') }}" class="btn btn-outline btn-sm">Reset</a>
            @endif
        </form>
    </div>

    <!-- TABEL TAMPILAN LAYAR (10 DATA PER HALAMAN) -->
    <div class="table-wrap no-print">
        <table>
            <thead>
                <tr>
                    <th style="width: 60px;">No.</th>
                    <th>Mata Kuliah &amp; Kelas</th>
                    <th>Pertemuan</th>
                    <th>Rekap Kehadiran</th>
                    <th>Status Kunci</th>
                </tr>
            </thead>
            <tbody>
                @php $currentGroupDate = null; @endphp
                @forelse($monitoringPertemuan as $ptm)
                    @php
                        $rowDate = \Carbon\Carbon::parse($ptm->tanggal)->format('Y-m-d');
                        $hadir = $ptm->presensi->where('status', 'hadir')->count();
                        $izinSakit = $ptm->presensi->whereIn('status', ['izin', 'sakit'])->count();
                        $alpha = $ptm->presensi->where('status', 'alpha')->count();
                    @endphp
                    @if($currentGroupDate !== $rowDate)
                        @php $currentGroupDate = $rowDate; @endphp
                        <tr class="day-group-row">
                            <td colspan="5">Hari Perkuliahan: {{ $formatHariTanggal($ptm->tanggal) }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td style="color: var(--text-muted); font-weight: 600;">
                            {{ $monitoringPertemuan->firstItem() + $loop->index }}
                        </td>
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
                        <td colspan="5" style="text-align: center; color: var(--text-muted);">Data rekap presensi tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- TABEL KHUSUS CETAK LAPORAN (SELURUH DATA HASIL FILTER, MUAT PENUH DI KERTAS) -->
    <div class="print-only">
        <table>
            <thead>
                <tr>
                    <th style="width: 36px; text-align: center;">No.</th>
                    <th style="width: 34%;">Mata Kuliah &amp; Kelas</th>
                    <th style="width: 14%;">Pertemuan</th>
                    <th style="width: 34%;">Rekap Kehadiran</th>
                    <th style="width: 12%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @php $printGroupDate = null; @endphp
                @forelse($allMonitoringPertemuan as $ptm)
                    @php
                        $rowDate = \Carbon\Carbon::parse($ptm->tanggal)->format('Y-m-d');
                        $hadir = $ptm->presensi->where('status', 'hadir')->count();
                        $izinSakit = $ptm->presensi->whereIn('status', ['izin', 'sakit'])->count();
                        $alpha = $ptm->presensi->where('status', 'alpha')->count();
                    @endphp
                    @if($printGroupDate !== $rowDate)
                        @php $printGroupDate = $rowDate; @endphp
                        <tr class="day-group-row">
                            <td colspan="5">Hari Perkuliahan: {{ $formatHariTanggal($ptm->tanggal) }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td style="text-align: center; font-weight: 600;">{{ $loop->iteration }}</td>
                        <td>
                            <strong>{{ $ptm->kelas->mataKuliah->nama_mk }}</strong> (Kelas {{ $ptm->kelas->nama_kelas }})<br>
                            <span style="font-size: 9.5px; color: #333;">Dosen: {{ $ptm->kelas->dosen->name }}</span>
                        </td>
                        <td>Pertemuan {{ $ptm->pertemuan_ke }}</td>
                        <td>
                            <span class="badge badge-green">Hadir: {{ $hadir }}</span>
                            <span class="badge badge-yellow">Izin/Sakit: {{ $izinSakit }}</span>
                            <span class="badge badge-red">Alpha: {{ $alpha }}</span>
                        </td>
                        <td>
                            @if($ptm->status_presensi === 'terkunci')
                                <span class="badge badge-red">Terkunci</span>
                            @else
                                <span class="badge badge-blue">Terbuka</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center;">Data rekap presensi tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- INFORMASI URUTAN DATA & NAVIGASI ANGKA HALAMAN -->
    @if($monitoringPertemuan->total() > 0)
        @php
            $currentPage = $monitoringPertemuan->currentPage();
            $lastPage = $monitoringPertemuan->lastPage();
            $startPage = max(1, $currentPage - 2);
            $endPage = min($lastPage, $currentPage + 2);
        @endphp
        <div class="no-print" style="margin-top: 22px; padding-top: 18px; border-top: 1.5px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
            <div style="font-size: 13px; color: var(--text-muted);">
                Menampilkan urutan data ke-<strong>{{ $monitoringPertemuan->firstItem() }}</strong> sampai <strong>{{ $monitoringPertemuan->lastItem() }}</strong>
                dari total <strong>{{ $monitoringPertemuan->total() }}</strong> pertemuan
                <span style="margin-left: 6px;">(Halaman <strong>{{ $currentPage }}</strong> dari <strong>{{ $lastPage }}</strong>)</span>
            </div>

            @if($monitoringPertemuan->hasPages())
                <nav style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                    @if($monitoringPertemuan->onFirstPage())
                        <span class="btn btn-outline btn-sm" style="opacity: 0.45; cursor: not-allowed;">&laquo; Sebelumnya</span>
                    @else
                        <a href="{{ $monitoringPertemuan->previousPageUrl() }}" class="btn btn-outline btn-sm">&laquo; Sebelumnya</a>
                    @endif

                    @for($page = $startPage; $page <= $endPage; $page++)
                        @if($page === $currentPage)
                            <span class="btn btn-primary btn-sm">{{ $page }}</span>
                        @else
                            <a href="{{ $monitoringPertemuan->url($page) }}" class="btn btn-outline btn-sm">{{ $page }}</a>
                        @endif
                    @endfor

                    @if($monitoringPertemuan->hasMorePages())
                        <a href="{{ $monitoringPertemuan->nextPageUrl() }}" class="btn btn-outline btn-sm">Berikutnya &raquo;</a>
                    @else
                        <span class="btn btn-outline btn-sm" style="opacity: 0.45; cursor: not-allowed;">Berikutnya &raquo;</span>
                    @endif
                </nav>
            @endif
        </div>
    @endif

    <!-- TANDA TANGAN PENGESAHAN LAPORAN CETAK -->
    <div class="print-only" style="margin-top: 28px; text-align: right; font-size: 11px;">
        <div>Mengetahui, Administrator Akademik</div>
        <div style="margin-top: 46px; font-weight: 700;">{{ Auth::user()->name }}</div>
    </div>
</div>
@endsection