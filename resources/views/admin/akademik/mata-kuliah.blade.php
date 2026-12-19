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

<datalist id="bidang-keahlian-mk-list">
    @foreach($daftarBidangKeahlian as $bidang)
        <option value="{{ $bidang }}">
    @endforeach
</datalist>

<!-- KOP LAPORAN -->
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
        <p class="page-subtitle">Kelola kurikulum, bobot SKS, dan bidang keahlian agar sinkron otomatis dengan dosen pengampu di Manajemen Kelas.</p>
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
            <label class="form-label">Bidang Keahlian</label>
            <input type="text" name="bidang_keahlian" list="bidang-keahlian-mk-list" class="form-control" placeholder="Pilih / ketik keahlian...">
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

<!-- DAFTAR MATA KULIAH -->
<div class="card">
    <div class="card-header no-print">
        <span>Daftar Mata Kuliah ({{ $mataKuliahList->total() }})</span>
        <form action="{{ route('admin.akademik.matakuliah') }}" method="GET" style="display: flex; gap: 8px; flex-wrap: wrap;">
            <input type="date" name="tanggal" class="form-control" value="{{ $tanggal }}" style="padding: 6px 10px; width: 160px;">
            <input type="text" name="q" class="form-control" value="{{ $search }}" placeholder="Cari kode, nama MK, keahlian..." style="padding: 6px 12px; width: 220px;">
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
                    <th>Nama Mata Kuliah &amp; Keahlian</th>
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
                        <td>
                            <div style="font-weight: 700;">{{ $mk->nama_mk }}</div>
                            @if($mk->bidang_keahlian)
                                <span class="badge badge-blue" style="margin-top: 4px;">{{ $mk->bidang_keahlian }}</span>
                            @else
                                <span style="font-size: 12px; color: var(--text-muted);">Bidang belum diisi</span>
                            @endif
                        </td>
                        <td style="white-space: nowrap;">{{ $mk->sks }} SKS</td>
                        <td style="white-space: nowrap;">Semester {{ $mk->semester }}</td>
                        <td style="white-space: nowrap;"><span class="badge badge-blue">{{ $mk->kelas_count }} Kelas</span></td>
                        <td class="col-aksi">
                            <div class="action-buttons-row">
                                <button
                                    type="button"
                                    class="btn btn-outline btn-action"
                                    data-id="{{ $mk->id }}"
                                    data-kode="{{ $mk->kode_mk }}"
                                    data-nama="{{ $mk->nama_mk }}"
                                    data-bidang="{{ $mk->bidang_keahlian ?? '' }}"
                                    data-sks="{{ $mk->sks }}"
                                    data-semester="{{ $mk->semester }}"
                                    onclick="bukaModalEditMk(this)"
                                >Edit</button>
                                <form action="{{ route('admin.akademik.matakuliah.destroy', $mk->id) }}" method="POST" onsubmit="return confirm('Hapus mata kuliah {{ $mk->nama_mk }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-action">Hapus</button>
                                </form>
                            </div>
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

    <div class="print-only" style="margin-top: 36px; text-align: right; font-size: 12px;">
        <div>Mengetahui, Administrator Akademik</div>
        <div style="margin-top: 52px; font-weight: 700;">{{ Auth::user()->name }}</div>
    </div>
</div>

<!-- MODAL EDIT MATA KULIAH -->
<div id="modal-edit-mk" class="modal-overlay no-print" hidden onclick="if(event.target === this) tutupModalEditMk()">
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="modal-edit-mk-title">
        <div class="modal-header">
            <h3 id="modal-edit-mk-title" class="modal-title">Edit Mata Kuliah</h3>
            <button type="button" class="modal-close" onclick="tutupModalEditMk()" aria-label="Tutup">&times;</button>
        </div>
        <form id="form-edit-mk" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-body" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Kode MK</label>
                    <input type="text" id="edit_mk_kode" name="kode_mk" class="form-control" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Nama Mata Kuliah</label>
                    <input type="text" id="edit_mk_nama" name="nama_mk" class="form-control" required>
                </div>
                <div class="form-group" style="margin-bottom: 0; grid-column: 1 / -1;">
                    <label class="form-label">Bidang Keahlian</label>
                    <input type="text" id="edit_mk_bidang" name="bidang_keahlian" list="bidang-keahlian-mk-list" class="form-control" placeholder="Pilih / ketik keahlian...">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Bobot SKS</label>
                    <input type="number" id="edit_mk_sks" name="sks" class="form-control" min="1" max="6" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Semester</label>
                    <input type="number" id="edit_mk_semester" name="semester" class="form-control" min="1" max="8" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="tutupModalEditMk()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<div id="mk-config" hidden data-url-update-base="{{ url('admin/akademik/mata-kuliah') }}"></div>

<script>
    const modalEditMk = document.getElementById('modal-edit-mk');
    const formEditMk = document.getElementById('form-edit-mk');
    const urlUpdateMkBase = document.getElementById('mk-config').dataset.urlUpdateBase;

    function bukaModalEditMk(btn) {
        formEditMk.action = `${urlUpdateMkBase}/${btn.dataset.id}`;
        document.getElementById('edit_mk_kode').value = btn.dataset.kode;
        document.getElementById('edit_mk_nama').value = btn.dataset.nama;
        document.getElementById('edit_mk_bidang').value = btn.dataset.bidang;
        document.getElementById('edit_mk_sks').value = btn.dataset.sks;
        document.getElementById('edit_mk_semester').value = btn.dataset.semester;
        modalEditMk.removeAttribute('hidden');
        document.body.style.overflow = 'hidden';
    }

    function tutupModalEditMk() {
        modalEditMk.setAttribute('hidden', '');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modalEditMk.hasAttribute('hidden')) {
            tutupModalEditMk();
        }
    });
</script>
@endsection
