@extends('layouts.app')

@section('title', 'Tugas Saya')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Tugas Saya</h1>
        <p class="page-subtitle">Pantau batas waktu, kumpulkan jawaban, dan cek nilai dari seluruh kelas Anda.</p>
    </div>
</div>

{{-- Filter Kelas & Status --}}
<div class="card" style="margin-bottom: 16px;">
    <form method="GET" action="{{ route('mahasiswa.tugas') }}" style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;">
        <div class="form-group" style="margin-bottom: 0; min-width: 220px;">
            <label for="filter_kelas" class="form-label">Filter Kelas</label>
            <select id="filter_kelas" name="kelas_id" class="form-control" onchange="this.form.submit()">
                <option value="">Semua Kelas</option>
                @foreach($kelasList as $k)
                    @php $mk = $mataKuliahMap->get($k->mata_kuliah_id); @endphp
                    <option value="{{ $k->id }}" @selected($selectedKelasId === $k->id)>
                        {{ $mk->nama_mk ?? 'Mata Kuliah' }} — {{ $k->nama_kelas }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group" style="margin-bottom: 0; min-width: 180px;">
            <label for="filter_status" class="form-label">Status Tugas</label>
            <select id="filter_status" name="status" class="form-control" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="belum" @selected($selectedStatus === 'belum')>Belum Dikumpulkan</option>
                <option value="terkumpul" @selected($selectedStatus === 'terkumpul')>Menunggu Nilai</option>
                <option value="dinilai" @selected($selectedStatus === 'dinilai')>Sudah Dinilai</option>
            </select>
        </div>
    </form>
</div>

{{-- Daftar Tugas --}}
<div class="card">
    <div class="card-header">
        <span>Daftar Tugas</span>
        <span class="badge badge-blue">{{ $tugasList->count() }} Tugas</span>
    </div>

    @if($tugasList->isEmpty())
        <p style="margin: 0; color: var(--text-muted);">Tidak ada tugas yang sesuai dengan filter.</p>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tugas</th>
                        <th>Kelas / Pertemuan</th>
                        <th>Deadline</th>
                        <th>Status / Nilai</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tugasList as $t)
                        @php
                            $p = $pertemuanMap->get($t->pertemuan_id);
                            $k = $p ? $kelasMap->get($p->kelas_id) : null;
                            $mk = $k ? $mataKuliahMap->get($k->mata_kuliah_id) : null;
                            $sub = $pengumpulanMap->get($t->id);
                            $lewatDeadline = $t->deadline ? \Carbon\Carbon::parse($t->deadline)->isPast() : false;
                            $bisaKumpul = !$lewatDeadline && (!$sub || $sub->nilai === null);
                            $subUrl = null;
                            if ($sub && $sub->file_jawaban) {
                                $subUrl = str_starts_with($sub->file_jawaban, 'http') || str_starts_with($sub->file_jawaban, '/')
                                    ? $sub->file_jawaban
                                    : \Illuminate\Support\Facades\Storage::url($sub->file_jawaban);
                            }
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $t->judul_tugas }}</strong>
                                @if($t->instruksi)
                                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">{{ $t->instruksi }}</div>
                                @endif
                                @if($sub && $sub->catatan_dosen)
                                    <div style="font-size: 12px; margin-top: 4px;">Catatan: <strong>{{ $sub->catatan_dosen }}</strong></div>
                                @endif
                            </td>
                            <td>
                                {{ $mk->nama_mk ?? '-' }} ({{ $k->nama_kelas ?? '-' }}) &middot; P{{ $p->pertemuan_ke ?? '-' }}
                            </td>
                            <td style="font-size: 13px;">
                                {{ $t->deadline ?? '-' }}
                                @if($lewatDeadline && !$sub)
                                    <div><span class="badge badge-red">Ditutup</span></div>
                                @endif
                            </td>
                            <td>
                                @if(!$sub)
                                    <span class="badge badge-red">Belum Kumpul</span>
                                @elseif($sub->nilai !== null)
                                    <span class="badge badge-green">Nilai: {{ $sub->nilai }}</span>
                                @else
                                    <span class="badge badge-yellow">Menunggu Nilai</span>
                                @endif
                                @if($subUrl)
                                    <div style="font-size: 12px; margin-top: 4px;">
                                        <a href="{{ $subUrl }}" target="_blank">Unduh File</a>
                                    </div>
                                @endif
                            </td>
                            <td style="white-space: nowrap;">
                                <div class="aksi-mhs">
                                    @if($bisaKumpul)
                                        <button type="button" class="btn btn-primary btn-sm btn-aksi-mhs" data-toggle="row-upload-{{ $t->id }}">
                                            {{ $sub ? 'Ganti File' : 'Kumpulkan' }}
                                        </button>
                                    @endif
                                    @if($k)
                                        <a href="{{ route('mahasiswa.kelas.show', $k) }}" class="btn btn-outline btn-sm btn-aksi-mhs">Kelas</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @if($bisaKumpul)
                            <tr id="row-upload-{{ $t->id }}" style="display: none;">
                                <td colspan="5">
                                    <form method="POST" action="{{ route('mahasiswa.tugas.kumpul', $t) }}" enctype="multipart/form-data" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                                        @csrf
                                        <input type="file" name="file_jawaban" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.rar,.txt,.jpg,.jpeg,.png" required>
                                        <button type="submit" class="btn btn-primary btn-sm">Unggah Jawaban</button>
                                        <button type="button" class="btn btn-outline btn-sm" data-toggle="row-upload-{{ $t->id }}">Batal</button>
                                        <span style="font-size: 12px; color: var(--text-muted);">Maks. 10 MB</span>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<style>
    .aksi-mhs {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .aksi-mhs .btn-aksi-mhs {
        min-width: 82px;
        height: 32px;
        padding: 0 10px;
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

<script>
document.querySelectorAll('[data-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const el = document.getElementById(btn.dataset.toggle);
        if (!el) return;
        const isRow = el.tagName === 'TR';
        el.style.display = el.style.display === 'none' ? (isRow ? 'table-row' : 'block') : 'none';
    });
});
</script>
@endsection
