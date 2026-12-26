<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Materi;
use App\Models\PengumpulanTugas;
use App\Models\Pertemuan;
use App\Models\Presensi;
use App\Models\Tugas;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MahasiswaController extends Controller
{
    private function isEnrolled(int $kelasId): bool
    {
        return DB::table('kelas_mahasiswa')
            ->where('kelas_id', $kelasId)
            ->where('mahasiswa_id', Auth::id())
            ->exists();
    }

    private function enrolledKelasIds()
    {
        return DB::table('kelas_mahasiswa')
            ->where('mahasiswa_id', Auth::id())
            ->pluck('kelas_id');
    }

    private function prosesGabung(int $kelasId): array
    {
        /** @var User $mahasiswa */
        $mahasiswa = Auth::user();

        return DB::transaction(function () use ($kelasId, $mahasiswa) {
            $kelas = Kelas::where('id', $kelasId)->lockForUpdate()->firstOrFail();

            if (!$kelas->dibuka_untuk_mahasiswa) {
                return ['ok' => false, 'msg' => 'Pendaftaran kelas ini sedang ditutup oleh Admin.'];
            }

            $sudahTerdaftar = DB::table('kelas_mahasiswa')
                ->where('kelas_id', $kelas->id)
                ->where('mahasiswa_id', $mahasiswa->id)
                ->exists();

            if ($sudahTerdaftar) {
                return ['ok' => false, 'msg' => 'Anda sudah terdaftar di kelas ini.'];
            }

            $jumlahPeserta = DB::table('kelas_mahasiswa')
                ->where('kelas_id', $kelas->id)
                ->count();

            if ($kelas->maks_mahasiswa !== null && $jumlahPeserta >= (int) $kelas->maks_mahasiswa) {
                return ['ok' => false, 'msg' => 'Kuota kelas ini sudah penuh.'];
            }

            // Cek bentrok jadwal dengan kelas yang sudah diikuti
            if ($kelas->hari && $kelas->jam_mulai && $kelas->jam_berakhir) {
                $existingIds = DB::table('kelas_mahasiswa')
                    ->where('mahasiswa_id', $mahasiswa->id)
                    ->pluck('kelas_id');

                $hariBaru = strtolower(trim($kelas->hari));
                $mulaiBaru = substr((string) $kelas->jam_mulai, 0, 5);
                $akhirBaru = substr((string) $kelas->jam_berakhir, 0, 5);

                $kelasBentrok = Kelas::whereIn('id', $existingIds)
                    ->get()
                    ->first(function (Kelas $k) use ($hariBaru, $mulaiBaru, $akhirBaru) {
                        if (!$k->hari || !$k->jam_mulai || !$k->jam_berakhir) {
                            return false;
                        }
                        if (strtolower(trim($k->hari)) !== $hariBaru) {
                            return false;
                        }
                        $mulaiAda = substr((string) $k->jam_mulai, 0, 5);
                        $akhirAda = substr((string) $k->jam_berakhir, 0, 5);

                        return $mulaiBaru < $akhirAda && $akhirBaru > $mulaiAda;
                    });

                if ($kelasBentrok) {
                    $mkBentrok = MataKuliah::find($kelasBentrok->mata_kuliah_id);
                    $namaBentrok = ($mkBentrok->nama_mk ?? 'Kelas lain') . " ({$kelasBentrok->nama_kelas})";
                    return [
                        'ok'  => false,
                        'msg' => "Jadwal bentrok dengan {$namaBentrok} pada hari {$kelasBentrok->hari} ("
                            . substr((string) $kelasBentrok->jam_mulai, 0, 5) . '–'
                            . substr((string) $kelasBentrok->jam_berakhir, 0, 5) . ').',
                    ];
                }
            }

            $mahasiswa->kelasDiikuti()->attach($kelas->id);

            $mk = MataKuliah::find($kelas->mata_kuliah_id);
            $label = ($mk->nama_mk ?? 'Kelas') . " ({$kelas->nama_kelas})";

            return ['ok' => true, 'msg' => "Berhasil bergabung ke kelas {$label}."];
        });
    }

    public function dashboard()
    {
        $mahasiswaId = Auth::id();
        $enrolledIds = $this->enrolledKelasIds();

        $kelasDiikuti = Kelas::whereIn('id', $enrolledIds)
            ->orderBy('nama_kelas')
            ->get();

        $kelasDibuka = Kelas::where('dibuka_untuk_mahasiswa', true)
            ->whereNotIn('id', $enrolledIds)
            ->orderBy('nama_kelas')
            ->get();

        $semuaKelas = $kelasDiikuti->concat($kelasDibuka);

        $mataKuliahMap = MataKuliah::whereIn('id', $semuaKelas->pluck('mata_kuliah_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $dosenMap = User::whereIn('id', $semuaKelas->pluck('dosen_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $jumlahMhsPerKelas = DB::table('kelas_mahasiswa')
            ->whereIn('kelas_id', $semuaKelas->pluck('id'))
            ->selectRaw('kelas_id, COUNT(*) as total')
            ->groupBy('kelas_id')
            ->pluck('total', 'kelas_id');

        $pertemuanIds = Pertemuan::whereIn('kelas_id', $enrolledIds)->pluck('id');

        $jumlahPertemuanPerKelas = Pertemuan::whereIn('kelas_id', $enrolledIds)
            ->selectRaw('kelas_id, COUNT(*) as total')
            ->groupBy('kelas_id')
            ->pluck('total', 'kelas_id');

        $tugasIds = Tugas::whereIn('pertemuan_id', $pertemuanIds)->pluck('id');

        $pengumpulanList = PengumpulanTugas::whereIn('tugas_id', $tugasIds)
            ->where('mahasiswa_id', $mahasiswaId)
            ->get();

        $tugasBelumKumpul = max(0, $tugasIds->count() - $pengumpulanList->count());

        $nilaiTerisi = $pengumpulanList->whereNotNull('nilai');
        $rataNilai = $nilaiTerisi->isNotEmpty()
            ? round((float) $nilaiTerisi->avg('nilai'), 1)
            : null;

        $presensiList = Presensi::whereIn('pertemuan_id', $pertemuanIds)
            ->where('mahasiswa_id', $mahasiswaId)
            ->get();

        $totalPresensiTercatat = $presensiList->count();
        $totalHadir = $presensiList->where('status', 'hadir')->count();
        $persenHadir = $totalPresensiTercatat > 0
            ? round(($totalHadir / $totalPresensiTercatat) * 100, 1)
            : null;

        return view('mahasiswa.dashboard', compact(
            'kelasDiikuti',
            'kelasDibuka',
            'mataKuliahMap',
            'dosenMap',
            'jumlahMhsPerKelas',
            'jumlahPertemuanPerKelas',
            'tugasBelumKumpul',
            'rataNilai',
            'persenHadir',
            'totalPresensiTercatat'
        ));
    }

    public function gabungByKode(Request $request)
    {
        $validated = $request->validate([
            'kode_gabung' => ['required', 'string', 'max:50'],
        ], [
            'kode_gabung.required' => 'Kode gabung wajib diisi.',
        ]);

        $kode = strtoupper(trim($validated['kode_gabung']));
        $kelas = Kelas::whereRaw('UPPER(kode_gabung) = ?', [$kode])->first();

        if (!$kelas) {
            return back()
                ->withInput()
                ->withErrors(['kode_gabung' => "Kelas dengan kode '{$kode}' tidak ditemukan."]);
        }

        $hasil = $this->prosesGabung((int) $kelas->id);

        return back()->with($hasil['ok'] ? 'success' : 'warning', $hasil['msg']);
    }

    public function gabungKelas(Kelas $kelas)
    {
        $hasil = $this->prosesGabung((int) $kelas->id);

        return back()->with($hasil['ok'] ? 'success' : 'warning', $hasil['msg']);
    }

    public function kelasShow(Kelas $kelas)
    {
        abort_unless($this->isEnrolled((int) $kelas->id), 403);

        $mahasiswaId = Auth::id();
        $mataKuliah = MataKuliah::find($kelas->mata_kuliah_id);
        $dosen = User::find($kelas->dosen_id);

        $jumlahMhs = DB::table('kelas_mahasiswa')
            ->where('kelas_id', $kelas->id)
            ->count();

        $pertemuanList = Pertemuan::where('kelas_id', $kelas->id)
            ->orderBy('pertemuan_ke')
            ->get();

        $pertemuanIds = $pertemuanList->pluck('id');

        $materiByPertemuan = Materi::whereIn('pertemuan_id', $pertemuanIds)
            ->orderBy('id')
            ->get()
            ->groupBy('pertemuan_id');

        $tugasList = Tugas::whereIn('pertemuan_id', $pertemuanIds)
            ->orderBy('id')
            ->get();

        $tugasByPertemuan = $tugasList->groupBy('pertemuan_id');

        $pengumpulanByTugas = PengumpulanTugas::whereIn('tugas_id', $tugasList->pluck('id'))
            ->where('mahasiswa_id', $mahasiswaId)
            ->get()
            ->keyBy('tugas_id');

        $presensiByPertemuan = Presensi::whereIn('pertemuan_id', $pertemuanIds)
            ->where('mahasiswa_id', $mahasiswaId)
            ->get()
            ->keyBy('pertemuan_id');

        $rekap = [
            'hadir' => $presensiByPertemuan->where('status', 'hadir')->count(),
            'izin'  => $presensiByPertemuan->where('status', 'izin')->count(),
            'sakit' => $presensiByPertemuan->where('status', 'sakit')->count(),
            'alpha' => $presensiByPertemuan->where('status', 'alpha')->count(),
            'total' => $presensiByPertemuan->count(),
        ];
        $rekap['persen'] = $rekap['total'] > 0
            ? round(($rekap['hadir'] / $rekap['total']) * 100, 1)
            : null;

        return view('mahasiswa.kelas-show', compact(
            'kelas',
            'mataKuliah',
            'dosen',
            'jumlahMhs',
            'pertemuanList',
            'materiByPertemuan',
            'tugasByPertemuan',
            'pengumpulanByTugas',
            'presensiByPertemuan',
            'rekap'
        ));
    }

    public function tugasIndex(Request $request)
    {
        $mahasiswaId = Auth::id();
        $enrolledIds = $this->enrolledKelasIds();

        $kelasList = Kelas::whereIn('id', $enrolledIds)->orderBy('nama_kelas')->get();
        $kelasMap = $kelasList->keyBy('id');

        $mataKuliahMap = MataKuliah::whereIn('id', $kelasList->pluck('mata_kuliah_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $selectedKelasId = $request->integer('kelas_id') ?: null;
        if ($selectedKelasId && !$enrolledIds->contains($selectedKelasId)) {
            $selectedKelasId = null;
        }

        $selectedStatus = $request->string('status')->toString();
        if (!in_array($selectedStatus, ['belum', 'terkumpul', 'dinilai'], true)) {
            $selectedStatus = '';
        }

        $pertemuanList = Pertemuan::whereIn('kelas_id', $selectedKelasId ? [$selectedKelasId] : $enrolledIds)
            ->orderBy('kelas_id')
            ->orderBy('pertemuan_ke')
            ->get();
        $pertemuanMap = $pertemuanList->keyBy('id');

        $tugasList = Tugas::whereIn('pertemuan_id', $pertemuanList->pluck('id'))
            ->latest()
            ->get();

        $pengumpulanMap = PengumpulanTugas::whereIn('tugas_id', $tugasList->pluck('id'))
            ->where('mahasiswa_id', $mahasiswaId)
            ->get()
            ->keyBy('tugas_id');

        if ($selectedStatus === 'belum') {
            $tugasList = $tugasList->filter(fn (Tugas $t) => !$pengumpulanMap->has($t->id))->values();
        } elseif ($selectedStatus === 'terkumpul') {
            $tugasList = $tugasList->filter(function (Tugas $t) use ($pengumpulanMap) {
                $row = $pengumpulanMap->get($t->id);
                return $row && $row->nilai === null;
            })->values();
        } elseif ($selectedStatus === 'dinilai') {
            $tugasList = $tugasList->filter(function (Tugas $t) use ($pengumpulanMap) {
                $row = $pengumpulanMap->get($t->id);
                return $row && $row->nilai !== null;
            })->values();
        }

        return view('mahasiswa.tugas', compact(
            'kelasList',
            'kelasMap',
            'mataKuliahMap',
            'pertemuanMap',
            'tugasList',
            'pengumpulanMap',
            'selectedKelasId',
            'selectedStatus'
        ));
    }

    public function kumpulTugas(Request $request, Tugas $tugas)
    {
        $pertemuan = Pertemuan::findOrFail($tugas->pertemuan_id);
        abort_unless($this->isEnrolled((int) $pertemuan->kelas_id), 403);

        $mahasiswaId = Auth::id();
        $existing = PengumpulanTugas::where('tugas_id', $tugas->id)
            ->where('mahasiswa_id', $mahasiswaId)
            ->first();

        if ($existing && $existing->nilai !== null) {
            return back()->with('warning', 'Tugas ini sudah dinilai oleh dosen dan tidak dapat diubah lagi.');
        }

        if ($tugas->deadline && Carbon::parse($tugas->deadline)->isPast()) {
            return back()->with('warning', 'Batas waktu pengumpulan tugas sudah berakhir.');
        }

        $request->validate([
            'file_jawaban' => ['required', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,rar,txt,jpg,jpeg,png', 'max:10240'],
        ], [
            'file_jawaban.required' => 'Pilih file jawaban terlebih dahulu.',
            'file_jawaban.mimes'    => 'Format file tidak didukung (gunakan PDF, Office, ZIP/RAR, TXT, atau gambar).',
            'file_jawaban.max'      => 'Ukuran file maksimal 10 MB.',
        ]);

        $fileLama = $existing?->file_jawaban;
        $fileBaru = $request->file('file_jawaban')->store("tugas/tugas-{$tugas->id}/mhs-{$mahasiswaId}", 'public');

        PengumpulanTugas::updateOrCreate(
            [
                'tugas_id'     => $tugas->id,
                'mahasiswa_id' => $mahasiswaId,
            ],
            [
                'file_jawaban' => $fileBaru,
                'waktu_kumpul' => now(),
            ]
        );

        if (
            $fileLama
            && $fileLama !== $fileBaru
            && !str_starts_with($fileLama, 'http')
            && !str_starts_with($fileLama, '/')
        ) {
            Storage::disk('public')->delete($fileLama);
        }

        return back()->with('success', $existing ? 'File jawaban berhasil diperbarui.' : 'Tugas berhasil dikumpulkan.');
    }

    public function presensiIndex(Request $request)
    {
        $mahasiswaId = Auth::id();
        $enrolledIds = $this->enrolledKelasIds();

        $kelasList = Kelas::whereIn('id', $enrolledIds)->orderBy('nama_kelas')->get();
        $kelasMap = $kelasList->keyBy('id');

        $mataKuliahMap = MataKuliah::whereIn('id', $kelasList->pluck('mata_kuliah_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $selectedKelasId = $request->integer('kelas_id') ?: null;
        if ($selectedKelasId && !$enrolledIds->contains($selectedKelasId)) {
            $selectedKelasId = null;
        }

        $semuaPertemuan = Pertemuan::whereIn('kelas_id', $enrolledIds)
            ->orderBy('kelas_id')
            ->orderBy('pertemuan_ke')
            ->get();

        $semuaPresensi = Presensi::whereIn('pertemuan_id', $semuaPertemuan->pluck('id'))
            ->where('mahasiswa_id', $mahasiswaId)
            ->get()
            ->keyBy('pertemuan_id');

        // Rekap per kelas
        $pertemuanGrouped = $semuaPertemuan->groupBy('kelas_id');
        $rekapPerKelas = $kelasList->map(function (Kelas $k) use ($pertemuanGrouped, $semuaPresensi, $mataKuliahMap) {
            $pList = $pertemuanGrouped->get($k->id, collect());
            $records = $pList->map(fn ($p) => $semuaPresensi->get($p->id))->filter();

            $hadir = $records->where('status', 'hadir')->count();
            $izin = $records->where('status', 'izin')->count();
            $sakit = $records->where('status', 'sakit')->count();
            $alpha = $records->where('status', 'alpha')->count();
            $total = $records->count();

            return [
                'kelas'         => $k,
                'mk'            => $mataKuliahMap->get($k->mata_kuliah_id),
                'jml_pertemuan' => $pList->count(),
                'hadir'         => $hadir,
                'izin'          => $izin,
                'sakit'         => $sakit,
                'alpha'         => $alpha,
                'total'         => $total,
                'persen'        => $total > 0 ? round(($hadir / $total) * 100, 1) : null,
            ];
        });

        $riwayatPertemuan = $selectedKelasId
            ? $semuaPertemuan->where('kelas_id', $selectedKelasId)->values()
            : $semuaPertemuan;

        return view('mahasiswa.presensi', compact(
            'kelasList',
            'kelasMap',
            'mataKuliahMap',
            'selectedKelasId',
            'rekapPerKelas',
            'riwayatPertemuan',
            'semuaPresensi'
        ));
    }

    public function absenMandiri(Pertemuan $pertemuan)
    {
        abort_unless($this->isEnrolled((int) $pertemuan->kelas_id), 403);

        if ($pertemuan->status_presensi !== 'terbuka') {
            return back()->with('warning', 'Presensi pertemuan ini sudah terkunci.');
        }

        $mahasiswaId = Auth::id();
        $sudahAda = Presensi::where('pertemuan_id', $pertemuan->id)
            ->where('mahasiswa_id', $mahasiswaId)
            ->exists();

        if ($sudahAda) {
            return back()->with('warning', 'Kehadiran Anda pada pertemuan ini sudah tercatat sebelumnya.');
        }

        Presensi::create([
            'pertemuan_id' => $pertemuan->id,
            'mahasiswa_id' => $mahasiswaId,
            'status'       => 'hadir',
        ]);

        return back()->with('success', "Kehadiran pada Pertemuan {$pertemuan->pertemuan_ke} berhasil dicatat (Hadir).");
    }
}
