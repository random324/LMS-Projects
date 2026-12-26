@extends('layouts.app')

@section('title', 'Presensi & Rekap Kehadiran')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Presensi &amp; Rekap Kehadiran</h1>
        <p class="page-subtitle">Cek persentase kehadiran per kelas dan lakukan presensi mandiri saat sesi masih terbuka.</p>
    </div>
</div>

{{-- Rekap Per Kelas --}}
<div class="card" style="margin-bottom: 20px;">
    <div class="card-header">
        <span>Rekap Kehadiran per Kelas</span>
    </div>

    @if($rekapPerKelas->isEmpty())
        <p style="margin: 0; color: var(--text-muted);">Anda belum terdaftar di kelas mana pun.</p>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mata Kuliah &amp; Kelas</th>
                        <th>Pertemuan</th>
                        <th>Hadir</th>
                        <th>Izin</th>
                        <th>Sakit</th>
                        <th>Alpha</th>
                        <th>Persentase</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rekapPerKelas as $r)
                        <tr>
                            <td>
                                <strong>{{ $r['mk']->nama_mk ?? 'Mata Kuliah' }}</strong>
                                <span class="badge badge-blue" style="margin-left: 4px;">{{ $r['kelas']->nama_kelas }}</span>
                            </td>
                            <td>{{ $r['jml_pertemuan'] }}</td>
                            <td><span class="badge badge-green">{{ $r['hadir'] }}</span></td>
                            <td><span class="badge badge-blue">{{ $r['izin'] }}</span></td>
                            <td><span class="badge badge-yellow">{{ $r['sakit'] }}</span></td>
                            <td><span class="badge badge-red">{{ $r['alpha'] }}</span></td>
                            <td>
                                <strong>{{ $r['persen'] !== null ? $r['persen'] . '%' : '-' }}</strong>
                                @if($r['total'] > 0)
                                    <span style="font-size: 12px; color: var(--text-muted);">({{ $r['hadir'] }}/{{ $r['total'] }})</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- Filter Riwayat --}}
<div class="card" style="margin-bottom: 16px;">
    <form method="GET" action="{{ route('mahasiswa.presensi') }}" style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;">
        <div class="form-group" style="margin-bottom: 0; min-width: 240px;">
            <label for="kelas_id" class="form-label">Filter Riwayat per Kelas</label>
            <select id="kelas_id" name="kelas_id" class="form-control" onchange="this.form.submit()">
                <option value="">Semua Kelas</option>
                @foreach($kelasList as $k)
                    @php $mk = $mataKuliahMap->get($k->mata_kuliah_id); @endphp
                    <option value="{{ $k->id }}" @selected($selectedKelasId === $k->id)>
                        {{ $mk->nama_mk ?? 'Mata Kuliah' }} — {{ $k->nama_kelas }}
                    </option>
                @endforeach
            </select>
        </div>
    </form>
</div>

{{-- Riwayat Presensi Pertemuan --}}
<div class="card">
    <div class="card-header">
        <span>Riwayat Pertemuan</span>
    </div>

    @if($riwayatPertemuan->isEmpty())
        <p style="margin: 0; color: var(--text-muted);">Belum ada pertemuan yang tercatat.</p>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kelas</th>
                        <th>Pertemuan</th>
                        <th>Tanggal</th>
                        <th>Sesi Presensi</th>
                        <th>Status Kehadiran</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($riwayatPertemuan as $p)
                        @php
                            $k = $kelasMap->get($p->kelas_id);
                            $mk = $k ? $mataKuliahMap->get($k->mata_kuliah_id) : null;
                            $rec = $semuaPresensi->get($p->id);
                            $terbuka = $p->status_presensi === 'terbuka';
                            $badgeClass = match ($rec->status ?? '') {
                                'hadir' => 'badge-green',
                                'izin'  => 'badge-blue',
                                'sakit' => 'badge-yellow',
                                'alpha' => 'badge-red',
                                default => 'badge-yellow',
                            };
                        @endphp
                        <tr>
                            <td>{{ $mk->nama_mk ?? '-' }} ({{ $k->nama_kelas ?? '-' }})</td>
                            <td>
                                <strong>P{{ $p->pertemuan_ke }}</strong> &middot; {{ $p->judul_topik }}
                            </td>
                            <td>{{ $p->tanggal }}</td>
                            <td>
                                <span class="badge {{ $terbuka ? 'badge-green' : 'badge-red' }}">
                                    {{ ucfirst($p->status_presensi) }}
                                </span>
                            </td>
                            <td>
                                @if($rec)
                                    <span class="badge {{ $badgeClass }}">{{ ucfirst($rec->status) }}</span>
                                @elseif($terbuka)
                                    <form method="POST" action="{{ route('mahasiswa.presensi.absen', $p) }}" style="margin: 0;">
                                        @csrf
                                        <button type="submit" class="btn btn-primary btn-sm">Absen Hadir</button>
                                    </form>
                                @else
                                    <span class="badge badge-yellow">Belum Dicatat</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
