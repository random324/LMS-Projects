@extends('layouts.app')

@section('title', ($mataKuliah->nama_mk ?? 'Kelas') . ' - ' . $kelas->nama_kelas)

@section('content')
<div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
    <div>
        <a href="{{ route('dosen.dashboard') }}" style="font-size:13px; color:var(--primary, #0ea5e9); text-decoration:none;">&larr; Kembali ke Dashboard</a>
        <h1 style="margin:4px 0;">{{ $mataKuliah->nama_mk ?? 'Mata Kuliah' }} — {{ $kelas->nama_kelas }}</h1>
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; font-size:13px; opacity:0.8;">
            <span>Kode Gabung:</span>
            <span class="badge badge-blue" style="font-family:monospace;">{{ $kelas->kode_gabung }}</span>
            <span>&middot; {{ $kelas->tahun_ajaran }}</span>
            @if ($kelas->hari && $kelas->jam_mulai && $kelas->jam_berakhir)
                <span>&middot; {{ $kelas->hari }}, {{ substr($kelas->jam_mulai, 0, 5) }}–{{ substr($kelas->jam_berakhir, 0, 5) }}</span>
            @endif
        </div>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <button type="button" class="btn btn-outline" data-toggle="panel-mahasiswa">Lihat Mahasiswa ({{ $mahasiswaList->count() }}/{{ $kelas->maks_mahasiswa ?? '-' }})</button>
        <button type="button" class="btn btn-primary" data-toggle="panel-pertemuan">+ Tambah Pertemuan</button>
    </div>
</div>

@if (session('success'))
    <div class="card" style="margin-bottom:16px; border-left:4px solid #16a34a;">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div class="card" style="margin-bottom:16px; border-left:4px solid #dc2626;">
        <ul style="margin:0; padding-left:18px;">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Daftar Mahasiswa (Toggle) --}}
<div id="panel-mahasiswa" class="card" style="display:none; margin-bottom:20px;">
    <h2 style="margin:0 0 12px; font-size:17px;">Mahasiswa Terdaftar</h2>
    @if ($mahasiswaList->isEmpty())
        <p style="margin:0; opacity:0.65;">Belum ada mahasiswa yang terdaftar di kelas ini.</p>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIM</th>
                        <th>Nama</th>
                        <th>Prodi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($mahasiswaList as $i => $mhs)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $mhs->nomor_induk ?? '-' }}</td>
                            <td>{{ $mhs->name }}</td>
                            <td>{{ $mhs->prodi ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- Form Tambah Pertemuan (Toggle) --}}
<div id="panel-pertemuan" class="card" style="display:{{ $errors->hasAny(['pertemuan_ke', 'judul_topik', 'tanggal']) ? 'block' : 'none' }}; margin-bottom:20px;">
    <h2 style="margin:0 0 12px; font-size:17px;">Tambah Pertemuan Baru (1–16)</h2>
    <form method="POST" action="{{ route('dosen.pertemuan.store', $kelas) }}" style="display:grid; gap:12px;">
        @csrf
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:12px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;">Pertemuan Ke</label>
                <input type="number" name="pertemuan_ke" min="1" max="16" value="{{ old('pertemuan_ke') }}" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;">Tanggal</label>
                <input type="date" name="tanggal" value="{{ old('tanggal') }}" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px;">
            </div>
        </div>
        <div>
            <label style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;">Judul Topik</label>
            <input type="text" name="judul_topik" value="{{ old('judul_topik') }}" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px;">
        </div>
        <div style="display:flex; gap:8px;">
            <button type="submit" class="btn btn-primary">Simpan Pertemuan</button>
            <button type="button" class="btn btn-outline" data-toggle="panel-pertemuan">Batal</button>
        </div>
    </form>
</div>

{{-- Daftar Pertemuan --}}
<div style="display:grid; gap:16px;">
    @forelse ($pertemuanList as $pertemuan)
        @php
            $materiItems = $materiByPertemuan->get($pertemuan->id, collect());
            $tugasItems = $tugasByPertemuan->get($pertemuan->id, collect());
        @endphp
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:10px; padding-bottom:12px; border-bottom:1px solid #e2e8f0;">
                <div>
                    <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                        <span class="badge badge-blue">Pertemuan {{ $pertemuan->pertemuan_ke }}</span>
                        <span class="badge {{ $pertemuan->status_presensi === 'terbuka' ? 'badge-green' : 'badge-red' }}">
                            Presensi {{ ucfirst($pertemuan->status_presensi) }}
                        </span>
                        <span style="font-size:13px; opacity:0.65;">{{ $pertemuan->tanggal }}</span>
                    </div>
                    <h3 style="margin:6px 0 0;">{{ $pertemuan->judul_topik }}</h3>
                </div>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <a href="{{ route('dosen.presensi', ['kelas_id' => $kelas->id, 'pertemuan_id' => $pertemuan->id]) }}" class="btn btn-outline" style="font-size:13px;">Presensi</a>
                    <a href="{{ route('dosen.tugas', ['kelas_id' => $kelas->id]) }}" class="btn btn-outline" style="font-size:13px;">Tugas ({{ $tugasItems->count() }})</a>
                    <button type="button" class="btn btn-primary" style="font-size:13px;" data-toggle="form-materi-{{ $pertemuan->id }}">+ Materi</button>
                </div>
            </div>

            {{-- Form Tambah Materi (Toggle) --}}
            <div id="form-materi-{{ $pertemuan->id }}" style="display:none; margin-top:14px; padding:14px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px;">
                <form method="POST" action="{{ route('dosen.materi.store', $pertemuan) }}" enctype="multipart/form-data" style="display:grid; gap:10px;">
                    @csrf
                    <div>
                        <label style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;">Judul Materi</label>
                        <input type="text" name="judul_materi" required style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px;">
                    </div>
                    <div>
                        <label style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;">Deskripsi (Opsional)</label>
                        <textarea name="deskripsi" rows="2" style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px;"></textarea>
                    </div>
                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:10px;">
                        <div>
                            <label style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;">Upload File (Opsional, maks 10 MB)</label>
                            <input type="file" name="file_materi" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip">
                        </div>
                        <div>
                            <label style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;">Link Eksternal (Opsional)</label>
                            <input type="url" name="link_eksternal" style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px;">
                        </div>
                    </div>
                    <div style="display:flex; gap:8px;">
                        <button type="submit" class="btn btn-primary" style="font-size:13px;">Simpan Materi</button>
                        <button type="button" class="btn btn-outline" style="font-size:13px;" data-toggle="form-materi-{{ $pertemuan->id }}">Batal</button>
                    </div>
                </form>
            </div>

            {{-- List Materi --}}
            <div style="margin-top:12px; display:grid; gap:8px;">
                @forelse ($materiItems as $materi)
                    @php
                        $fileUrl = null;
                        if ($materi->file_path) {
                            $fileUrl = str_starts_with($materi->file_path, 'http') || str_starts_with($materi->file_path, '/')
                                ? $materi->file_path
                                : \Illuminate\Support\Facades\Storage::url($materi->file_path);
                        }
                    @endphp
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; padding:10px 12px; background:#f4f9fd; border-radius:8px; border:1px solid #dbeafe;">
                        <div>
                            <strong>{{ $materi->judul_materi }}</strong>
                            @if ($materi->deskripsi)
                                <div style="font-size:13px; opacity:0.75;">{{ $materi->deskripsi }}</div>
                            @endif
                            <div style="display:flex; gap:10px; margin-top:4px; font-size:13px;">
                                @if ($fileUrl)
                                    <a href="{{ $fileUrl }}" target="_blank" style="color:var(--primary, #0ea5e9);">Unduh File</a>
                                @endif
                                @if ($materi->link_eksternal)
                                    <a href="{{ $materi->link_eksternal }}" target="_blank" style="color:var(--primary, #0ea5e9);">Buka Tautan</a>
                                @endif
                            </div>
                        </div>
                        <form method="POST" action="{{ route('dosen.materi.destroy', $materi) }}" onsubmit="return confirm('Hapus materi ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger" style="font-size:12px;">Hapus</button>
                        </form>
                    </div>
                @empty
                    <p style="margin:0; font-size:13px; opacity:0.6;">Belum ada materi pada pertemuan ini.</p>
                @endforelse
            </div>
        </div>
    @empty
        <div class="card">
            <p style="margin:0; opacity:0.7;">Belum ada pertemuan. Klik <strong>+ Tambah Pertemuan</strong> untuk memulai.</p>
        </div>
    @endforelse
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
