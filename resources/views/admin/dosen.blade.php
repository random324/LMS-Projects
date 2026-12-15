@extends('layouts.app')

@section('title', 'Manajemen Data Dosen')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Manajemen Data Dosen</h1>
        <p class="page-subtitle">Kelola akun dosen pengampu mata kuliah. Akun baru memakai password awal <code>dosen123</code>.</p>
    </div>
</div>

<!-- IMPORT MASSAL DOSEN VIA CSV / EXCEL -->
<div class="card" style="border-left: 5px solid var(--primary);">
    <div class="card-header">
        <span>Import Massal Akun Dosen (CSV / Excel)</span>
        <a href="{{ route('admin.dosen.template') }}" class="btn btn-outline btn-sm">
            Unduh Template CSV
        </a>
    </div>

    <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 18px;">
        Masukkan banyak data dosen sekaligus menggunakan file <strong>.csv</strong> dengan urutan kolom <code>nidn, nama_lengkap, prodi, email</code>. Seluruh akun baru otomatis memakai password awal <code>dosen123</code> dan data NIDN yang sudah terdaftar akan dilewati otomatis.
    </p>

    <form action="{{ route('admin.dosen.import') }}" method="POST" enctype="multipart/form-data" style="display: flex; flex-wrap: wrap; gap: 14px; align-items: end;">
        @csrf
        <div class="form-group" style="margin-bottom: 0; flex: 1; min-width: 260px;">
            <label for="file_csv_dosen" class="form-label">Pilih File CSV (.csv)</label>
            <input type="file" id="file_csv_dosen" name="file_csv" class="form-control" accept=".csv,text/csv" required>
        </div>
        <div>
            <button type="submit" class="btn btn-primary" style="padding: 11px 20px;">
                Upload &amp; Import Data
            </button>
        </div>
    </form>
</div>

<!-- FORM TAMBAH DOSEN BARU -->
<div class="card">
    <div class="card-header">
        <span>Registrasi Dosen Baru (Satuan)</span>
    </div>
    <form action="{{ route('admin.dosen.store') }}" method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; align-items: end;">
        @csrf
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">NIDN</label>
            <input type="text" name="nomor_induk" class="form-control" placeholder="Contoh: 0015099203" required>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Nama Lengkap &amp; Gelar</label>
            <input type="text" name="name" class="form-control" placeholder="Contoh: Rina Wijaya, M.Kom." required>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Homebase / Bidang Keahlian</label>
            <input type="text" name="prodi" class="form-control" placeholder="Contoh: Teknik Informatika" required>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Email Kampus</label>
            <input type="email" name="email" class="form-control" placeholder="dosen@kampus.ac.id">
        </div>
        <div>
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 10px;">+ Simpan Dosen</button>
        </div>
    </form>
</div>

<!-- DAFTAR & PENCARIAN DOSEN -->
<div class="card">
    <div class="card-header">
        <span>Daftar Dosen Terdaftar ({{ $dosenList->total() }})</span>
        <form action="{{ route('admin.dosen') }}" method="GET" style="display: flex; gap: 8px;">
            <input type="text" name="q" class="form-control" value="{{ $search }}" placeholder="Cari NIDN, nama, atau prodi..." style="padding: 6px 12px; width: 240px;">
            <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            @if($search)
                <a href="{{ route('admin.dosen') }}" class="btn btn-outline btn-sm">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width: 60px;">No.</th>
                    <th>NIDN</th>
                    <th>Nama Dosen</th>
                    <th>Homebase Prodi</th>
                    <th>Kelas Diampu</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dosenList as $dsn)
                    <tr>
                        <td style="color: var(--text-muted); font-weight: 600;">
                            {{ $dosenList->firstItem() + $loop->index }}
                        </td>
                        <td><strong>{{ $dsn->nomor_induk }}</strong></td>
                        <td>
                            {{ $dsn->name }}<br>
                            <span style="font-size: 12px; color: var(--text-muted);">{{ $dsn->email ?? 'Belum ada email' }}</span>
                        </td>
                        <td>{{ $dsn->prodi }}</td>
                        <td style="white-space: nowrap;"><span class="badge badge-blue">{{ $dsn->kelas_diampu_count }} Kelas</span></td>
                       <td>
                            <div class="row-action-wrapper">
                                <form id="edit-form-dosen-{{ $dsn->id }}" class="inline-edit-form" action="{{ route('admin.dosen.update', $dsn->id) }}" method="POST" hidden>
                                    @csrf
                                    @method('PUT')
                                    <div class="form-group">
                                        <label class="form-label">NIDN</label>
                                        <input type="text" name="nomor_induk" class="form-control" value="{{ $dsn->nomor_induk }}" required>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Nama &amp; Gelar</label>
                                        <input type="text" name="name" class="form-control" value="{{ $dsn->name }}" required>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Homebase Prodi</label>
                                        <input type="text" name="prodi" class="form-control" value="{{ $dsn->prodi }}" required>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="email" class="form-control" value="{{ $dsn->email }}">
                                    </div>
                                    <label style="display: flex; gap: 6px; font-size: 12px; margin-bottom: 10px;">
                                        <input type="checkbox" name="reset_password" value="1"> Reset password ke <code>dosen123</code>
                                    </label>
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
                                </form>

                                <div class="action-buttons-row">
                                    <button type="button" class="btn btn-outline btn-action" onclick="toggleEditForm('edit-form-dosen-{{ $dsn->id }}', this)">Edit</button>

                                    <form action="{{ route('admin.dosen.destroy', $dsn->id) }}" method="POST" onsubmit="return confirm('Hapus data dosen {{ $dsn->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-action">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: var(--text-muted);">Data dosen tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- INFORMASI URUTAN DATA & NAVIGASI ANGKA HALAMAN -->
    @if($dosenList->total() > 0)
        @php
            $currentPage = $dosenList->currentPage();
            $lastPage = $dosenList->lastPage();
            $startPage = max(1, $currentPage - 2);
            $endPage = min($lastPage, $currentPage + 2);
        @endphp

        <div style="margin-top: 22px; padding-top: 18px; border-top: 1.5px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
            <div style="font-size: 13px; color: var(--text-muted);">
                Menampilkan urutan data ke-<strong>{{ $dosenList->firstItem() }}</strong> sampai <strong>{{ $dosenList->lastItem() }}</strong>
                dari total <strong>{{ $dosenList->total() }}</strong> dosen
                <span style="margin-left: 6px;">(Halaman <strong>{{ $currentPage }}</strong> dari <strong>{{ $lastPage }}</strong>)</span>
            </div>

            @if($dosenList->hasPages())
                <nav aria-label="Navigasi Halaman Dosen" style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                    {{-- Tombol Sebelumnya --}}
                    @if($dosenList->onFirstPage())
                        <span class="btn btn-outline btn-sm" style="opacity: 0.45; cursor: not-allowed;">&laquo; Sebelumnya</span>
                    @else
                        <a href="{{ $dosenList->previousPageUrl() }}" class="btn btn-outline btn-sm">&laquo; Sebelumnya</a>
                    @endif

                    {{-- Halaman Pertama jika terlewati --}}
                    @if($startPage > 1)
                        <a href="{{ $dosenList->url(1) }}" class="btn btn-outline btn-sm">1</a>
                        @if($startPage > 2)
                            <span style="padding: 0 4px; color: var(--text-muted);">...</span>
                        @endif
                    @endif

                    {{-- Deretan Angka Halaman --}}
                    @for($page = $startPage; $page <= $endPage; $page++)
                        @if($page === $currentPage)
                            <span class="btn btn-primary btn-sm" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $dosenList->url($page) }}" class="btn btn-outline btn-sm">{{ $page }}</a>
                        @endif
                    @endfor

                    {{-- Halaman Terakhir jika terlewati --}}
                    @if($endPage < $lastPage)
                        @if($endPage < $lastPage - 1)
                            <span style="padding: 0 4px; color: var(--text-muted);">...</span>
                        @endif
                        <a href="{{ $dosenList->url($lastPage) }}" class="btn btn-outline btn-sm">{{ $lastPage }}</a>
                    @endif

                    {{-- Tombol Berikutnya --}}
                    @if($dosenList->hasMorePages())
                        <a href="{{ $dosenList->nextPageUrl() }}" class="btn btn-outline btn-sm">Berikutnya &raquo;</a>
                    @else
                        <span class="btn btn-outline btn-sm" style="opacity: 0.45; cursor: not-allowed;">Berikutnya &raquo;</span>
                    @endif
                </nav>
            @endif
        </div>
    @endif
</div>
@endsection