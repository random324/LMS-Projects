@extends('layouts.app')

@section('title', 'Manajemen Data Mahasiswa')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Manajemen Data Mahasiswa</h1>
        <p class="page-subtitle">Kelola akun mahasiswa. Akun baru otomatis memakai password awal <code>mhs123</code>.</p>
    </div>
</div>

<!-- FORM TAMBAH MAHASISWA BARU -->
<div class="card" style="border-left: 5px solid var(--primary);">
    <div class="card-header">
        <span>Import Massal Akun Mahasiswa (CSV / Excel)</span>
        <a href="{{ route('admin.mahasiswa.template') }}" class="btn btn-outline btn-sm">
            Unduh Template CSV
        </a>
    </div>

    <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 18px;">
        Masukkan ratusan data mahasiswa sekaligus menggunakan file <strong>.csv</strong> (bisa diedit melalui Microsoft Excel atau Google Sheets). Seluruh akun baru otomatis menggunakan password awal <code>mhs123</code> dan data NIM yang sudah terdaftar akan dilewati secara otomatis.
    </p>

    <form action="{{ route('admin.mahasiswa.import') }}" method="POST" enctype="multipart/form-data" style="display: flex; flex-wrap: wrap; gap: 14px; align-items: end;">
        @csrf
        <div class="form-group" style="margin-bottom: 0; flex: 1; min-width: 260px;">
            <label for="file_csv" class="form-label">Pilih File CSV (.csv)</label>
            <input type="file" id="file_csv" name="file_csv" class="form-control" accept=".csv,text/csv" required>
        </div>
        <div>
            <button type="submit" class="btn btn-primary" style="padding: 11px 20px;">
                Upload &amp; Import Data
            </button>
        </div>
    </form>
</div>
<div class="card">
    <div class="card-header">
        <span>Registrasi Mahasiswa Baru</span>
    </div>
    <form action="{{ route('admin.mahasiswa.store') }}" method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; align-items: end;">
        @csrf
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">NIM</label>
            <input type="text" name="nomor_induk" class="form-control" placeholder="Contoh: 202501003" required>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Nama Lengkap</label>
            <input type="text" name="name" class="form-control" placeholder="Nama lengkap mahasiswa" required>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Program Studi</label>
            <input type="text" name="prodi" class="form-control" placeholder="Contoh: Sistem Informasi" required>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Email (Opsional)</label>
            <input type="email" name="email" class="form-control" placeholder="mhs@kampus.ac.id">
        </div>
        <div>
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 10px;">+ Simpan Mahasiswa</button>
        </div>
    </form>
</div>

<!-- DAFTAR & PENCARIAN MAHASISWA -->
<div class="card">
    <div class="card-header">
        <span>Daftar Mahasiswa Terdaftar ({{ $mahasiswaList->total() }})</span>
        <form action="{{ route('admin.mahasiswa') }}" method="GET" style="display: flex; gap: 8px;">
            <input type="text" name="q" class="form-control" value="{{ $search }}" placeholder="Cari NIM, nama, atau prodi..." style="padding: 6px 12px; width: 240px;">
            <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            @if($search)
                <a href="{{ route('admin.mahasiswa') }}" class="btn btn-outline btn-sm">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width: 60px;">No.</th>
                    <th>NIM</th>
                    <th>Nama Lengkap</th>
                    <th>Program Studi</th>
                    <th>Status Password</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($mahasiswaList as $mhs)
                    <tr>
                        <td style="color: var(--text-muted); font-weight: 600;">
                            {{ $mahasiswaList->firstItem() + $loop->index }}
                        </td>
                        <td><strong>{{ $mhs->nomor_induk }}</strong></td>
                        <td>
                            {{ $mhs->name }}<br>
                            <span style="font-size: 12px; color: var(--text-muted);">{{ $mhs->email ?? 'Belum ada email' }}</span>
                        </td>
                        <td>{{ $mhs->prodi }}</td>
                        <td>
                            @if($mhs->must_change_password)
                                <span class="badge badge-yellow">Belum Ganti Awal</span>
                            @else
                                <span class="badge badge-green">Aktif</span>
                            @endif
                        </td>
                        <td>
                            <div class="row-action-wrapper">
                                <form id="edit-form-mhs-{{ $mhs->id }}" class="inline-edit-form" action="{{ route('admin.mahasiswa.update', $mhs->id) }}" method="POST" hidden>
                                    @csrf
                                    @method('PUT')
                                    <div class="form-group">
                                        <label class="form-label">NIM</label>
                                        <input type="text" name="nomor_induk" class="form-control" value="{{ $mhs->nomor_induk }}" required>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Nama</label>
                                        <input type="text" name="name" class="form-control" value="{{ $mhs->name }}" required>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Prodi</label>
                                        <input type="text" name="prodi" class="form-control" value="{{ $mhs->prodi }}" required>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="email" class="form-control" value="{{ $mhs->email }}">
                                    </div>
                                    <label style="display: flex; gap: 6px; font-size: 12px; margin-bottom: 10px;">
                                        <input type="checkbox" name="reset_password" value="1"> Reset password ke <code>mhs123</code>
                                    </label>
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
                                </form>

                                <div class="action-buttons-row">
                                    <button type="button" class="btn btn-outline btn-action" onclick="toggleEditForm('edit-form-mhs-{{ $mhs->id }}', this)">Edit</button>

                                    <form action="{{ route('admin.mahasiswa.destroy', $mhs->id) }}" method="POST" onsubmit="return confirm('Hapus data mahasiswa {{ $mhs->name }}?')">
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
                        <td colspan="6" style="text-align: center; color: var(--text-muted);">Data mahasiswa tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- INFORMASI URUTAN DATA & NAVIGASI ANGKA HALAMAN -->
    @if($mahasiswaList->total() > 0)
        @php
            $currentPage = $mahasiswaList->currentPage();
            $lastPage = $mahasiswaList->lastPage();
            $startPage = max(1, $currentPage - 2);
            $endPage = min($lastPage, $currentPage + 2);
        @endphp

        <div style="margin-top: 22px; padding-top: 18px; border-top: 1.5px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
            <div style="font-size: 13px; color: var(--text-muted);">
                Menampilkan urutan data ke-<strong>{{ $mahasiswaList->firstItem() }}</strong> sampai <strong>{{ $mahasiswaList->lastItem() }}</strong>
                dari total <strong>{{ $mahasiswaList->total() }}</strong> mahasiswa
                <span style="margin-left: 6px;">(Halaman <strong>{{ $currentPage }}</strong> dari <strong>{{ $lastPage }}</strong>)</span>
            </div>

            @if($mahasiswaList->hasPages())
                <nav aria-label="Navigasi Halaman Mahasiswa" style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                    {{-- Tombol Sebelumnya --}}
                    @if($mahasiswaList->onFirstPage())
                        <span class="btn btn-outline btn-sm" style="opacity: 0.45; cursor: not-allowed;">&laquo; Sebelumnya</span>
                    @else
                        <a href="{{ $mahasiswaList->previousPageUrl() }}" class="btn btn-outline btn-sm">&laquo; Sebelumnya</a>
                    @endif

                    {{-- Halaman Pertama jika terlewati --}}
                    @if($startPage > 1)
                        <a href="{{ $mahasiswaList->url(1) }}" class="btn btn-outline btn-sm">1</a>
                        @if($startPage > 2)
                            <span style="padding: 0 4px; color: var(--text-muted);">...</span>
                        @endif
                    @endif

                    {{-- Deretan Angka Halaman --}}
                    @for($page = $startPage; $page <= $endPage; $page++)
                        @if($page === $currentPage)
                            <span class="btn btn-primary btn-sm" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $mahasiswaList->url($page) }}" class="btn btn-outline btn-sm">{{ $page }}</a>
                        @endif
                    @endfor

                    {{-- Halaman Terakhir jika terlewati --}}
                    @if($endPage < $lastPage)
                        @if($endPage < $lastPage - 1)
                            <span style="padding: 0 4px; color: var(--text-muted);">...</span>
                        @endif
                        <a href="{{ $mahasiswaList->url($lastPage) }}" class="btn btn-outline btn-sm">{{ $lastPage }}</a>
                    @endif

                    {{-- Tombol Berikutnya --}}
                    @if($mahasiswaList->hasMorePages())
                        <a href="{{ $mahasiswaList->nextPageUrl() }}" class="btn btn-outline btn-sm">Berikutnya &raquo;</a>
                    @else
                        <span class="btn btn-outline btn-sm" style="opacity: 0.45; cursor: not-allowed;">Berikutnya &raquo;</span>
                    @endif
                </nav>
            @endif
        </div>
    @endif
</div>@endsection