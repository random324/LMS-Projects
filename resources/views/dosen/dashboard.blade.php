@extends('layouts.app')

@section('title', 'Dashboard Dosen')

@section('content')
<div style="margin-bottom:20px;">
    <h1 style="margin:0 0 4px;">Dashboard &amp; Kelas Saya</h1>
    <p style="margin:0; opacity:0.7;">Selamat datang, {{ auth()->user()->name }}</p>
</div>

@if (session('success'))
    <div class="card" style="margin-bottom:16px; border-left:4px solid #16a34a;">{{ session('success') }}</div>
@endif

{{-- Statistik Ringkas --}}
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:16px; margin-bottom:20px;">
    <div class="card">
        <div style="font-size:13px; opacity:0.65;">Kelas Diampu</div>
        <div style="font-size:28px; font-weight:700; margin-top:4px;">{{ $kelasList->count() }}</div>
    </div>
    <div class="card">
        <div style="font-size:13px; opacity:0.65;">Total Mahasiswa</div>
        <div style="font-size:28px; font-weight:700; margin-top:4px;">{{ $totalMahasiswa }}</div>
    </div>
    <div class="card">
        <div style="font-size:13px; opacity:0.65;">Tugas Belum Dinilai</div>
        <div style="font-size:28px; font-weight:700; margin-top:4px;">{{ $tugasBelumDinilai }}</div>
    </div>
    <div class="card">
        <div style="font-size:13px; opacity:0.65;">Revisi Presensi Pending</div>
        <div style="font-size:28px; font-weight:700; margin-top:4px;">{{ $revisiPending }}</div>
    </div>
</div>

{{-- Daftar Kelas yang Diampu --}}
<div class="card">
    <h2 style="margin:0 0 14px; font-size:18px;">Kelas yang Diampu</h2>
    @if ($kelasList->isEmpty())
        <p style="margin:0; opacity:0.65;">Belum ada kelas yang ditugaskan oleh Admin untuk akun Anda.</p>
    @else
        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(280px, 1fr)); gap:16px;">
            @foreach ($kelasList as $kelas)
                @php
                    $mk = $mataKuliahMap->get($kelas->mata_kuliah_id);
                    $jmlMhs = $jumlahMhsPerKelas->get($kelas->id, 0);
                    $jmlPert = $jumlahPertemuanPerKelas->get($kelas->id, 0);
                @endphp
                <div class="card" style="padding:16px; display:flex; flex-direction:column; gap:10px; box-shadow:none; border:1px solid #dbeafe;">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px;">
                        <div>
                            <div style="font-size:12px; opacity:0.65;">
                                {{ $mk->kode_mk ?? '-' }} &middot; {{ $kelas->tahun_ajaran }}
                                @if (!empty($mk?->prodi))
                                    &middot; {{ $mk->prodi }}
                                @endif
                            </div>
                            <h3 style="margin:4px 0; font-size:16px;">{{ $mk->nama_mk ?? 'Mata Kuliah' }}</h3>
                            <span class="badge badge-blue">{{ $kelas->nama_kelas }}</span>
                        </div>
                        <button type="button" class="badge badge-blue btn-copy-kode" data-kode="{{ $kelas->kode_gabung }}" style="cursor:pointer; border:none; font-family:monospace;" title="Salin kode gabung">
                            {{ $kelas->kode_gabung }}
                        </button>
                    </div>

                    <div style="font-size:13px; opacity:0.8;">
                        @if ($kelas->hari && $kelas->jam_mulai && $kelas->jam_berakhir)
                            {{ $kelas->hari }}, {{ substr($kelas->jam_mulai, 0, 5) }}–{{ substr($kelas->jam_berakhir, 0, 5) }}
                        @else
                            Jadwal belum diatur
                        @endif
                    </div>

                    <div style="font-size:13px; opacity:0.75; display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                        <span>{{ $jmlMhs }}/{{ $kelas->maks_mahasiswa ?? '-' }} Mhs</span>
                        <span>{{ $jmlPert }}/16 Pertemuan</span>
                        <span class="badge {{ $kelas->dibuka_untuk_mahasiswa ? 'badge-green' : 'badge-red' }}">
                            {{ $kelas->dibuka_untuk_mahasiswa ? 'Dibuka' : 'Ditutup' }}
                        </span>
                    </div>

                    <div style="display:flex; gap:8px; margin-top:auto; padding-top:4px;">
                        <a href="{{ route('dosen.kelas.show', $kelas) }}" class="btn btn-primary" style="font-size:13px;">Kelola Kelas</a>
                        <a href="{{ route('dosen.presensi', ['kelas_id' => $kelas->id]) }}" class="btn btn-outline" style="font-size:13px;">Presensi</a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<script>
document.querySelectorAll('.btn-copy-kode').forEach((btn) => {
    btn.addEventListener('click', () => {
        const kode = btn.dataset.kode;
        navigator.clipboard?.writeText(kode).then(() => {
            btn.textContent = 'Disalin!';
            setTimeout(() => { btn.textContent = kode; }, 1200);
        });
    });
});
</script>
@endsection
