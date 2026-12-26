@extends('layouts.app')

@section('title', 'Tugas & Penilaian')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
    <div>
        <h1 style="margin:0 0 4px;">Tugas &amp; Penilaian</h1>
        <p style="margin:0; opacity:0.7;">Kelola tugas pertemuan dan beri nilai jawaban mahasiswa.</p>
    </div>
    <button type="button" class="btn btn-primary" data-toggle="panel-buat-tugas">+ Buat Tugas</button>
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

{{-- Filter Kelas --}}
<div class="card" style="margin-bottom:16px;">
    <form method="GET" action="{{ route('dosen.tugas') }}" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
        <label for="kelas_id" style="font-size:13px; font-weight:600;">Filter Kelas:</label>
        <select id="kelas_id" name="kelas_id" onchange="this.form.submit()" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px;">
            <option value="">Semua Kelas</option>
            @foreach ($kelasList as $k)
                @php $mk = $mataKuliahMap->get($k->mata_kuliah_id); @endphp
                <option value="{{ $k->id }}" @selected($selectedKelasId === $k->id)>
                    {{ $mk->nama_mk ?? 'Mata Kuliah' }} — {{ $k->nama_kelas }}
                </option>
            @endforeach
        </select>
    </form>
</div>

{{-- Form Buat Tugas (Toggle) --}}
<div id="panel-buat-tugas" class="card" style="display:{{ $errors->hasAny(['pertemuan_id', 'judul_tugas', 'instruksi', 'deadline']) ? 'block' : 'none' }}; margin-bottom:20px;">
    <h2 style="margin:0 0 12px; font-size:17px;">Buat Tugas Baru</h2>
    <form method="POST" action="{{ route('dosen.tugas.store') }}" style="display:grid; gap:12px;">
        @csrf
        <div>
            <label style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;">Pilih Pertemuan</label>
            <select name="pertemuan_id" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px;">
                <option value="">-- Pilih Kelas &amp; Pertemuan --</option>
                @foreach ($pertemuanList as $p)
                    @php
                        $k = $kelasMap->get($p->kelas_id);
                        $mk = $k ? $mataKuliahMap->get($k->mata_kuliah_id) : null;
                    @endphp
                    <option value="{{ $p->id }}" @selected(old('pertemuan_id') == $p->id)>
                        {{ $mk->nama_mk ?? '' }} ({{ $k->nama_kelas ?? '' }}) — P{{ $p->pertemuan_ke }}: {{ $p->judul_topik }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;">Judul Tugas</label>
            <input type="text" name="judul_tugas" value="{{ old('judul_tugas') }}" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px;">
        </div>
        <div>
            <label style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;">Instruksi</label>
            <textarea name="instruksi" rows="3" style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px;">{{ old('instruksi') }}</textarea>
        </div>
        <div>
            <label style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;">Deadline (Opsional)</label>
            <input type="datetime-local" name="deadline" value="{{ old('deadline') }}" style="padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px;">
        </div>
        <div style="display:flex; gap:8px;">
            <button type="submit" class="btn btn-primary">Simpan Tugas</button>
            <button type="button" class="btn btn-outline" data-toggle="panel-buat-tugas">Batal</button>
        </div>
    </form>
</div>

{{-- Daftar Tugas --}}
<div class="card" style="margin-bottom:20px;">
    <h2 style="margin:0 0 12px; font-size:17px;">Daftar Tugas</h2>
    @if ($tugasList->isEmpty())
        <p style="margin:0; opacity:0.65;">Belum ada tugas yang dibuat.</p>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Judul Tugas</th>
                        <th>Kelas / Pertemuan</th>
                        <th>Deadline</th>
                        <th>Terkumpul</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tugasList as $t)
                        @php
                            $p = $pertemuanMap->get($t->pertemuan_id);
                            $k = $p ? $kelasMap->get($p->kelas_id) : null;
                            $mk = $k ? $mataKuliahMap->get($k->mata_kuliah_id) : null;
                            $jml = $jumlahKumpulMap->get($t->id, 0);
                        @endphp
                        <tr>
                            <td><strong>{{ $t->judul_tugas }}</strong></td>
                            <td>{{ $mk->nama_mk ?? '-' }} ({{ $k->nama_kelas ?? '-' }}) &middot; P{{ $p->pertemuan_ke ?? '-' }}</td>
                            <td>{{ $t->deadline ?? '-' }}</td>
                            <td><span class="badge badge-blue">{{ $jml }} Jawaban</span></td>
                            <td style="white-space: nowrap;">
                                <div class="aksi-tugas">
                                    <a href="{{ route('dosen.tugas', ['kelas_id' => $k->id ?? null, 'tugas_id' => $t->id]) }}"
                                    class="btn {{ optional($selectedTugas)->id === $t->id ? 'btn-primary' : 'btn-outline' }} btn-sm btn-aksi-tugas">Nilai</a>
                                    <form method="POST" action="{{ route('dosen.tugas.destroy', $t) }}" class="form-aksi-tugas" onsubmit="return confirm('Hapus tugas ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm btn-aksi-tugas">Hapus</button>
                                    </form>
                                </div>
                            </td>

                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- Tabel Penilaian --}}
@if ($selectedTugas)
    <div class="card">
        <h2 style="margin:0 0 6px; font-size:18px;">Penilaian: {{ $selectedTugas->judul_tugas }}</h2>
        @if ($selectedTugas->instruksi)
            <p style="margin:0 0 14px; font-size:13px; opacity:0.75;">{{ $selectedTugas->instruksi }}</p>
        @endif

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>NIM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Status &amp; File</th>
                        <th>Nilai &amp; Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($mahasiswaList as $mhs)
                        @php
                            $row = $pengumpulanRows->get($mhs->id);
                            $fileUrl = null;
                            if ($row && $row->file_jawaban) {
                                $fileUrl = str_starts_with($row->file_jawaban, 'http') || str_starts_with($row->file_jawaban, '/')
                                    ? $row->file_jawaban
                                    : \Illuminate\Support\Facades\Storage::url($row->file_jawaban);
                            }
                        @endphp
                        <tr>
                            <td>{{ $mhs->nomor_induk ?? '-' }}</td>
                            <td>{{ $mhs->name }}</td>
                            <td>
                                @if (!$row)
                                    <span class="badge badge-red">Belum Mengumpulkan</span>
                                @else
                                    <span class="badge {{ $row->nilai !== null ? 'badge-green' : 'badge-yellow' }}">
                                        {{ $row->nilai !== null ? 'Sudah Dinilai' : 'Perlu Dinilai' }}
                                    </span>
                                    <div style="font-size:12px; margin-top:4px;">
                                        @if ($fileUrl)
                                            <a href="{{ $fileUrl }}" target="_blank" style="color:var(--primary, #0ea5e9);">Unduh Jawaban</a>
                                        @endif
                                        <span style="opacity:0.65; margin-left:6px;">{{ $row->waktu_kumpul ?? '-' }}</span>
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if (!$row)
                                    <span style="opacity:0.5;">-</span>
                                @else
                                    <form method="POST" action="{{ route('dosen.tugas.nilai', $row) }}" style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" name="nilai" min="0" max="100" step="0.01" required
                                               value="{{ $row->nilai !== null ? $row->nilai : '' }}"
                                               style="width:80px; padding:6px 8px; border:1px solid #cbd5e1; border-radius:6px;">
                                        <input type="text" name="catatan_dosen" placeholder="Catatan dosen"
                                               value="{{ $row->catatan_dosen }}"
                                               style="padding:6px 8px; border:1px solid #cbd5e1; border-radius:6px;">
                                        <button type="submit" class="btn btn-primary" style="font-size:12px;">Simpan</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="opacity:0.65;">Belum ada mahasiswa di kelas ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

<script>
document.querySelectorAll('[data-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const el = document.getElementById(btn.dataset.toggle);
        if (el) el.style.display = el.style.display === 'none' ? 'block' : 'none';
    });
});
</script>
<style>
    .aksi-tugas {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .form-aksi-tugas {
        margin: 0;
        display: inline-flex;
    }

    .aksi-tugas .btn-aksi-tugas {
        width: 72px;
        height: 32px;
        padding: 0;
        margin: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-sizing: border-box;
        font-family: inherit;
        font-size: 12px;
        line-height: 1;
        text-decoration: none;
    }
</style>
@endsection
