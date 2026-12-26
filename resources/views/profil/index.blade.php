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

        @php
            $passwordErrorMsg = collect([
                $errors->first('current_password'),
                $errors->first('password'),
            ])->filter()->implode("\n");

            $passwordErrorField = $errors->has('current_password')
                ? 'current_password'
                : ($errors->has('password') ? 'password' : '');
        @endphp

        <form
            id="form-ganti-password"
            action="{{ route('profil.password') }}"
            method="POST"
            data-error-msg="{{ $passwordErrorMsg }}"
            data-error-field="{{ $passwordErrorField }}"
        >
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="current_password" class="form-label">Password Saat Ini</label>
                <input
                    type="password"
                    id="current_password"
                    name="current_password"
                    class="form-control @error('current_password') input-error @enderror"
                    placeholder="Masukkan password lama / bawaan"
                    required
                >
                @error('current_password')
                    <small style="color: #dc2626; font-weight: 600; display: block; margin-top: 4px;">
                        {{ $message }}
                    </small>
                @enderror
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password Baru (Minimal 6 Karakter)</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control @error('password') input-error @enderror"
                    placeholder="Masukkan password baru"
                    required
                >
                @error('password')
                    <small style="color: #dc2626; font-weight: 600; display: block; margin-top: 4px;">
                        {{ $message }}
                    </small>
                @enderror
            </div>

            <div class="form-group">
                <label for="password_confirmation" class="form-label">Konfirmasi Password Baru</label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    class="form-control"
                    placeholder="Ulangi password baru"
                    required
                >
                <small id="password-match-status" aria-live="polite" style="display: block; margin-top: 4px; font-weight: 600;"></small>
            </div>

            <button type="submit" class="btn btn-primary">Perbarui Password</button>
        </form>
    </div>
</div>

<style>
    .input-error {
        border-color: #dc2626 !important;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('form-ganti-password');
    const currentInput = document.getElementById('current_password');
    const newInput = document.getElementById('password');
    const confirmInput = document.getElementById('password_confirmation');
    const statusText = document.getElementById('password-match-status');

    function cekKecocokan() {
        const baru = newInput.value;
        const konfirmasi = confirmInput.value;

        if (!konfirmasi) {
            statusText.textContent = '';
            confirmInput.style.borderColor = '';
            return;
        }

        if (baru === konfirmasi) {
            if (baru.length < 6) {
                statusText.textContent = '⚠ Password cocok, tetapi minimal 6 karakter.';
                statusText.style.color = '#d97706';
                confirmInput.style.borderColor = '#d97706';
            } else {
                statusText.textContent = '✓ Password baru cocok.';
                statusText.style.color = '#16a34a';
                confirmInput.style.borderColor = '#16a34a';
            }
        } else {
            statusText.textContent = '✕ Konfirmasi password baru tidak cocok.';
            statusText.style.color = '#dc2626';
            confirmInput.style.borderColor = '#dc2626';
        }
    }

    currentInput?.addEventListener('input', function () {
        this.classList.remove('input-error');
    });

    newInput?.addEventListener('input', function () {
        this.classList.remove('input-error');
        cekKecocokan();
    });

    confirmInput?.addEventListener('input', cekKecocokan);

    form?.addEventListener('submit', function (e) {
        if (!currentInput.value.trim()) {
            e.preventDefault();
            alert('Password saat ini wajib diisi.');
            currentInput.focus();
            return;
        }

        if (newInput.value.length < 6) {
            e.preventDefault();
            alert('Password baru minimal 6 karakter.');
            newInput.focus();
            return;
        }

        if (newInput.value !== confirmInput.value) {
            e.preventDefault();
            cekKecocokan();
            alert('Konfirmasi password baru tidak cocok. Pastikan kedua input sama.');
            confirmInput.focus();
        }
    });

    const serverError = form?.dataset.errorMsg || '';
    const errorField = form?.dataset.errorField || '';
    if (serverError) {
        setTimeout(function () {
            alert(serverError);
            if (errorField === 'current_password') {
                currentInput?.focus();
            } else if (errorField === 'password') {
                newInput?.focus();
            }
        }, 100);
    }
});
</script>
@endsection

