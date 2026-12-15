@extends('layouts.app')

@section('title', 'Data Master Mata Kuliah')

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
    <h2 style="font-size: 18px; margin-bottom: 4px;">LAPORAN DATA MASTER MATA KULIAH</h2>
    <div style="font-size: 12px; color: #333;">
        Portal Akademik Kampus &bull; Dicetak pada: {{ $formatHariTanggal(now()) }}
        @if($tanggal) &bull; Filter Tanggal: {{ $formatHariTanggal($tanggal) }} @endif
        @if($search) &bull; Kata Kunci: "{{ $search }}" @endif
    </div>
</div>

<div class="page-header no-print">
    <div>
        <h1 class="page-title">Data Master Mata Kuliah</h1>
        <p class="page-subtitle">Kelola kurikulum mata kuliah, bobot SKS, pencarian data, serta cetak laporan kurikulum.</p>
    </div>
    <div>
        <button type="button" onclick="window.print()" class="btn btn-outline">
            Cetak Laporan
        </button>
    </div>
</div>

<!-- FORM TAMBAH MATA KULIAH -->
<div class="card no-print">
    <div class="card-header">
        <span>Tambah Mata Kuliah Baru</span>
    </div>
    <form action="{{ route('admin.akademik.matakuliah.store') }}" method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; align-items: end;">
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
</div>

<!-- DAFTAR MATA KULIAH (DIKELOMPOKKAN PER HARI & PAGINATION 10 DATA) -->
<div class="card">
    <div class="card-header no-print">
        <span>Daftar Mata Kuliah ({{ $mataKuliahList->total() }})</span>
        <form action="{{ route('admin.akademik.matakuliah') }}" method="GET" style="display: flex; gap: 8px; flex-wrap: wrap;">
            <input type="date" name="tanggal" class="form-control" value="{{ $tanggal }}" style="padding: 6px 10px; width: 160px;">
            <input type="text" name="q" class="form-control" value="{{ $search }}" placeholder="Cari kode, nama MK, semester..." style="padding: 6px 12px; width: 220px;">
            <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            @if($search || $tanggal)
                <a href="{{ route('admin.akademik.matakuliah') }}" class="btn btn-outline btn-sm">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width: 60px;">No.</th>
                    <th>Kode MK</th>
                    <th>Nama Mata Kuliah</th>
                    <th>SKS</th>
                    <th>Semester</th>
                    <th>Kelas Aktif</th>
                    <th class="col-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @php $currentGroupDate = null; @endphp
                @forelse($mataKuliahList as $mk)
                    @php $rowDate = $mk->created_at->format('Y-m-d'); @endphp
                    @if($currentGroupDate !== $rowDate)
                        @php $currentGroupDate = $rowDate; @endphp
                        <tr class="day-group-row">
                            <td colspan="7">Tanggal Input: {{ $formatHariTanggal($mk->created_at) }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td style="color: var(--text-muted); font-weight: 600;">
                            {{ $mataKuliahList->firstItem() + $loop->index }}
                        </td>
                        <td><strong>{{ $mk->kode_mk }}</strong></td>
                        <td>{{ $mk->nama_mk }}</td>
                        <td style="white-space: nowrap;">{{ $mk->sks }} SKS</td>
                        <td style="white-space: nowrap;">Semester {{ $mk->semester }}</td>
                        <td style="white-space: nowrap;"><span class="badge badge-blue">{{ $mk->kelas_count }} Kelas</span></td>
                        <td class="col-aksi">
                            <form action="{{ route('admin.akademik.matakuliah.destroy', $mk->id) }}" method="POST" onsubmit="return confirm('Hapus mata kuliah {{ $mk->nama_mk }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; color: var(--text-muted);">Data mata kuliah tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- INFORMASI URUTAN DATA & NAVIGASI ANGKA HALAMAN -->
    @if($mataKuliahList->total() > 0)
        @php
            $currentPage = $mataKuliahList->currentPage();
            $lastPage = $mataKuliahList->lastPage();
            $startPage = max(1, $currentPage - 2);
            $endPage = min($lastPage, $currentPage + 2);
        @endphp
        <div class="no-print" style="margin-top: 22px; padding-top: 18px; border-top: 1.5px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
            <div style="font-size: 13px; color: var(--text-muted);">
                Menampilkan urutan data ke-<strong>{{ $mataKuliahList->firstItem() }}</strong> sampai <strong>{{ $mataKuliahList->lastItem() }}</strong>
                dari total <strong>{{ $mataKuliahList->total() }}</strong> mata kuliah
                <span style="margin-left: 6px;">(Halaman <strong>{{ $currentPage }}</strong> dari <strong>{{ $lastPage }}</strong>)</span>
            </div>

            @if($mataKuliahList->hasPages())
                <nav style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                    @if($mataKuliahList->onFirstPage())
                        <span class="btn btn-outline btn-sm" style="opacity: 0.45; cursor: not-allowed;">&laquo; Sebelumnya</span>
                    @else
                        <a href="{{ $mataKuliahList->previousPageUrl() }}" class="btn btn-outline btn-sm">&laquo; Sebelumnya</a>
                    @endif

                    @for($page = $startPage; $page <= $endPage; $page++)
                        @if($page === $currentPage)
                            <span class="btn btn-primary btn-sm">{{ $page }}</span>
                        @else
                            <a href="{{ $mataKuliahList->url($page) }}" class="btn btn-outline btn-sm">{{ $page }}</a>
                        @endif
                    @endfor

                    @if($mataKuliahList->hasMorePages())
                        <a href="{{ $mataKuliahList->nextPageUrl() }}" class="btn btn-outline btn-sm">Berikutnya &raquo;</a>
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