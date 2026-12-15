@extends('layouts.guest')

@section('title', 'Masuk Portal')

@section('content')
<div style="flex: 1; display: flex; align-items: center; justify-content: center; padding: 32px 16px;">
    <div style="width: 100%; max-width: 440px;">
        <div class="card" style="padding: 32px; border: 1px solid var(--primary-border); box-shadow: 0 12px 28px rgba(14, 165, 233, 0.1);">
            <div style="text-align: center; margin-bottom: 24px;">
                <span class="brand-badge" style="font-size: 14px; padding: 6px 14px; display: inline-block; margin-bottom: 12px;">
                    IT-LMS KAMPUS
                </span>
                <h2 style="font-size: 22px; font-weight: 800; color: var(--text-main);">Masuk ke Portal Akademik</h2>
                <p style="color: var(--text-muted); font-size: 13px; margin-top: 4px;">
                    Gunakan <strong>NIM</strong> (Mahasiswa), <strong>NIDN</strong> (Dosen), atau <strong>ID/Email</strong> (Admin)
                </p>
            </div>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning">{{ session('warning') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.proses') }}" method="POST">
                @csrf

                <div class="form-group">
                    <label for="login_id" class="form-label">NIM / NIDN / Email</label>
                    <input
                        type="text"
                        id="login_id"
                        name="login_id"
                        class="form-control"
                        value="{{ old('login_id') }}"
                        placeholder="Contoh: 202501001 atau 0011058801"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        placeholder="Masukkan password akun Anda"
                        required
                    >
                </div>

                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px;">
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--text-muted); cursor: pointer;">
                        <input type="checkbox" name="remember"> Ingat sesi saya
                    </label>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 11px; font-size: 14px;">
                    Masuk Sekarang
                </button>
            </form>
        </div>

        <!-- REFERENSI AKUN UJI COBA (SEEDER) -->
        <div style="background: #ffffff; border: 1px dashed var(--primary-border); border-radius: 12px; padding: 14px 16px; font-size: 12px; color: var(--text-muted);">
            <strong style="color: var(--primary-hover); display: block; margin-bottom: 6px;">Akun Simulasi Seeder (Untuk Pengujian):</strong>
            <div>&bull; <strong>Admin:</strong> <code>ADM001</code> / <code>admin123</code></div>
            <div>&bull; <strong>Dosen:</strong> <code>0011058801</code> / <code>dosen123</code></div>
            <div>&bull; <strong>Mahasiswa:</strong> <code>202501001</code> / <code>mhs123</code></div>
            <div>&bull; <strong>Uji Reset Password Awal:</strong> <code>202501002</code> / <code>mhs123</code></div>
        </div>
    </div>
</div>
@endsection