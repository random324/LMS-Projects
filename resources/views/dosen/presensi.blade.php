@extends('layouts.app')

@section('title', 'Presensi Perkuliahan')

@section('content')
<div style="margin-bottom:20px;">
    <h1 style="margin:0 0 4px;">Presensi Perkuliahan</h1>
    <p style="margin:0; opacity:0.7;">Catat kehadiran saat presensi terbuka, lalu kunci. Perubahan setelah dikunci diajukan ke Admin.</p>
</div>

@if (session('success'))
    <div class="card" style="margin-bottom:16px; border-left:4px solid #16a34a;">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="card" style="margin-bottom:16px; border-left:4px solid #dc2626;">{{ session('error') }}</div>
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

{{-- Filter Kelas & Pertemuan --}}
<div class="card" style="margin-bottom:20px;">
    <form method="GET" action="{{ route('dosen.presensi') }}" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
        <select name="kelas_id" onchange="this.form.submit()" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px;">
            <option value="">-- Semua Kelas --</option>
            @foreach ($kelasList as $k)
                @php $mk = $mataKuliahMap->get($k->mata_kuliah_id); @endphp
                <option value="{{ $k->id }}" @selected($selectedKelasId === $k->id)>
                    {{ $mk->nama_mk ?? 'Mata Kuliah' }} — {{ $k->nama_kelas }}
                </option>
            @endforeach
        </select>

        <select name="pertemuan_id" onchange="this.form.submit()" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px;">
            <option value="">-- Pilih Pertemuan --</option>
            @foreach ($pertemuanList as $p)
                @php
                    $k = $kelasMap->get($p->kelas_id);
                    $mk = $k ? $mataKuliahMap->get($k->mata_kuliah_id) : null;
                @endphp
                <option value="{{ $p->id }}" @selected(optional($selectedPertemuan)->id === $p->id)>
                    {{ $mk->nama_mk ?? '' }} ({{ $k->nama_kelas ?? '' }}) — P{{ $p->pertemuan_ke }}: {{ $p->judul_topik }} [{{ ucfirst($p->status_presensi) }}]
                </option>
            @endforeach
        </select>
    </form>
</div>

@if ($selectedPertemuan)
    @php
        $terbuka = $selectedPertemuan->status_presensi === 'terbuka';
        $kelasAktif = $kelasMap->get($selectedPertemuan->kelas_id);
        $mkAktif = $kelasAktif ? $mataKuliahMap->get($kelasAktif->mata_kuliah_id) : null;
    @endphp
    <div class="card" style="margin-bottom:20px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
            <div>
                <h2 style="margin:0 0 4px; font-size:18px;">
                    {{ $mkAktif->nama_mk ?? '' }} ({{ $kelasAktif->nama_kelas ?? '' }}) — Pertemuan {{ $selectedPertemuan->pertemuan_ke }}
                </h2>
                <div style="font-size:13px; opacity:0.75;">
                    {{ $selectedPertemuan->judul_topik }} &middot; {{ $selectedPertemuan->tanggal }} &middot;
                    <span class="badge {{ $terbuka ? 'badge-green' : 'badge-red' }}">
                        {{ ucfirst($selectedPertemuan->status_presensi) }}
                    </span>
                </div>
            </div>

            @if ($terbuka)
                <form method="POST" action="{{ route('dosen.presensi.kunci', $selectedPertemuan) }}" onsubmit="return confirm('Kunci presensi pertemuan ini? Setelah dikunci, perubahan memerlukan persetujuan Admin.')">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-danger">Kunci Presensi</button>
                </form>
            @elseif (!$adaRevisiPending)
                <button type="button" class="btn btn-primary" data-toggle="panel-revisi">Ajukan Revisi ke Admin</button>
            @else
                <span class="badge badge-yellow">Menunggu Validasi Admin</span>
            @endif
        </div>

        {{-- Form Ajukan Revisi --}}
        @if (!$terbuka && !$adaRevisiPending)
            <div id="panel-revisi" style="display:{{ $errors->has('alasan') ? 'block' : 'none' }}; margin-bottom:18px; padding:14px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px;">
                <form method="POST" action="{{ route('dosen.presensi.revisi', $selectedPertemuan) }}" style="display:grid; gap:10px;">
                    @csrf
                    <label style="font-size:13px; font-weight:600;">Alasan Pengajuan Revisi</label>
                    <textarea name="alasan" rows="2" required style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px;">{{ old('alasan') }}</textarea>
                    <div style="display:flex; gap:8px;">
                        <button type="submit" class="btn btn-primary" style="font-size:13px;">Kirim Pengajuan</button>
                        <button type="button" class="btn btn-outline" style="font-size:13px;" data-toggle="panel-revisi">Batal</button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Form / Tabel Presensi --}}
        @if ($mahasiswaList->isEmpty())
            <p style="margin:0; opacity:0.65;">Belum ada mahasiswa terdaftar di kelas ini.</p>
        @else
            <form method="POST" action="{{ route('dosen.presensi.simpan', $selectedPertemuan) }}">
                @csrf
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>NIM</th>
                                <th>Nama</th>
                                <th>Status Kehadiran</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($mahasiswaList as $i => $mhs)
                                @php
                                    $rec = $presensiMap->get($mhs->id);
                                    $cur = $rec->status ?? 'hadir';
                                    $badgeClass = match ($rec->status ?? '') {
                                        'hadir' => 'badge-green',
                                        'izin'  => 'badge-blue',
                                        'sakit' => 'badge-yellow',
                                        'alpha' => 'badge-red',
                                        default => 'badge-yellow',
                                    };
                                @endphp
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ $mhs->nomor_induk ?? '-' }}</td>
                                    <td>{{ $mhs->name }}</td>
                                    <td>
                                        @if ($terbuka)
                                            <select name="status[{{ $mhs->id }}]" style="padding:6px 10px; border:1px solid #cbd5e1; border-radius:6px;">
                                                <option value="hadir" @selected($cur === 'hadir')>Hadir</option>
                                                <option value="izin" @selected($cur === 'izin')>Izin</option>
                                                <option value="sakit" @selected($cur === 'sakit')>Sakit</option>
                                                <option value="alpha" @selected($cur === 'alpha')>Alpha</option>
                                            </select>
                                        @else
                                            <span class="badge {{ $badgeClass }}">
                                                {{ $rec ? ucfirst($rec->status) : 'Belum Dicatat' }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($terbuka)
                    <div style="margin-top:14px;">
                        <button type="submit" class="btn btn-primary">Simpan Presensi</button>
                    </div>
                @endif
            </form>
        @endif
    </div>

    {{-- Riwayat Pengajuan Revisi --}}
    @if ($revisiList->isNotEmpty())
        <div class="card">
            <h3 style="margin:0 0 10px; font-size:16px;">Riwayat Pengajuan Revisi</h3>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal Ajuan</th>
                            <th>Alasan</th>
                            <th>Status</th>
                            <th>Catatan Admin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($revisiList as $rev)
                            @php
                                $revBadge = match ($rev->status) {
                                    'disetujui' => 'badge-green',
                                    'ditolak'   => 'badge-red',
                                    default     => 'badge-yellow',
                                };
                            @endphp
                            <tr>
                                <td>{{ $rev->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                <td>{{ $rev->alasan }}</td>
                                <td><span class="badge {{ $revBadge }}">{{ ucfirst($rev->status) }}</span></td>
                                <td>{{ $rev->catatan_admin ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endif

<script>
document.querySelectorAll('[data-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const el = document.getElementById(btn.dataset.toggle);
        if (el) el.style.display = el.style.display === 'none' ? 'block' : 'none';
    });
});
</script>
@endsection
