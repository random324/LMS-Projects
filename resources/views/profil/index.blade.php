@extends('layouts.app')

@section('title', 'Profil & Keamanan Akun')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Profil &amp; Keamanan Akun</h1>
        <p class="page-subtitle">Kelola identitas akademik dan perbarui password akun Anda secara berkala.</p>
    </div>
</div>

@if($user->must_change_password)
    <div class="card" style="background: #fffbeb; border: 1px solid #fde047; border-left: 5px solid #eab308;">
        <strong style="color: #854d0e; font-size: 15px; display: block; margin-bottom: 4px;">
            Aktivasi Keamanan Login Perdana Diperlukan
        </strong>
        <p style="color: #713f12; font-size: 13px;">
            Akun Anda masih menggunakan password bawaan dari Administrator. Silakan ganti password Anda pada formulir <strong>Ubah Password</strong> di bawah ini untuk membuka akses ke seluruh menu dashboard.
        </p>
    </div>
@endif

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 24px;">
    <!-- FORM INFORMASI PROFIL -->
    <div class="card">
        <div class="card-header">
            <span>Informasi Identitas Akademik</span>
            <span class="badge badge-blue">{{ strtoupper($user->role) }}</span>
        </div>

        <form action="{{ route('profil.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label class="form-label">
                    {{ $user->role === 'mahasiswa' ? 'NIM (Nomor Induk Mahasiswa)' : ($user->role === 'dosen' ? 'NIDN' : 'ID Administrator') }}
                </label>
                <input type="text" class="form-control" value="{{ $user->nomor_induk }}" disabled style="background: #f1f5f9; color: #64748b;">
            </div>

            <div class="form-group">
                <label class="form-label">Program Studi / Unit</label>
                <input type="text" class="form-control" value="{{ $user->prodi ?? '-' }}" disabled style="background: #f1f5f9; color: #64748b;">
            </div>

            <div class="form-group">
                <label for="name" class="form-label">Nama Lengkap &amp; Gelar</label>
                <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
            </div>

            <div class="form-group">
                <label for="email" class="form-label">Alamat Email</label>
                <input type="email" id="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" placeholder="nama@kampus.ac.id">
            </div>

            <button type="submit" class="btn btn-primary">Simpan Perubahan Profil</button>
        </form>
    </div>

    <!-- FORM UBAH PASSWORD -->
    <div class="card">
        <div class="card-header">
            <span>Keamanan &amp; Ubah Password</span>
        </div>

        <form action="{{ route('profil.password') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="current_password" class="form-label">Password Saat Ini</label>
                <input type="password" id="current_password" name="current_password" class="form-control" placeholder="Masukkan password lama / bawaan" required>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password Baru (Minimal 6 Karakter)</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password baru" required>
            </div>

            <div class="form-group">
                <label for="password_confirmation" class="form-label">Konfirmasi Password Baru</label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Ulangi password baru" required>
            </div>

            <button type="submit" class="btn btn-primary">Perbarui Password</button>
        </form>
    </div>
</div>
@endsection