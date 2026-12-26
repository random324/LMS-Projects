@extends('layouts.app')

@section('title', ($mataKuliah->nama_mk ?? 'Kelas') . ' - ' . $kelas->nama_kelas)

@section('content')
<div class="page-header" style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px;">
    <div>
        <a href="{{ route('mahasiswa.dashboard') }}" style="font-size: 13px; text-decoration: none;">&larr; Kembali ke Dashboard</a>
        <h1 class="page-title" style="margin-top: 4px;">{{ $mataKuliah->nama_mk ?? 'Mata Kuliah' }} — {{ $kelas->nama_kelas }}</h1>
        <p class="page-subtitle">
            Dosen: {{ $dosen->name ?? 'Belum ditentukan' }} &middot; {{ $kelas->tahun_ajaran }}
            @if($kelas->hari && $kelas->jam_mulai && $kelas->jam_berakhir)
                &middot; {{ $kelas->hari }}, {{ substr($kelas->jam_mulai, 0, 5) }}–{{ substr($kelas->jam_berakhir, 0, 5) }}
            @endif
            &middot; {{ $jumlahMhs }}/{{ $kelas->maks_mahasiswa ?? '-' }} Mahasiswa
        </p>
    </div>
    <a href="{{ route('mahasiswa.presensi', ['kelas_id' => $kelas->id]) }}" class="btn btn-outline btn-sm">Lihat Rekap Presensi</a>
</div>

{{-- Ringkasan Kehadiran Kelas Ini --}}
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 12px; margin-bottom: 20px;">
    <div class="card" style="padding: 14px;">
        <div style="font-size: 12px; color: var(--text-muted);">Hadir</div>
        <div style="font-size: 22px; font-weight: 700;">{{ $rekap['hadir'] }}</div>
    </div>
    <div class="card" style="padding: 14px;">
        <div style="font-size: 12px; color: var(--text-muted);">Izin</div>
        <div style="font-size: 22px; font-weight: 700;">{{ $rekap['izin'] }}</div>
    </div>
    <div class="card" style="padding: 14px;">
        <div style="font-size: 12px; color: var(--text-muted);">Sakit</div>
        <div style="font-size: 22px; font-weight: 700;">{{ $rekap['sakit'] }}</div>
    </div>
    <div class="card" style="padding: 14px;">
        <div style="font-size: 12px; color: var(--text-muted);">Alpha</div>
        <div style="font-size: 22px; font-weight: 700;">{{ $rekap['alpha'] }}</div>
    </div>
    <div class="card" style="padding: 14px;">
        <div style="font-size: 12px; color: var(--text-muted);">Persentase Hadir</div>
        <div style="font-size: 22px; font-weight: 700;">{{ $rekap['persen'] !== null ? $rekap['persen'] . '%' : '-' }}</div>
    </div>
</div>

{{-- Daftar Pertemuan --}}
<div style="display: grid; gap: 16px;">
    @forelse($pertemuanList as $pertemuan)
        @php
            $materiItems = $materiByPertemuan->get($pertemuan->id, collect());
            $tugasItems = $tugasByPertemuan->get($pertemuan->id, collect());
            $presensi = $presensiByPertemuan->get($pertemuan->id);
            $terbuka = $pertemuan->status_presensi === 'terbuka';
            $presensiBadge = match ($presensi->status ?? '') {
                'hadir' => 'badge-green',
                'izin'  => 'badge-blue',
                'sakit' => 'badge-yellow',
                'alpha' => 'badge-red',
                default => 'badge-yellow',
            };
        @endphp
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 10px; padding-bottom: 12px; border-bottom: 1px solid rgba(148, 163, 184, 0.25);">
                <div>
                    <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                        <span class="badge badge-blue">Pertemuan {{ $pertemuan->pertemuan_ke }}</span>
                        <span class="badge {{ $terbuka ? 'badge-green' : 'badge-red' }}">
                            Presensi {{ ucfirst($pertemuan->status_presensi) }}
                        </span>
                        <span style="font-size: 13px; color: var(--text-muted);">{{ $pertemuan->tanggal }}</span>
                    </div>
                    <h3 style="margin: 6px 0 0;">{{ $pertemuan->judul_topik }}</h3>
                </div>

                <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                    @if($presensi)
                        <span class="badge {{ $presensiBadge }}">Status Anda: {{ ucfirst($presensi->status) }}</span>
                    @elseif($terbuka)
                        <form method="POST" action="{{ route('mahasiswa.presensi.absen', $pertemuan) }}" style="margin: 0;">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm">Absen Hadir</button>
                        </form>
                    @else
                        <span class="badge badge-yellow">Belum Dicatat</span>
                    @endif
                </div>
            </div>

            {{-- Materi --}}
            <div style="margin-top: 14px;">
                <h4 style="margin: 0 0 8px; font-size: 14px;">Materi Pembelajaran</h4>
                @forelse($materiItems as $materi)
                    @php
                        $fileUrl = null;
                        if ($materi->file_path) {
                            $fileUrl = str_starts_with($materi->file_path, 'http') || str_starts_with($materi->file_path, '/')
                                ? $materi->file_path
                                : \Illuminate\Support\Facades\Storage::url($materi->file_path);
                        }
                    @endphp
                    <div style="padding: 10px 12px; border: 1px solid rgba(14, 165, 233, 0.25); border-radius: 8px; margin-bottom: 8px; background: rgba(14, 165, 233, 0.05);">
                        <strong>{{ $materi->judul_materi }}</strong>
                        @if($materi->deskripsi)
                            <div style="font-size: 13px; color: var(--text-muted); margin-top: 2px;">{{ $materi->deskripsi }}</div>
                        @endif
                        <div style="display: flex; gap: 12px; margin-top: 6px; font-size: 13px;">
                            @if($fileUrl)
                                <a href="{{ $fileUrl }}" target="_blank">Unduh File Materi</a>
                            @endif
                            @if($materi->link_eksternal)
                                <a href="{{ $materi->link_eksternal }}" target="_blank">Buka Tautan Eksternal</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <p style="margin: 0; font-size: 13px; color: var(--text-muted);">Belum ada materi pada pertemuan ini.</p>
                @endforelse
            </div>

            {{-- Tugas --}}
            <div style="margin-top: 14px;">
                <h4 style="margin: 0 0 8px; font-size: 14px;">Tugas Pertemuan</h4>
                @forelse($tugasItems as $tugas)
                    @php
                        $sub = $pengumpulanByTugas->get($tugas->id);
                        $lewatDeadline = $tugas->deadline ? \Carbon\Carbon::parse($tugas->deadline)->isPast() : false;
                        $bisaKumpul = !$lewatDeadline && (!$sub || $sub->nilai === null);
                        $subUrl = null;
                        if ($sub && $sub->file_jawaban) {
                            $subUrl = str_starts_with($sub->file_jawaban, 'http') || str_starts_with($sub->file_jawaban, '/')
                                ? $sub->file_jawaban
                                : \Illuminate\Support\Facades\Storage::url($sub->file_jawaban);
                        }
                    @endphp
                    <div style="padding: 12px; border: 1px solid rgba(148, 163, 184, 0.3); border-radius: 8px; margin-bottom: 8px;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 8px;">
                            <div>
                                <strong>{{ $tugas->judul_tugas }}</strong>
                                <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">
                                    Deadline: {{ $tugas->deadline ?? 'Tidak ada batas waktu' }}
                                    @if($lewatDeadline && !$sub)
                                        <span class="badge badge-red" style="margin-left: 6px;">Ditutup</span>
                                    @endif
                                </div>
                            </div>
                            <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                                @if(!$sub)
                                    <span class="badge badge-red">Belum Kumpul</span>
                                @elseif($sub->nilai !== null)
                                    <span class="badge badge-green">Nilai: {{ $sub->nilai }}</span>
                                @else
                                    <span class="badge badge-yellow">Menunggu Nilai</span>
                                @endif

                                @if($bisaKumpul)
                                    <button type="button" class="btn btn-primary btn-sm" data-toggle="form-kumpul-{{ $tugas->id }}">
                                        {{ $sub ? 'Ganti File' : 'Kumpulkan' }}
                                    </button>
                                @endif
                            </div>
                        </div>

                        @if($tugas->instruksi)
                            <p style="margin: 8px 0 0; font-size: 13px; color: var(--text-muted);">{{ $tugas->instruksi }}</p>
                        @endif

                        @if($sub)
                            <div style="margin-top: 8px; font-size: 13px; display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
                                @if($subUrl)
                                    <a href="{{ $subUrl }}" target="_blank">Lihat Jawaban Terkumpul</a>
                                @endif
                                <span style="color: var(--text-muted);">Dikumpulkan: {{ $sub->waktu_kumpul ?? '-' }}</span>
                                @if($sub->catatan_dosen)
                                    <span style="color: var(--text-muted);">Catatan Dosen: <strong>{{ $sub->catatan_dosen }}</strong></span>
                                @endif
                            </div>
                        @endif

                        @if($bisaKumpul)
                            <div id="form-kumpul-{{ $tugas->id }}" style="display: none; margin-top: 10px; padding-top: 10px; border-top: 1px solid rgba(148, 163, 184, 0.25);">
                                <form method="POST" action="{{ route('mahasiswa.tugas.kumpul', $tugas) }}" enctype="multipart/form-data" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                                    @csrf
                                    <input type="file" name="file_jawaban" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.rar,.txt,.jpg,.jpeg,.png" required>
                                    <button type="submit" class="btn btn-primary btn-sm">Unggah Jawaban</button>
                                    <button type="button" class="btn btn-outline btn-sm" data-toggle="form-kumpul-{{ $tugas->id }}">Batal</button>
                                </form>
                                <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                                    Format: PDF, Office, ZIP/RAR, TXT, atau gambar (maks. 10 MB).
                                </div>
                            </div>
                        @endif
                    </div>
                @empty
                    <p style="margin: 0; font-size: 13px; color: var(--text-muted);">Belum ada tugas pada pertemuan ini.</p>
                @endforelse
            </div>
        </div>
    @empty
        <div class="card">
            <p style="margin: 0; color: var(--text-muted);">Dosen belum menambahkan pertemuan pada kelas ini.</p>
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
