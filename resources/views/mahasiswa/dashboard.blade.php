@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa')

@section('content')
<div class="page-header" style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px;">
    <div>
        <h1 class="page-title">Dashboard &amp; Kelas Kuliah</h1>
        <p class="page-subtitle">Selamat datang, {{ auth()->user()->name }}</p>
    </div>
    <button type="button" class="btn btn-primary" data-toggle="panel-gabung-kelas">+ Gabung Kelas</button>
</div>

{{-- Panel Gabung Kelas (Toggle) --}}
<div id="panel-gabung-kelas" class="card" style="display: {{ $errors->has('kode_gabung') ? 'block' : 'none' }}; margin-bottom: 20px;">
    <div class="card-header">
        <span>Gabung Kelas Baru</span>
        <button type="button" class="btn btn-outline btn-sm" data-toggle="panel-gabung-kelas">Tutup</button>
    </div>

    <form method="POST" action="{{ route('mahasiswa.kelas.gabung-kode') }}" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 20px;">
        @csrf
        <div class="form-group" style="flex: 1; min-width: 220px; margin-bottom: 0;">
            <label for="kode_gabung" class="form-label">Masukkan Kode Gabung dari Dosen</label>
            <input type="text" id="kode_gabung" name="kode_gabung" class="form-control" value="{{ old('kode_gabung') }}" style="text-transform: uppercase; font-family: monospace;" required>
        </div>
        <button type="submit" class="btn btn-primary">Gabung dengan Kode</button>
    </form>

    <div style="border-top: 1px solid rgba(148, 163, 184, 0.3); padding-top: 14px;">
        <h3 style="margin: 0 0 10px; font-size: 15px;">Kelas yang Sedang Dibuka</h3>
        @if($kelasDibuka->isEmpty())
            <p style="margin: 0; font-size: 13px; color: var(--text-muted);">Belum ada kelas tambahan yang sedang dibuka untuk pendaftaran.</p>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Mata Kuliah</th>
                            <th>Kelas</th>
                            <th>Dosen Pengampu</th>
                            <th>Jadwal</th>
                            <th>Kuota</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($kelasDibuka as $kd)
                            @php
                                $mkD = $mataKuliahMap->get($kd->mata_kuliah_id);
                                $dsnD = $dosenMap->get($kd->dosen_id);
                                $jmlD = (int) $jumlahMhsPerKelas->get($kd->id, 0);
                                $penuh = $kd->maks_mahasiswa !== null && $jmlD >= (int) $kd->maks_mahasiswa;
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $mkD->nama_mk ?? 'Mata Kuliah' }}</strong>
                                    <div style="font-size: 12px; color: var(--text-muted);">
                                        {{ $mkD->kode_mk ?? '-' }} &middot; {{ $mkD->sks ?? '-' }} SKS
                                    </div>
                                </td>
                                <td><span class="badge badge-blue">{{ $kd->nama_kelas }}</span></td>
                                <td>{{ $dsnD->name ?? 'Belum ditentukan' }}</td>
                                <td style="font-size: 13px;">
                                    @if($kd->hari && $kd->jam_mulai && $kd->jam_berakhir)
                                        {{ $kd->hari }}, {{ substr($kd->jam_mulai, 0, 5) }}–{{ substr($kd->jam_berakhir, 0, 5) }}
                                    @else
                                        <span style="color: var(--text-muted);">Belum diatur</span>
                                    @endif
                                </td>
                                <td>{{ $jmlD }}/{{ $kd->maks_mahasiswa ?? '-' }}</td>
                                <td>
                                    @if($penuh)
                                        <span class="badge badge-red">Penuh</span>
                                    @else
                                        <form method="POST" action="{{ route('mahasiswa.kelas.gabung', $kd) }}" style="margin: 0;">
                                            @csrf
                                            <button type="submit" class="btn btn-primary btn-sm">Gabung</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

{{-- Statistik Ringkas --}}
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 16px; margin-bottom: 20px;">
    <div class="card">
        <div style="font-size: 13px; color: var(--text-muted);">Kelas Diikuti</div>
        <div style="font-size: 28px; font-weight: 700; margin-top: 4px;">{{ $kelasDiikuti->count() }}</div>
    </div>
    <div class="card">
        <div style="font-size: 13px; color: var(--text-muted);">Tugas Belum Kumpul</div>
        <div style="font-size: 28px; font-weight: 700; margin-top: 4px;">{{ $tugasBelumKumpul }}</div>
    </div>
    <div class="card">
        <div style="font-size: 13px; color: var(--text-muted);">Rata-rata Nilai</div>
        <div style="font-size: 28px; font-weight: 700; margin-top: 4px;">{{ $rataNilai !== null ? $rataNilai : '-' }}</div>
    </div>
    <div class="card">
        <div style="font-size: 13px; color: var(--text-muted);">Kehadiran ({{ $totalPresensiTercatat }} Pert.)</div>
        <div style="font-size: 28px; font-weight: 700; margin-top: 4px;">{{ $persenHadir !== null ? $persenHadir . '%' : '-' }}</div>
    </div>
</div>

{{-- Daftar Kelas Kuliah Saya --}}
<div class="card">
    <div class="card-header">
        <span>Kelas Kuliah Saya</span>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('mahasiswa.tugas') }}" class="btn btn-outline btn-sm">Tugas Saya</a>
            <a href="{{ route('mahasiswa.presensi') }}" class="btn btn-outline btn-sm">Rekap Presensi</a>
        </div>
    </div>

    @if($kelasDiikuti->isEmpty())
        <p style="margin: 0; color: var(--text-muted);">
            Anda belum mengikuti kelas mana pun. Klik <strong>+ Gabung Kelas</strong> untuk mendaftar menggunakan kode dosen atau memilih kelas yang sedang dibuka.
        </p>
    @else
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px;">
            @foreach($kelasDiikuti as $kelas)
                @php
                    $mk = $mataKuliahMap->get($kelas->mata_kuliah_id);
                    $dsn = $dosenMap->get($kelas->dosen_id);
                    $jmlMhs = $jumlahMhsPerKelas->get($kelas->id, 0);
                    $jmlPert = $jumlahPertemuanPerKelas->get($kelas->id, 0);
                @endphp
                <div class="card" style="padding: 16px; display: flex; flex-direction: column; gap: 10px; box-shadow: none; border: 1px solid rgba(14, 165, 233, 0.25);">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px;">
                        <div>
                            <div style="font-size: 12px; color: var(--text-muted);">
                                {{ $mk->kode_mk ?? '-' }} &middot; {{ $kelas->tahun_ajaran }}
                                @if(!empty($mk?->sks))
                                    &middot; {{ $mk->sks }} SKS
                                @endif
                            </div>
                            <h3 style="margin: 4px 0; font-size: 16px;">{{ $mk->nama_mk ?? 'Mata Kuliah' }}</h3>
                            <span class="badge badge-blue">{{ $kelas->nama_kelas }}</span>
                        </div>
                    </div>

                    <div style="font-size: 13px; color: var(--text-muted);">
                        Dosen: <strong>{{ $dsn->name ?? 'Belum ditentukan' }}</strong>
                    </div>

                    <div style="font-size: 13px; color: var(--text-muted);">
                        @if($kelas->hari && $kelas->jam_mulai && $kelas->jam_berakhir)
                            {{ $kelas->hari }}, {{ substr($kelas->jam_mulai, 0, 5) }}–{{ substr($kelas->jam_berakhir, 0, 5) }}
                        @else
                            Jadwal belum diatur
                        @endif
                    </div>

                    <div style="font-size: 13px; color: var(--text-muted); display: flex; gap: 12px; flex-wrap: wrap;">
                        <span>{{ $jmlMhs }}/{{ $kelas->maks_mahasiswa ?? '-' }} Mhs</span>
                        <span>{{ $jmlPert }}/16 Pertemuan</span>
                    </div>

                    <div style="display: flex; gap: 8px; margin-top: auto; padding-top: 6px;">
                        <a href="{{ route('mahasiswa.kelas.show', $kelas) }}" class="btn btn-primary btn-sm">Masuk Kelas</a>
                        <a href="{{ route('mahasiswa.presensi', ['kelas_id' => $kelas->id]) }}" class="btn btn-outline btn-sm">Presensi</a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<script>
document.querySelectorAll('[data-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const el = document.getElementById(btn.dataset.toggle);
        if (el) el.style.display = el.style.display === 'none' ? 'block' : 'none';
    });
});
</script>
@endsection
