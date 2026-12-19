@extends('layouts.app')

@section('title', 'Manajemen Kelas Perkuliahan')

@section('content')
@php
    $hariIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulanIndo = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $formatHariTanggal = function ($date) use ($hariIndo, $bulanIndo) {
        $dt = \Carbon\Carbon::parse($date);
        return $hariIndo[$dt->dayOfWeek] . ', ' . $dt->day . ' ' . $bulanIndo[$dt->month] . ' ' . $dt->year;
    };
    $pakaiKelasBaruOtomatis = $daftarNamaKelas->isEmpty() || old('nama_kelas_pilih') === '__baru__';
    $defaultTahunAjaran = $daftarTahunAjaran->first() ?? '2026/2027 Ganjil';
@endphp

<!-- KOP LAPORAN (MUNCUL SAAT DICETAK) -->
<div class="print-only" style="border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 14px;">
    <h2 style="font-size: 16px; margin-bottom: 3px;">LAPORAN DAFTAR KELAS PERKULIAHAN, JADWAL &amp; KUOTA MAHASISWA</h2>
    <div style="font-size: 11px; color: #333;">
        Portal Akademik Kampus &bull; Dicetak pada: {{ $formatHariTanggal(now()) }}
        &bull; Total Data: {{ $allKelasList->count() }} Kelas
        @if($filterKelas) &bull; Filter Kelas: {{ $filterKelas }} @endif
        @if($filterStatus) &bull; Status: {{ ucfirst($filterStatus) }} @endif
        @if($search) &bull; Kata Kunci: "{{ $search }}" @endif
    </div>
</div>

<div class="page-header no-print">
    <div>
        <h1 class="page-title">Manajemen Kelas Perkuliahan</h1>
        <p class="page-subtitle">Atur pembukaan kelas serentak per semester, sinkronisasi otomatis dosen sesuai bidang keahlian, serta jadwal bebas bentrok ({{ $menitPerSks }} menit/SKS).</p>
    </div>
    <div>
        <button type="button" onclick="window.print()" class="btn btn-outline">
            Cetak Laporan ({{ $allKelasList->count() }} Kelas)
        </button>
    </div>
</div>

<!-- KONTROL SERENTAK STATUS PEMILIHAN KELAS PER SEMESTER -->
<div class="card no-print" style="border-left: 5px solid var(--primary);">
    <div class="card-header">
        <span>Kontrol Serentak Status Pemilihan Kelas (Per Semester)</span>
        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
            <span class="badge badge-blue">Total: {{ $ringkasanStatus['total'] }}</span>
            <span class="badge badge-green">Dibuka: {{ $ringkasanStatus['dibuka'] }}</span>
            <span class="badge badge-red">Ditutup: {{ $ringkasanStatus['ditutup'] }}</span>
        </div>
    </div>

    <form action="{{ route('admin.akademik.kelas.toggle-semua') }}" method="POST" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: end; min-width: 0;">
        @csrf
        @method('PATCH')
        <div class="form-group" style="margin-bottom: 0; flex: 1; min-width: 0;">
            <label for="bulk_tahun_ajaran" class="form-label">Target Tahun Ajaran / Semester</label>
            <select id="bulk_tahun_ajaran" name="tahun_ajaran" class="form-control">
                <option value="">Semua Tahun Ajaran ({{ $ringkasanStatus['total'] }} Kelas)</option>
                @foreach($daftarTahunAjaran as $ta)
                    <option value="{{ $ta }}" {{ $ta === $defaultTahunAjaran ? 'selected' : '' }}>{{ $ta }}</option>
                @endforeach
            </select>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <button
                type="submit"
                name="status"
                value="1"
                class="btn btn-primary"
                style="padding: 10px 18px;"
                onclick="return confirm('Buka pemilihan mahasiswa untuk semua kelas sesuai target semester terpilih?')"
            >
                Buka Semua Kelas
            </button>
            <button
                type="submit"
                name="status"
                value="0"
                class="btn btn-danger"
                style="padding: 10px 18px;"
                onclick="return confirm('Tutup pemilihan mahasiswa untuk semua kelas sesuai target semester terpilih?')"
            >
                Tutup Semua Kelas
            </button>
        </div>
    </form>
</div>

<!-- FORM TAMBAH / BUKA KELAS BARU -->
<div class="card no-print">
    <div class="card-header">
        <span>Tambah Kelas dari Kelas yang Ada</span>
        <button type="button" class="btn btn-outline btn-sm" onclick="jalankanJadwalOtomatisCreate(true)">
            Cari Jadwal Bebas Bentrok
        </button>
    </div>

    <datalist id="tahun-ajaran-list">
        @foreach($daftarTahunAjaran as $ta)
            <option value="{{ $ta }}">
        @endforeach
        <option value="2026/2027 Ganjil">
        <option value="2026/2027 Genap">
    </datalist>

    <form id="form-create-kelas" action="{{ route('admin.akademik.kelas.store') }}" method="POST">
        @csrf
        <div class="form-grid-kelas">
            <div class="form-group" style="margin-bottom: 0;">
                <label for="mata_kuliah_id" class="form-label">Mata Kuliah</label>
                <select id="mata_kuliah_id" name="mata_kuliah_id" class="form-control" required>
                    <option value="">-- Pilih Mata Kuliah --</option>
                    @foreach($mataKuliahList as $mk)
                        <option
                            value="{{ $mk->id }}"
                            data-sks="{{ $mk->sks }}"
                            data-nama="{{ $mk->nama_mk }}"
                            data-bidang="{{ $mk->bidang_keahlian ?? '' }}"
                            {{ old('mata_kuliah_id') == $mk->id ? 'selected' : '' }}
                        >
                            {{ $mk->kode_mk }} &mdash; {{ $mk->nama_mk }} ({{ $mk->sks }} SKS)
                        </option>
                    @endforeach
                </select>
                <div id="info-mk-create" class="helper-status" style="color: var(--text-muted);">
                    Durasi otomatis: {{ $menitPerSks }} menit &times; SKS.
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="nama_kelas_pilih" class="form-label">Pilih Nama Kelas</label>
                <select id="nama_kelas_pilih" name="nama_kelas_pilih" class="form-control" required>
                    @if($daftarNamaKelas->isNotEmpty())
                        <option value="">-- Pilih dari Kelas yang Ada --</option>
                        @foreach($daftarNamaKelas as $namaKls)
                            <option value="{{ $namaKls }}" {{ old('nama_kelas_pilih') === $namaKls ? 'selected' : '' }}>
                                Kelas {{ $namaKls }}
                            </option>
                        @endforeach
                    @endif
                    <option value="__baru__" {{ $pakaiKelasBaruOtomatis ? 'selected' : '' }}>
                        + Ketik Nama Kelas Baru
                    </option>
                </select>

                <input
                    type="text"
                    id="nama_kelas_baru"
                    name="nama_kelas_baru"
                    class="form-control"
                    value="{{ old('nama_kelas_baru') }}"
                    placeholder="Contoh: IF-4B atau SI-3A"
                    style="margin-top: 8px;"
                    {{ $pakaiKelasBaruOtomatis ? 'required' : 'hidden' }}
                >
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="tahun_ajaran" class="form-label">Tahun Ajaran</label>
                <input
                    type="text"
                    id="tahun_ajaran"
                    name="tahun_ajaran"
                    list="tahun-ajaran-list"
                    class="form-control"
                    value="{{ old('tahun_ajaran', $defaultTahunAjaran) }}"
                    placeholder="Contoh: 2026/2027 Ganjil"
                    required
                >
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="dosen_id" class="form-label">Dosen Pengampu (Otomatis)</label>
                <select id="dosen_id" name="dosen_id" class="form-control" required>
                    <option value="">-- Pilih Mata Kuliah Terlebih Dahulu --</option>
                    @foreach($dosenList as $dsn)
                        <option value="{{ $dsn->id }}" {{ old('dosen_id') == $dsn->id ? 'selected' : '' }}>
                            {{ $dsn->name }} ({{ $dsn->bidang_keahlian ?: 'Umum' }} &bull; {{ $dsn->kelas_diampu_count }} kelas)
                        </option>
                    @endforeach
                </select>
                <div id="info-dosen-create" class="helper-status" style="color: var(--text-muted);">
                    Otomatis tersinkron dengan bidang keahlian mata kuliah.
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="hari" class="form-label">Hari Pelaksanaan</label>
                <select id="hari" name="hari" class="form-control" required>
                    <option value="">-- Pilih Hari --</option>
                    @foreach($hariKuliah as $h)
                        <option value="{{ $h }}" {{ old('hari') === $h ? 'selected' : '' }}>{{ $h }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="jam_mulai" class="form-label">Jam Mulai</label>
                <input type="time" id="jam_mulai" name="jam_mulai" class="form-control" value="{{ old('jam_mulai') }}" required>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="jam_berakhir" class="form-label">Jam Berakhir (Otomatis)</label>
                <input type="time" id="jam_berakhir" name="jam_berakhir" class="form-control" value="{{ old('jam_berakhir') }}" readonly style="background: var(--bg-subtle); cursor: not-allowed;">
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="maks_mahasiswa" class="form-label">Maksimum Mahasiswa (Kuota)</label>
                <input type="number" id="maks_mahasiswa" name="maks_mahasiswa" class="form-control" min="1" max="500" value="{{ old('maks_mahasiswa', 40) }}" required>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="dibuka_untuk_mahasiswa" class="form-label">Status Pemilihan Mahasiswa</label>
                <select id="dibuka_untuk_mahasiswa" name="dibuka_untuk_mahasiswa" class="form-control" required>
                    <option value="1" {{ old('dibuka_untuk_mahasiswa', '1') === '1' ? 'selected' : '' }}>Dibuka (Dapat Dipilih)</option>
                    <option value="0" {{ old('dibuka_untuk_mahasiswa') === '0' ? 'selected' : '' }}>Ditutup Sementara</option>
                </select>
            </div>
        </div>

        <div id="info-jadwal-create" class="helper-status" style="margin-top: 12px; color: var(--text-muted);"></div>

        <div style="margin-top: 18px; display: flex; justify-content: flex-end; gap: 10px; flex-wrap: wrap;">
            <button type="submit" class="btn btn-primary" style="padding: 10px 22px;">
                + Tambahkan Kelas
            </button>
        </div>
    </form>
</div>

<!-- DAFTAR KELAS (PAGINATION 10 DATA) -->
<div class="card">
    <div class="card-header no-print">
        <span>Daftar Kelas Perkuliahan ({{ $kelasList->total() }})</span>
        <form action="{{ route('admin.akademik.kelas') }}" method="GET" style="display: flex; gap: 8px; flex-wrap: wrap; max-width: 100%;">
            <select name="nama_kelas" class="form-control" style="padding: 6px 10px; width: 150px;">
                <option value="">Semua Kelas</option>
                @foreach($daftarNamaKelas as $namaKls)
                    <option value="{{ $namaKls }}" {{ $filterKelas === $namaKls ? 'selected' : '' }}>Kelas {{ $namaKls }}</option>
                @endforeach
            </select>
            <select name="status" class="form-control" style="padding: 6px 10px; width: 140px;">
                <option value="">Semua Status</option>
                <option value="dibuka" {{ $filterStatus === 'dibuka' ? 'selected' : '' }}>Dibuka</option>
                <option value="ditutup" {{ $filterStatus === 'ditutup' ? 'selected' : '' }}>Ditutup</option>
            </select>
            <input type="text" name="q" class="form-control" value="{{ $search }}" placeholder="Cari matkul, hari, dosen..." style="padding: 6px 12px; width: 210px;">
            <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            @if($search || $filterKelas || $filterStatus)
                <a href="{{ route('admin.akademik.kelas') }}" class="btn btn-outline btn-sm">Reset</a>
            @endif
        </form>
    </div>

    <datalist id="kelas-existing-list">
        @foreach($daftarNamaKelas as $namaKls)
            <option value="{{ $namaKls }}">
        @endforeach
    </datalist>

    <!-- TABEL TAMPILAN LAYAR -->
    <div class="table-wrap no-print">
        <table class="table-compact">
            <thead>
                <tr>
                    <th style="width: 55px;">No.</th>
                    <th>Mata Kuliah &amp; Kelas</th>
                    <th>Dosen Pengampu</th>
                    <th>Jadwal Pelaksanaan</th>
                    <th>Kuota</th>
                    <th>Status</th>
                    <th class="col-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($kelasList as $kls)
                    @php
                        $terisi = $kls->mahasiswa_count;
                        $maks = max(1, (int) $kls->maks_mahasiswa);
                        $sisa = max(0, $maks - $terisi);
                        $isPenuh = $terisi >= $maks;
                        $isHampirPenuh = !$isPenuh && ($terisi / $maks) >= 0.8;
                        $jamMulaiShort = $kls->jam_mulai ? substr($kls->jam_mulai, 0, 5) : '';
                        $jamBerakhirShort = $kls->jam_berakhir ? substr($kls->jam_berakhir, 0, 5) : '';
                    @endphp
                    <tr>
                        <td style="color: var(--text-muted); font-weight: 600;">
                            {{ $kelasList->firstItem() + $loop->index }}
                        </td>
                        <td>
                            <div style="font-weight: 700; margin-bottom: 5px;">
                                {{ $kls->mataKuliah->nama_mk }}
                            </div>
                            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                <span class="badge badge-blue" style="margin: 0;">Kelas {{ $kls->nama_kelas }}</span>
                                <span style="font-size: 12px; color: var(--text-muted);">{{ $kls->mataKuliah->kode_mk }} &bull; {{ $kls->mataKuliah->sks }} SKS</span>
                                @if(!empty($kls->tahun_ajaran))
                                    <span style="font-size: 12px; color: var(--text-muted);">&bull; {{ $kls->tahun_ajaran }}</span>
                                @endif
                                @if(!empty($kls->kode_gabung))
                                    <span style="font-size: 12px; color: var(--text-muted);">&bull; Kode: <code>{{ $kls->kode_gabung }}</code></span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <strong>{{ $kls->dosen->name }}</strong><br>
                            <span style="font-size: 12px; color: var(--text-muted);">
                                {{ $kls->dosen->bidang_keahlian ?: 'Bidang belum diisi' }}
                            </span>
                        </td>
                        <td style="white-space: nowrap;">
                            @if($kls->hari && $jamMulaiShort && $jamBerakhirShort)
                                <strong>{{ $kls->hari }}</strong><br>
                                <span style="font-size: 12px; color: var(--text-muted);">{{ $jamMulaiShort }} &ndash; {{ $jamBerakhirShort }}</span>
                            @else
                                <span style="font-size: 12px; color: var(--text-muted);">Belum dijadwalkan</span>
                            @endif
                        </td>
                        <td style="white-space: nowrap;">
                            <strong>{{ $terisi }} / {{ $kls->maks_mahasiswa }}</strong><br>
                            <span style="font-size: 12px; color: var(--text-muted);">Sisa: {{ $sisa }}</span>
                        </td>
                        <td style="white-space: nowrap;">
                            @if(!$kls->dibuka_untuk_mahasiswa)
                                <span class="badge badge-red">Ditutup</span>
                            @elseif($isPenuh)
                                <span class="badge badge-red">Penuh</span>
                            @elseif($isHampirPenuh)
                                <span class="badge badge-yellow">Hampir Penuh</span>
                            @else
                                <span class="badge badge-green">Dibuka</span>
                            @endif
                        </td>
                                                <td class="col-aksi">
                            <div class="action-buttons-row">
                                <button
                                    type="button"
                                    class="btn btn-outline btn-action"
                                    data-id="{{ $kls->id }}"
                                    data-mk-id="{{ $kls->mata_kuliah_id }}"
                                    data-nama-kelas="{{ $kls->nama_kelas }}"
                                    data-tahun-ajaran="{{ $kls->tahun_ajaran }}"
                                    data-dosen-id="{{ $kls->dosen_id }}"
                                    data-hari="{{ $kls->hari ?? '' }}"
                                    data-jam-mulai="{{ $jamMulaiShort }}"
                                    data-maks="{{ $kls->maks_mahasiswa }}"
                                    data-terisi="{{ max(1, $terisi) }}"
                                    data-dibuka="{{ $kls->dibuka_untuk_mahasiswa ? '1' : '0' }}"
                                    onclick="bukaModalEditKelas(this)"
                                >Edit</button>

                                <form action="{{ route('admin.akademik.kelas.destroy', $kls->id) }}" method="POST" onsubmit="return confirm('Hapus Kelas {{ $kls->nama_kelas }} ({{ $kls->mataKuliah->nama_mk }})?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-action">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; color: var(--text-muted);">Belum ada kelas perkuliahan yang terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- TABEL KHUSUS CETAK LAPORAN -->
    <div class="print-only">
        <table>
            <thead>
                <tr>
                    <th style="width: 5%; text-align: center;">No.</th>
                    <th style="width: 28%;">Mata Kuliah, Kelas &amp; Kode</th>
                    <th style="width: 23%;">Dosen Pengampu</th>
                    <th style="width: 18%;">Jadwal</th>
                    <th style="width: 16%;">Kuota</th>
                    <th style="width: 10%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($allKelasList as $kls)
                    @php
                        $terisi = $kls->mahasiswa_count;
                        $maks = max(1, (int) $kls->maks_mahasiswa);
                    @endphp
                    <tr>
                        <td style="text-align: center; font-weight: 600;">{{ $loop->iteration }}</td>
                        <td>
                            <strong>{{ $kls->mataKuliah->nama_mk }}</strong> (Kelas {{ $kls->nama_kelas }})<br>
                            <span style="font-size: 9.5px; color: #333;">
                                {{ $kls->mataKuliah->kode_mk }} &bull; {{ $kls->mataKuliah->sks }} SKS &bull; {{ $kls->tahun_ajaran }} &bull; Kode: {{ $kls->kode_gabung }}
                            </span>
                        </td>
                        <td>
                            {{ $kls->dosen->name }}<br>
                            <span style="font-size: 9.5px; color: #333;">NIDN: {{ $kls->dosen->nomor_induk }}</span>
                        </td>
                        <td>
                            @if($kls->hari && $kls->jam_mulai && $kls->jam_berakhir)
                                {{ $kls->hari }}<br>{{ substr($kls->jam_mulai, 0, 5) }} &ndash; {{ substr($kls->jam_berakhir, 0, 5) }}
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $terisi }} / {{ $kls->maks_mahasiswa }} (Sisa: {{ max(0, $maks - $terisi) }})</td>
                        <td>
                            @if(!$kls->dibuka_untuk_mahasiswa)
                                Ditutup
                            @elseif($terisi >= $maks)
                                Penuh
                            @else
                                Dibuka
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center;">Belum ada data kelas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- INFORMASI URUTAN DATA & NAVIGASI ANGKA HALAMAN -->
    @if($kelasList->total() > 0)
        @php
            $currentPage = $kelasList->currentPage();
            $lastPage = $kelasList->lastPage();
            $startPage = max(1, $currentPage - 2);
            $endPage = min($lastPage, $currentPage + 2);
        @endphp
        <div class="no-print" style="margin-top: 22px; padding-top: 18px; border-top: 1.5px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
            <div style="font-size: 13px; color: var(--text-muted);">
                Menampilkan urutan data ke-<strong>{{ $kelasList->firstItem() }}</strong> sampai <strong>{{ $kelasList->lastItem() }}</strong>
                dari total <strong>{{ $kelasList->total() }}</strong> kelas
                <span style="margin-left: 6px;">(Halaman <strong>{{ $currentPage }}</strong> dari <strong>{{ $lastPage }}</strong>)</span>
            </div>

            @if($kelasList->hasPages())
                <nav aria-label="Navigasi Halaman Kelas" style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                    @if($kelasList->onFirstPage())
                        <span class="btn btn-outline btn-sm" style="opacity: 0.45; cursor: not-allowed;">&laquo; Sebelumnya</span>
                    @else
                        <a href="{{ $kelasList->previousPageUrl() }}" class="btn btn-outline btn-sm">&laquo; Sebelumnya</a>
                    @endif

                    @if($startPage > 1)
                        <a href="{{ $kelasList->url(1) }}" class="btn btn-outline btn-sm">1</a>
                        @if($startPage > 2)
                            <span style="padding: 0 4px; color: var(--text-muted);">...</span>
                        @endif
                    @endif

                    @for($page = $startPage; $page <= $endPage; $page++)
                        @if($page === $currentPage)
                            <span class="btn btn-primary btn-sm" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $kelasList->url($page) }}" class="btn btn-outline btn-sm">{{ $page }}</a>
                        @endif
                    @endfor

                    @if($endPage < $lastPage)
                        @if($endPage < $lastPage - 1)
                            <span style="padding: 0 4px; color: var(--text-muted);">...</span>
                        @endif
                        <a href="{{ $kelasList->url($lastPage) }}" class="btn btn-outline btn-sm">{{ $lastPage }}</a>
                    @endif

                    @if($kelasList->hasMorePages())
                        <a href="{{ $kelasList->nextPageUrl() }}" class="btn btn-outline btn-sm">Berikutnya &raquo;</a>
                    @else
                        <span class="btn btn-outline btn-sm" style="opacity: 0.45; cursor: not-allowed;">Berikutnya &raquo;</span>
                    @endif
                </nav>
            @endif
        </div>
    @endif

    <div class="print-only" style="margin-top: 28px; text-align: right; font-size: 11px;">
        <div>Mengetahui, Administrator Akademik</div>
        <div style="margin-top: 46px; font-weight: 700;">{{ Auth::user()->name }}</div>
    </div>
</div>

<!-- MODAL EDIT KELAS (TENGAH LAYAR, BERJARAK LEGA DI KIRI & KANAN) -->
<div id="modal-edit-kelas" class="modal-overlay no-print" hidden onclick="if(event.target === this) tutupModalEditKelas()">
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="modal-edit-kelas-title">
        <div class="modal-header">
            <h3 id="modal-edit-kelas-title" class="modal-title">Edit Kelas Perkuliahan</h3>
            <button type="button" class="modal-close" onclick="tutupModalEditKelas()" aria-label="Tutup">&times;</button>
        </div>

        <form id="form-edit-kelas" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-body">
                <div class="modal-form-grid">
                    <div class="form-group" style="margin-bottom: 0; grid-column: 1 / -1;">
                        <label for="edit_mata_kuliah_id" class="form-label">Mata Kuliah</label>
                        <select id="edit_mata_kuliah_id" name="mata_kuliah_id" class="form-control" required>
                            @foreach($mataKuliahList as $mk)
                                <option
                                    value="{{ $mk->id }}"
                                    data-sks="{{ $mk->sks }}"
                                    data-nama="{{ $mk->nama_mk }}"
                                    data-bidang="{{ $mk->bidang_keahlian ?? '' }}"
                                >
                                    {{ $mk->kode_mk }} &mdash; {{ $mk->nama_mk }} ({{ $mk->sks }} SKS)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="edit_nama_kelas" class="form-label">Nama Kelas</label>
                        <input type="text" id="edit_nama_kelas" name="nama_kelas" list="kelas-existing-list" class="form-control" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="edit_tahun_ajaran" class="form-label">Tahun Ajaran</label>
                        <input type="text" id="edit_tahun_ajaran" name="tahun_ajaran" list="tahun-ajaran-list" class="form-control" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 0; grid-column: 1 / -1;">
                        <label for="edit_dosen_id" class="form-label">Dosen Pengampu</label>
                        <select id="edit_dosen_id" name="dosen_id" class="form-control" required>
                            <div id="info-dosen-edit" class="helper-status" style="color: var(--text-muted);"></div>
                            @foreach($dosenList as $dsn)
                                <option value="{{ $dsn->id }}">
                                    {{ $dsn->name }} ({{ $dsn->bidang_keahlian ?: 'Umum' }} &bull; {{ $dsn->kelas_diampu_count }} kelas)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="edit_hari" class="form-label">Hari Pelaksanaan</label>
                        <select id="edit_hari" name="hari" class="form-control" required>
                            <option value="">-- Pilih Hari --</option>
                            @foreach($hariKuliah as $h)
                                <option value="{{ $h }}">{{ $h }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="edit_jam_mulai" class="form-label">Jam Mulai</label>
                        <input type="time" id="edit_jam_mulai" name="jam_mulai" class="form-control" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="edit_jam_berakhir" class="form-label">Jam Berakhir (Otomatis)</label>
                        <input type="time" id="edit_jam_berakhir" class="form-control" readonly style="background: var(--bg-subtle); cursor: not-allowed;">
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="edit_maks_mahasiswa" class="form-label">Maksimum Mahasiswa</label>
                        <input type="number" id="edit_maks_mahasiswa" name="maks_mahasiswa" class="form-control" min="1" max="500" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 0; grid-column: 1 / -1;">
                        <label for="edit_dibuka_untuk_mahasiswa" class="form-label">Status Pemilihan</label>
                        <select id="edit_dibuka_untuk_mahasiswa" name="dibuka_untuk_mahasiswa" class="form-control" required>
                            <option value="1">Dibuka (Dapat Dipilih Mahasiswa)</option>
                            <option value="0">Ditutup Sementara</option>
                        </select>
                    </div>
                </div>

                <div style="margin-top: 12px; display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <div id="info-jadwal-edit" class="helper-status" style="margin-top: 0;"></div>
                    <button type="button" class="btn btn-outline btn-sm" onclick="jalankanJadwalOtomatisEdit()">
                        Cari Slot Bebas Bentrok
                    </button>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="tutupModalEditKelas()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<div
    id="kelas-config"
    hidden
    data-menit-per-sks="{{ $menitPerSks }}"
    data-hari-kuliah="{{ json_encode($hariKuliah, JSON_UNESCAPED_UNICODE) }}"
    data-slot-jam-mulai="{{ json_encode($slotJamMulai, JSON_UNESCAPED_UNICODE) }}"
    data-daftar-dosen="{{ json_encode($dosenJson, JSON_UNESCAPED_UNICODE) }}"
    data-jadwal-terpakai="{{ json_encode($jadwalTerpakaiJson, JSON_UNESCAPED_UNICODE) }}"
    data-url-update-base="{{ url('admin/akademik/kelas') }}"
></div>

<script>
    const kelasConfig = document.getElementById('kelas-config').dataset;
    const MENIT_PER_SKS = Number(kelasConfig.menitPerSks);
    const HARI_KULIAH = JSON.parse(kelasConfig.hariKuliah);
    const SLOT_JAM_MULAI = JSON.parse(kelasConfig.slotJamMulai);
    const DAFTAR_DOSEN = JSON.parse(kelasConfig.daftarDosen);
    const JADWAL_TERPAKAI = JSON.parse(kelasConfig.jadwalTerpakai);
    const URL_UPDATE_KELAS_BASE = kelasConfig.urlUpdateBase;

    const STOP_WORDS = ['dasar', 'lanjut', 'lanjutan', 'pengantar', 'praktikum', 'teori', 'ilmu', 'sistem', 'mata', 'kuliah', 'aplikasi', 'dan'];

    function pecahBidang(teks) {
        return (teks || '')
            .split(/[,;]+/)
            .map(s => s.trim().toLowerCase())
            .filter(Boolean);
    }

    function toMenit(jam) {
        if (!jam || !jam.includes(':')) return null;
        const [h, m] = jam.split(':').map(Number);
        if (Number.isNaN(h) || Number.isNaN(m)) return null;
        return (h * 60) + m;
    }

    function formatMenit(total) {
        const h = Math.floor(total / 60);
        const m = total % 60;
        return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
    }

    function hitungJamAkhir(jamMulai, sks) {
        const start = toMenit(jamMulai);
        if (start === null || !sks) return '';
        const end = start + (Number(sks) * MENIT_PER_SKS);
        if (end >= 24 * 60) return '';
        return formatMenit(end);
    }

    function getJadwalDosenSemester(tahunAjaran, dosenId, ignoreId = null) {
        const taNorm = (tahunAjaran || '').trim().toLowerCase();
        if (!taNorm || !dosenId) return [];
        return JADWAL_TERPAKAI.filter(item => {
            if (ignoreId !== null && Number(item.id) === Number(ignoreId)) return false;
            return Number(item.dosen_id) === Number(dosenId) && (item.tahun_ajaran || '').trim().toLowerCase() === taNorm;
        });
    }

    function cekKesesuaianDosen(dosenId, bidangMk, namaMk) {
        const dosen = DAFTAR_DOSEN.find(d => Number(d.id) === Number(dosenId));
        if (!dosen) return { cocok: true, dosen: null };
        const hasil = cariDosenCocok(bidangMk, namaMk);
        if (hasil.list.length === 0) return { cocok: true, dosen, catatan: 'belum_ada_pemetaan' };
        const masuk = hasil.list.some(d => Number(d.id) === Number(dosenId));
        return { cocok: masuk, dosen };
    }

    function cekBentrok(tahunAjaran, hari, jamMulai, jamBerakhir, namaKelas, dosenId, ignoreId = null, namaMkBaru = '') {
        const taNorm = (tahunAjaran || '').trim().toLowerCase();
        const kelasNorm = (namaKelas || '').trim().toLowerCase();
        const mkNorm = (namaMkBaru || '').trim().toLowerCase();
        if (!taNorm || !hari || !jamMulai || !jamBerakhir || !kelasNorm) return null;

        const startBaru = toMenit(jamMulai);
        const endBaru = toMenit(jamBerakhir);
        if (startBaru === null || endBaru === null) return null;

        for (const item of JADWAL_TERPAKAI) {
            if (ignoreId !== null && Number(item.id) === Number(ignoreId)) continue;
            if ((item.tahun_ajaran || '').trim().toLowerCase() !== taNorm || item.hari !== hari) continue;

            const startAda = toMenit(item.jam_mulai);
            const endAda = toMenit(item.jam_berakhir);
            const overlap = startBaru < endAda && endBaru > startAda;
            if (!overlap) continue;

            if ((item.nama_kelas || '').trim().toLowerCase() === kelasNorm) {
                return `Bentrok Kelas ${namaKelas}: sudah ada ${item.nama_mk} (${item.jam_mulai}–${item.jam_berakhir}).`;
            }

            if (dosenId && Number(item.dosen_id) === Number(dosenId)) {
                const bedaMk = mkNorm && (item.nama_mk || '').trim().toLowerCase() !== mkNorm;
                const label = bedaMk ? 'Bentrok Dosen (Mata Kuliah Berbeda)' : 'Bentrok Dosen';
                return `${label}: ${item.dosen_nama} sudah mengajar ${item.nama_mk} di Kelas ${item.nama_kelas} pada ${item.hari} (${item.jam_mulai}–${item.jam_berakhir}).`;
            }
        }
        return null;
    }

    function cariSlotKosong(tahunAjaran, namaKelas, dosenId, sks, ignoreId = null, namaMkBaru = '') {
        const durasi = Number(sks) * MENIT_PER_SKS;
        const batasKampus = toMenit('18:00');

        for (const hari of HARI_KULIAH) {
            for (const jamMulai of SLOT_JAM_MULAI) {
                const startM = toMenit(jamMulai);
                const endM = startM + durasi;
                if (endM > batasKampus) continue;

                // Hindari istirahat siang (Jumat 11:30-13:30, selain Jumat 12:00-13:00)
                if (hari === 'Jumat') {
                    if (startM < toMenit('13:30') && endM > toMenit('11:30')) continue;
                } else {
                    if (startM < toMenit('13:00') && endM > toMenit('12:00')) continue;
                }

                const jamBerakhir = formatMenit(endM);
                if (!cekBentrok(tahunAjaran, hari, jamMulai, jamBerakhir, namaKelas, dosenId, ignoreId, namaMkBaru)) {
                    return { hari, jamMulai, jamBerakhir };
                }
            }
        }
        return null;
    }

    function cariDosenCocok(bidangMk, namaMk) {
        const target = (bidangMk || '').trim().toLowerCase();
        const urutBeban = (a, b) => Number(a.beban_kelas || 0) - Number(b.beban_kelas || 0);

        if (target) {
            const targetList = pecahBidang(target);
            const cocokPersis = DAFTAR_DOSEN.filter(d => {
                const daftarBd = pecahBidang(d.bidang_keahlian);
                return daftarBd.some(bd => targetList.some(t => bd === t || bd.includes(t) || t.includes(bd)));
            }).sort(urutBeban);

            if (cocokPersis.length > 0) {
                return { list: cocokPersis, metode: 'bidang' };
            }
        }

        const kata = ((namaMk || '') + ' ' + (bidangMk || ''))
            .toLowerCase()
            .split(/[\s,&\-\/]+/)
            .filter(w => w.length >= 4 && !STOP_WORDS.includes(w));

        if (kata.length > 0) {
            const cocokKata = DAFTAR_DOSEN.filter(d => {
                const daftarBd = pecahBidang(d.bidang_keahlian);
                return daftarBd.some(bd => kata.some(k => bd.includes(k)));
            }).sort(urutBeban);

            if (cocokKata.length > 0) {
                return { list: cocokKata, metode: 'kata_kunci' };
            }
        }

        return { list: [], metode: 'tidak_ada' };
    }

    function renderDropdownDosen(selectEl, cocokList, selectedId = null) {
        const cocokIds = new Set(cocokList.map(d => Number(d.id)));
        const lainList = DAFTAR_DOSEN.filter(d => !cocokIds.has(Number(d.id)));

        selectEl.innerHTML = '';
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = '-- Pilih Dosen Pengampu --';
        selectEl.appendChild(placeholder);

        if (cocokList.length > 0) {
            const groupCocok = document.createElement('optgroup');
            groupCocok.label = 'Dosen Sesuai Bidang Keahlian (diurutkan beban teringan)';
            cocokList.forEach(d => {
                const opt = document.createElement('option');
                opt.value = d.id;
                opt.textContent = `${d.name} (${d.bidang_keahlian || 'Umum'} • ${d.beban_kelas} kelas)`;
                if (selectedId && Number(selectedId) === Number(d.id)) opt.selected = true;
                groupCocok.appendChild(opt);
            });
            selectEl.appendChild(groupCocok);
        }

        const groupLain = document.createElement('optgroup');
        groupLain.label = cocokList.length > 0 ? 'Dosen Lainnya (beda bidang)' : 'Semua Dosen';
        lainList.forEach(d => {
            const opt = document.createElement('option');
            opt.value = d.id;
            opt.textContent = `${d.name} (${d.bidang_keahlian || 'Bidang belum diisi'} • ${d.beban_kelas} kelas)`;
            if (selectedId && Number(selectedId) === Number(d.id)) opt.selected = true;
            groupLain.appendChild(opt);
        });
        selectEl.appendChild(groupLain);
    }

    function renderInfoDosen(targetEl, selectMkEl, selectDosenEl, tahunAjaran, ignoreId = null) {
        if (!targetEl) return;
        const dosenId = selectDosenEl.value;
        if (!dosenId) {
            targetEl.textContent = 'Otomatis tersinkron dengan bidang keahlian mata kuliah.';
            targetEl.className = 'helper-status';
            return;
        }

        const mkOpt = selectMkEl.options[selectMkEl.selectedIndex];
        const bidangMk = mkOpt?.dataset.bidang || '';
        const namaMk = mkOpt?.dataset.nama || '';
        const cek = cekKesesuaianDosen(dosenId, bidangMk, namaMk);
        const jadwal = getJadwalDosenSemester(tahunAjaran, dosenId, ignoreId);

        let teks = '';
        if (cek.cocok) {
            teks = cek.catatan === 'belum_ada_pemetaan'
                ? 'Belum ada dosen berbidang persis sama; pilihan manual diizinkan.'
                : `Bidang sesuai (${cek.dosen?.bidang_keahlian || 'Umum'}).`;
            targetEl.className = cek.catatan === 'belum_ada_pemetaan' ? 'helper-status helper-warn' : 'helper-status helper-ok';
        } else {
            teks = `Perhatian: keahlian dosen (${cek.dosen?.bidang_keahlian || 'kosong'}) tidak mencakup "${bidangMk || namaMk}".`;
            targetEl.className = 'helper-status helper-warn';
        }

        if (jadwal.length > 0) {
            const ringkas = jadwal
                .map(j => `${j.nama_mk} [${j.nama_kelas}: ${j.hari} ${j.jam_mulai}–${j.jam_berakhir}]`)
                .join('; ');
            teks += ` Kelas aktif di ${tahunAjaran} (${jadwal.length}): ${ringkas}.`;
        } else if (tahunAjaran) {
            teks += ` Belum ada jadwal lain di ${tahunAjaran}.`;
        }

        targetEl.textContent = teks;
    }

    // === FORM TAMBAH KELAS ===
    const formCreate = document.getElementById('form-create-kelas');
    const selectMk = document.getElementById('mata_kuliah_id');
    const selectKelas = document.getElementById('nama_kelas_pilih');
    const inputKelasBaru = document.getElementById('nama_kelas_baru');
    const inputTahun = document.getElementById('tahun_ajaran');
    const selectDosen = document.getElementById('dosen_id');
    const selectHari = document.getElementById('hari');
    const inputJamMulai = document.getElementById('jam_mulai');
    const inputJamBerakhir = document.getElementById('jam_berakhir');
    const infoMkCreate = document.getElementById('info-mk-create');
    const infoDosenCreate = document.getElementById('info-dosen-create');
    const infoJadwalCreate = document.getElementById('info-jadwal-create');

    function getNamaKelasCreate() {
        return selectKelas.value === '__baru__' ? inputKelasBaru.value.trim() : selectKelas.value.trim();
    }

    function updateJamAkhirCreate() {
        const opt = selectMk.options[selectMk.selectedIndex];
        const sks = opt ? Number(opt.dataset.sks || 0) : 0;
        inputJamBerakhir.value = (sks && inputJamMulai.value) ? hitungJamAkhir(inputJamMulai.value, sks) : '';
        validasiJadwalCreate();
    }

    function validasiJadwalCreate() {
        const opt = selectMk.options[selectMk.selectedIndex];
        const bentrok = cekBentrok(
            inputTahun.value.trim(),
            selectHari.value,
            inputJamMulai.value,
            inputJamBerakhir.value,
            getNamaKelasCreate(),
            selectDosen.value,
            null,
            opt?.dataset.nama || ''
        );

        if (!selectHari.value || !inputJamMulai.value || !inputJamBerakhir.value) {
            infoJadwalCreate.textContent = '';
            infoJadwalCreate.className = 'helper-status';
            return null;
        }

        if (bentrok) {
            infoJadwalCreate.textContent = 'Tidak dapat disimpan — ' + bentrok;
            infoJadwalCreate.className = 'helper-status helper-err';
            return bentrok;
        }

        infoJadwalCreate.textContent = `Jadwal aman (tidak bentrok): ${selectHari.value}, ${inputJamMulai.value}–${inputJamBerakhir.value}.`;
        infoJadwalCreate.className = 'helper-status helper-ok';
        return null;
    }

    function jalankanJadwalOtomatisCreate(paksa = false) {
        const opt = selectMk.options[selectMk.selectedIndex];
        const sks = opt ? Number(opt.dataset.sks || 0) : 0;
        const namaMk = opt?.dataset.nama || '';
        const namaKelas = getNamaKelasCreate();
        const tahun = inputTahun.value.trim();

        if (!sks || !namaKelas || !tahun) {
            if (paksa) {
                infoJadwalCreate.textContent = 'Pilih Mata Kuliah, Nama Kelas, dan Tahun Ajaran terlebih dahulu untuk mencari jadwal otomatis.';
                infoJadwalCreate.className = 'helper-status helper-warn';
            }
            return;
        }

        if (!paksa && selectHari.value && inputJamMulai.value && !cekBentrok(tahun, selectHari.value, inputJamMulai.value, inputJamBerakhir.value, namaKelas, selectDosen.value, null, namaMk)) {
            return;
        }

        const slot = cariSlotKosong(tahun, namaKelas, selectDosen.value, sks, null, namaMk);
        if (slot) {
            selectHari.value = slot.hari;
            inputJamMulai.value = slot.jamMulai;
            inputJamBerakhir.value = slot.jamBerakhir;
            validasiJadwalCreate();
        } else {
            infoJadwalCreate.textContent = 'Tidak ditemukan slot jam kuliah normal yang kosong bebas bentrok. Silakan pilih manual atau ganti dosen.';
            infoJadwalCreate.className = 'helper-status helper-warn';
        }
    }

    function sinkronDosenDanJadwalCreate() {
        const opt = selectMk.options[selectMk.selectedIndex];
        if (!opt || !opt.value) {
            infoMkCreate.textContent = `Durasi otomatis: ${MENIT_PER_SKS} menit × SKS.`;
            renderInfoDosen(infoDosenCreate, selectMk, selectDosen, inputTahun.value.trim());
            inputJamBerakhir.value = '';
            return;
        }

        const sks = Number(opt.dataset.sks || 0);
        const bidang = opt.dataset.bidang || '';
        const namaMk = opt.dataset.nama || '';
        infoMkCreate.textContent = `${sks} SKS = ${sks * MENIT_PER_SKS} menit${bidang ? ' • Bidang: ' + bidang : ''}.`;

        const hasil = cariDosenCocok(bidang, namaMk);
        const chosenId = hasil.list.length > 0 ? hasil.list[0].id : null;
        renderDropdownDosen(selectDosen, hasil.list, chosenId);
        renderInfoDosen(infoDosenCreate, selectMk, selectDosen, inputTahun.value.trim());

        updateJamAkhirCreate();
        jalankanJadwalOtomatisCreate(true);
    }

    selectMk.addEventListener('change', sinkronDosenDanJadwalCreate);
    selectKelas.addEventListener('change', function () {
        const isBaru = this.value === '__baru__';
        inputKelasBaru.hidden = !isBaru;
        if (isBaru) {
            inputKelasBaru.setAttribute('required', 'required');
            inputKelasBaru.focus();
        } else {
            inputKelasBaru.removeAttribute('required');
            inputKelasBaru.value = '';
        }
        jalankanJadwalOtomatisCreate(false);
        validasiJadwalCreate();
    });
    inputKelasBaru.addEventListener('change', () => jalankanJadwalOtomatisCreate(false));
    inputTahun.addEventListener('change', () => {
        renderInfoDosen(infoDosenCreate, selectMk, selectDosen, inputTahun.value.trim());
        jalankanJadwalOtomatisCreate(false);
    });
    selectDosen.addEventListener('change', () => {
        renderInfoDosen(infoDosenCreate, selectMk, selectDosen, inputTahun.value.trim());
        validasiJadwalCreate();
    });
    selectHari.addEventListener('change', validasiJadwalCreate);
    inputJamMulai.addEventListener('input', updateJamAkhirCreate);

    formCreate.addEventListener('submit', function (e) {
        updateJamAkhirCreate();
        const bentrok = validasiJadwalCreate();
        if (bentrok) {
            e.preventDefault();
            infoJadwalCreate.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    if (selectMk.value) {
        const opt = selectMk.options[selectMk.selectedIndex];
        const sks = Number(opt?.dataset.sks || 0);
        if (sks) infoMkCreate.textContent = `${sks} SKS = ${sks * MENIT_PER_SKS} menit${opt.dataset.bidang ? ' • Bidang: ' + opt.dataset.bidang : ''}.`;
        renderInfoDosen(infoDosenCreate, selectMk, selectDosen, inputTahun.value.trim());
        updateJamAkhirCreate();
    }

    // === MODAL EDIT KELAS ===
    const modalEdit = document.getElementById('modal-edit-kelas');
    const formEdit = document.getElementById('form-edit-kelas');
    const editMk = document.getElementById('edit_mata_kuliah_id');
    const editNamaKelas = document.getElementById('edit_nama_kelas');
    const editTahun = document.getElementById('edit_tahun_ajaran');
    const editDosen = document.getElementById('edit_dosen_id');
    const editHari = document.getElementById('edit_hari');
    const editJamMulai = document.getElementById('edit_jam_mulai');
    const editJamBerakhir = document.getElementById('edit_jam_berakhir');
    const editMaks = document.getElementById('edit_maks_mahasiswa');
    const editDibuka = document.getElementById('edit_dibuka_untuk_mahasiswa');
    const infoDosenEdit = document.getElementById('info-dosen-edit');
    const infoJadwalEdit = document.getElementById('info-jadwal-edit');
    let activeEditId = null;

    function updateJamAkhirEdit() {
        const opt = editMk.options[editMk.selectedIndex];
        const sks = opt ? Number(opt.dataset.sks || 0) : 0;
        editJamBerakhir.value = (sks && editJamMulai.value) ? hitungJamAkhir(editJamMulai.value, sks) : '';
        validasiJadwalEdit();
    }

    function validasiJadwalEdit() {
        const opt = editMk.options[editMk.selectedIndex];
        const bentrok = cekBentrok(
            editTahun.value.trim(),
            editHari.value,
            editJamMulai.value,
            editJamBerakhir.value,
            editNamaKelas.value.trim(),
            editDosen.value,
            activeEditId,
            opt?.dataset.nama || ''
        );

        if (!editHari.value || !editJamMulai.value || !editJamBerakhir.value) {
            infoJadwalEdit.textContent = 'Pilih hari dan jam mulai untuk mengisi jam berakhir otomatis.';
            infoJadwalEdit.className = 'helper-status';
            return null;
        }

        if (bentrok) {
            infoJadwalEdit.textContent = 'Tidak dapat disimpan — ' + bentrok;
            infoJadwalEdit.className = 'helper-status helper-err';
            return bentrok;
        }

        infoJadwalEdit.textContent = `Jadwal aman: ${editHari.value}, ${editJamMulai.value}–${editJamBerakhir.value}.`;
        infoJadwalEdit.className = 'helper-status helper-ok';
        return null;
    }

    function jalankanJadwalOtomatisEdit() {
        const opt = editMk.options[editMk.selectedIndex];
        const sks = opt ? Number(opt.dataset.sks || 0) : 0;
        const slot = cariSlotKosong(editTahun.value.trim(), editNamaKelas.value.trim(), editDosen.value, sks, activeEditId, opt?.dataset.nama || '');
        if (slot) {
            editHari.value = slot.hari;
            editJamMulai.value = slot.jamMulai;
            editJamBerakhir.value = slot.jamBerakhir;
            validasiJadwalEdit();
        } else {
            infoJadwalEdit.textContent = 'Tidak ditemukan slot kosong bebas bentrok pada jam kuliah normal.';
            infoJadwalEdit.className = 'helper-status helper-warn';
        }
    }

    function bukaModalEditKelas(btn) {
        activeEditId = Number(btn.dataset.id);
        formEdit.action = `${URL_UPDATE_KELAS_BASE}/${activeEditId}`;

        editMk.value = btn.dataset.mkId;
        editNamaKelas.value = btn.dataset.namaKelas;
        editTahun.value = btn.dataset.tahunAjaran;

        const mkOpt = editMk.options[editMk.selectedIndex];
        const hasil = cariDosenCocok(mkOpt?.dataset.bidang || '', mkOpt?.dataset.nama || '');
        renderDropdownDosen(editDosen, hasil.list, btn.dataset.dosenId);
        renderInfoDosen(infoDosenEdit, editMk, editDosen, editTahun.value.trim(), activeEditId);

        editHari.value = btn.dataset.hari || '';
        editJamMulai.value = btn.dataset.jamMulai || '';
        editMaks.min = btn.dataset.terisi || '1';
        editMaks.value = btn.dataset.maks;
        editDibuka.value = btn.dataset.dibuka;

        updateJamAkhirEdit();
        modalEdit.removeAttribute('hidden');
        document.body.style.overflow = 'hidden';
    }

    function tutupModalEditKelas() {
        modalEdit.setAttribute('hidden', '');
        document.body.style.overflow = '';
        activeEditId = null;
    }

    editMk.addEventListener('change', () => {
        const mkOpt = editMk.options[editMk.selectedIndex];
        const currentDosen = editDosen.value;
        const hasil = cariDosenCocok(mkOpt?.dataset.bidang || '', mkOpt?.dataset.nama || '');
        renderDropdownDosen(editDosen, hasil.list, currentDosen);
        renderInfoDosen(infoDosenEdit, editMk, editDosen, editTahun.value.trim(), activeEditId);
        updateJamAkhirEdit();
    });
    editNamaKelas.addEventListener('input', validasiJadwalEdit);
    editTahun.addEventListener('input', () => {
        renderInfoDosen(infoDosenEdit, editMk, editDosen, editTahun.value.trim(), activeEditId);
        validasiJadwalEdit();
    });
    editDosen.addEventListener('change', () => {
        renderInfoDosen(infoDosenEdit, editMk, editDosen, editTahun.value.trim(), activeEditId);
        validasiJadwalEdit();
    });
    editHari.addEventListener('change', validasiJadwalEdit);
    editJamMulai.addEventListener('input', updateJamAkhirEdit);

    formEdit.addEventListener('submit', function (e) {
        updateJamAkhirEdit();
        const bentrok = validasiJadwalEdit();
        if (bentrok) {
            e.preventDefault();
            infoJadwalEdit.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modalEdit.hasAttribute('hidden')) {
            tutupModalEditKelas();
        }
    });
</script>
@endsection