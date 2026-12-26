<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Materi;
use App\Models\PengajuanRevisi;
use App\Models\PengumpulanTugas;
use App\Models\Pertemuan;
use App\Models\Presensi;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DosenController extends Controller
{
    private function ownedKelas(int $kelasId): Kelas
    {
        return Kelas::where('id', $kelasId)
            ->where('dosen_id', Auth::id())
            ->firstOrFail();
    }

    public function dashboard()
    {
        $dosenId = Auth::id();

        $kelasList = Kelas::where('dosen_id', $dosenId)->latest()->get();
        $kelasIds = $kelasList->pluck('id');

        $mataKuliahMap = MataKuliah::whereIn('id', $kelasList->pluck('mata_kuliah_id'))
            ->get()
            ->keyBy('id');

        $jumlahMhsPerKelas = DB::table('kelas_mahasiswa')
            ->whereIn('kelas_id', $kelasIds)
            ->selectRaw('kelas_id, COUNT(*) as total')
            ->groupBy('kelas_id')
            ->pluck('total', 'kelas_id');

        $pertemuanIds = Pertemuan::whereIn('kelas_id', $kelasIds)->pluck('id');

        $jumlahPertemuanPerKelas = Pertemuan::whereIn('kelas_id', $kelasIds)
            ->selectRaw('kelas_id, COUNT(*) as total')
            ->groupBy('kelas_id')
            ->pluck('total', 'kelas_id');

        $totalMahasiswa = DB::table('kelas_mahasiswa')
            ->whereIn('kelas_id', $kelasIds)
            ->distinct()
            ->count('mahasiswa_id');

        $tugasIds = Tugas::whereIn('pertemuan_id', $pertemuanIds)->pluck('id');
        $tugasBelumDinilai = PengumpulanTugas::whereIn('tugas_id', $tugasIds)
            ->whereNull('nilai')
            ->count();

        $revisiPending = PengajuanRevisi::where('dosen_id', $dosenId)
            ->where('status', 'pending')
            ->count();

        return view('dosen.dashboard', compact(
            'kelasList',
            'mataKuliahMap',
            'jumlahMhsPerKelas',
            'jumlahPertemuanPerKelas',
            'totalMahasiswa',
            'tugasBelumDinilai',
            'revisiPending'
        ));
    }

    public function kelasShow(Kelas $kelas)
    {
        abort_unless((int) $kelas->dosen_id === (int) Auth::id(), 403);

        $mataKuliah = MataKuliah::find($kelas->mata_kuliah_id);

        $pertemuanList = Pertemuan::where('kelas_id', $kelas->id)
            ->orderBy('pertemuan_ke')
            ->get();

        $pertemuanIds = $pertemuanList->pluck('id');

        $materiByPertemuan = Materi::whereIn('pertemuan_id', $pertemuanIds)
            ->orderBy('id')
            ->get()
            ->groupBy('pertemuan_id');

        $tugasByPertemuan = Tugas::whereIn('pertemuan_id', $pertemuanIds)
            ->orderBy('id')
            ->get()
            ->groupBy('pertemuan_id');

        $mahasiswaIds = DB::table('kelas_mahasiswa')
            ->where('kelas_id', $kelas->id)
            ->pluck('mahasiswa_id');

        $mahasiswaList = User::whereIn('id', $mahasiswaIds)
            ->orderBy('name')
            ->get();

        return view('dosen.kelas-show', compact(
            'kelas',
            'mataKuliah',
            'pertemuanList',
            'materiByPertemuan',
            'tugasByPertemuan',
            'mahasiswaList'
        ));
    }

    public function storePertemuan(Request $request, Kelas $kelas)
    {
        abort_unless((int) $kelas->dosen_id === (int) Auth::id(), 403);

        $validated = $request->validate([
            'pertemuan_ke' => [
                'required', 'integer', 'min:1', 'max:16',
                Rule::unique('pertemuan', 'pertemuan_ke')->where('kelas_id', $kelas->id),
            ],
            'judul_topik' => ['required', 'string', 'max:255'],
            'tanggal'     => ['required', 'date'],
        ]);

        Pertemuan::create([
            'kelas_id'        => $kelas->id,
            'pertemuan_ke'    => $validated['pertemuan_ke'],
            'judul_topik'     => $validated['judul_topik'],
            'tanggal'         => $validated['tanggal'],
            'status_presensi' => 'terbuka',
        ]);

        return back()->with('success', "Pertemuan ke-{$validated['pertemuan_ke']} berhasil ditambahkan.");
    }

    public function storeMateri(Request $request, Pertemuan $pertemuan)
    {
        $kelas = $this->ownedKelas((int) $pertemuan->kelas_id);

        $validated = $request->validate([
            'judul_materi'   => ['required', 'string', 'max:255'],
            'deskripsi'      => ['nullable', 'string'],
            'file_materi'    => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip', 'max:10240'],
            'link_eksternal' => ['nullable', 'url', 'max:500'],
        ]);

        $filePath = null;
        if ($request->hasFile('file_materi')) {
            $filePath = $request->file('file_materi')->store("materi/kelas-{$kelas->id}", 'public');
        }

        Materi::create([
            'pertemuan_id'   => $pertemuan->id,
            'judul_materi'   => $validated['judul_materi'],
            'deskripsi'      => $validated['deskripsi'] ?? null,
            'file_path'      => $filePath,
            'link_eksternal' => $validated['link_eksternal'] ?? null,
        ]);

        return back()->with('success', 'Materi berhasil ditambahkan.');
    }

    public function destroyMateri(Materi $materi)
    {
        $pertemuan = Pertemuan::findOrFail($materi->pertemuan_id);
        $this->ownedKelas((int) $pertemuan->kelas_id);

        if (
            $materi->file_path
            && !str_starts_with($materi->file_path, 'http')
            && !str_starts_with($materi->file_path, '/')
        ) {
            Storage::disk('public')->delete($materi->file_path);
        }

        $materi->delete();

        return back()->with('success', 'Materi berhasil dihapus.');
    }

    public function tugasIndex(Request $request)
    {
        $kelasList = Kelas::where('dosen_id', Auth::id())->orderBy('nama_kelas')->get();
        $kelasIds = $kelasList->pluck('id');
        $kelasMap = $kelasList->keyBy('id');

        $mataKuliahMap = MataKuliah::whereIn('id', $kelasList->pluck('mata_kuliah_id'))
            ->get()
            ->keyBy('id');

        $selectedKelasId = $request->integer('kelas_id') ?: null;
        $selectedTugasId = $request->integer('tugas_id') ?: null;

        if ($selectedKelasId && !$kelasIds->contains($selectedKelasId)) {
            $selectedKelasId = null;
        }

        $pertemuanList = Pertemuan::whereIn('kelas_id', $selectedKelasId ? [$selectedKelasId] : $kelasIds)
            ->orderBy('kelas_id')
            ->orderBy('pertemuan_ke')
            ->get();
        $pertemuanMap = $pertemuanList->keyBy('id');

        $tugasList = Tugas::whereIn('pertemuan_id', $pertemuanList->pluck('id'))
            ->latest()
            ->get();

        $jumlahKumpulMap = PengumpulanTugas::whereIn('tugas_id', $tugasList->pluck('id'))
            ->selectRaw('tugas_id, COUNT(*) as total')
            ->groupBy('tugas_id')
            ->pluck('total', 'tugas_id');

        $selectedTugas = $selectedTugasId ? $tugasList->firstWhere('id', $selectedTugasId) : null;
        $pengumpulanRows = collect();
        $mahasiswaList = collect();

        if ($selectedTugas) {
            $pertemuanAktif = Pertemuan::find($selectedTugas->pertemuan_id);
            if ($pertemuanAktif) {
                $mhsIds = DB::table('kelas_mahasiswa')
                    ->where('kelas_id', $pertemuanAktif->kelas_id)
                    ->pluck('mahasiswa_id');

                $mahasiswaList = User::whereIn('id', $mhsIds)->orderBy('name')->get();
                $pengumpulanRows = PengumpulanTugas::where('tugas_id', $selectedTugas->id)
                    ->get()
                    ->keyBy('mahasiswa_id');
            }
        }

        return view('dosen.tugas', compact(
            'kelasList',
            'kelasMap',
            'mataKuliahMap',
            'pertemuanList',
            'pertemuanMap',
            'tugasList',
            'jumlahKumpulMap',
            'selectedKelasId',
            'selectedTugas',
            'mahasiswaList',
            'pengumpulanRows'
        ));
    }

    public function storeTugas(Request $request)
    {
        $validated = $request->validate([
            'pertemuan_id' => ['required', 'integer', 'exists:pertemuan,id'],
            'judul_tugas'  => ['required', 'string', 'max:255'],
            'instruksi'    => ['nullable', 'string'],
            'deadline'     => ['nullable', 'date'],
        ]);

        $pertemuan = Pertemuan::findOrFail($validated['pertemuan_id']);
        $kelas = $this->ownedKelas((int) $pertemuan->kelas_id);

        $tugas = Tugas::create([
            'pertemuan_id' => $pertemuan->id,
            'judul_tugas'  => $validated['judul_tugas'],
            'instruksi'    => $validated['instruksi'] ?? null,
            'deadline'     => $validated['deadline'] ?? null,
        ]);

        return redirect()
            ->route('dosen.tugas', ['kelas_id' => $kelas->id, 'tugas_id' => $tugas->id])
            ->with('success', 'Tugas berhasil dibuat.');
    }

    public function destroyTugas(Tugas $tugas)
    {
        $pertemuan = Pertemuan::findOrFail($tugas->pertemuan_id);
        $this->ownedKelas((int) $pertemuan->kelas_id);

        $tugas->delete();

        return redirect()
            ->route('dosen.tugas', ['kelas_id' => $pertemuan->kelas_id])
            ->with('success', 'Tugas berhasil dihapus.');
    }

    public function simpanNilai(Request $request, PengumpulanTugas $pengumpulan)
    {
        $tugas = Tugas::findOrFail($pengumpulan->tugas_id);
        $pertemuan = Pertemuan::findOrFail($tugas->pertemuan_id);
        $this->ownedKelas((int) $pertemuan->kelas_id);

        $validated = $request->validate([
            'nilai'         => ['required', 'numeric', 'min:0', 'max:100'],
            'catatan_dosen' => ['nullable', 'string', 'max:1000'],
        ]);

        $pengumpulan->update([
            'nilai'         => $validated['nilai'],
            'catatan_dosen' => $validated['catatan_dosen'] ?? null,
        ]);

        return back()->with('success', 'Nilai dan catatan berhasil disimpan.');
    }

    public function presensiIndex(Request $request)
    {
        $kelasList = Kelas::where('dosen_id', Auth::id())->orderBy('nama_kelas')->get();
        $kelasIds = $kelasList->pluck('id');
        $kelasMap = $kelasList->keyBy('id');

        $mataKuliahMap = MataKuliah::whereIn('id', $kelasList->pluck('mata_kuliah_id'))
            ->get()
            ->keyBy('id');

        $selectedKelasId = $request->integer('kelas_id') ?: null;
        $selectedPertemuanId = $request->integer('pertemuan_id') ?: null;

        if ($selectedKelasId && !$kelasIds->contains($selectedKelasId)) {
            $selectedKelasId = null;
        }

        $pertemuanList = Pertemuan::whereIn('kelas_id', $selectedKelasId ? [$selectedKelasId] : $kelasIds)
            ->orderBy('kelas_id')
            ->orderBy('pertemuan_ke')
            ->get();

        $selectedPertemuan = $selectedPertemuanId
            ? $pertemuanList->firstWhere('id', $selectedPertemuanId)
            : null;

        $mahasiswaList = collect();
        $presensiMap = collect();
        $revisiList = collect();
        $adaRevisiPending = false;

        if ($selectedPertemuan) {
            $mhsIds = DB::table('kelas_mahasiswa')
                ->where('kelas_id', $selectedPertemuan->kelas_id)
                ->pluck('mahasiswa_id');

            $mahasiswaList = User::whereIn('id', $mhsIds)->orderBy('name')->get();
            $presensiMap = Presensi::where('pertemuan_id', $selectedPertemuan->id)
                ->get()
                ->keyBy('mahasiswa_id');

            $revisiList = PengajuanRevisi::where('pertemuan_id', $selectedPertemuan->id)
                ->latest()
                ->get();
            $adaRevisiPending = $revisiList->contains('status', 'pending');
        }

        return view('dosen.presensi', compact(
            'kelasList',
            'kelasMap',
            'mataKuliahMap',
            'pertemuanList',
            'selectedKelasId',
            'selectedPertemuan',
            'mahasiswaList',
            'presensiMap',
            'revisiList',
            'adaRevisiPending'
        ));
    }

    public function simpanPresensi(Request $request, Pertemuan $pertemuan)
    {
        $kelas = $this->ownedKelas((int) $pertemuan->kelas_id);

        if ($pertemuan->status_presensi !== 'terbuka') {
            return back()->with('warning', 'Presensi pertemuan ini sudah terkunci. Ajukan revisi ke Admin untuk membuka kembali.');
        }

        $validated = $request->validate([
            'status'   => ['required', 'array'],
            'status.*' => ['required', Rule::in(['hadir', 'izin', 'sakit', 'alpha'])],
        ]);

        $validMhsIds = DB::table('kelas_mahasiswa')
            ->where('kelas_id', $kelas->id)
            ->pluck('mahasiswa_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        DB::transaction(function () use ($validated, $validMhsIds, $pertemuan) {
            foreach ($validated['status'] as $mahasiswaId => $status) {
                $mahasiswaId = (int) $mahasiswaId;
                if (!in_array($mahasiswaId, $validMhsIds, true)) {
                    continue;
                }

                Presensi::updateOrCreate(
                    [
                        'pertemuan_id' => $pertemuan->id,
                        'mahasiswa_id' => $mahasiswaId,
                    ],
                    [
                        'status' => $status,
                    ]
                );
            }
        });

        return back()->with('success', 'Data presensi berhasil disimpan.');
    }

    public function kunciPresensi(Pertemuan $pertemuan)
    {
        $this->ownedKelas((int) $pertemuan->kelas_id);

        if ($pertemuan->status_presensi === 'terkunci') {
            return back()->with('warning', 'Presensi sudah dalam keadaan terkunci.');
        }

        $pertemuan->update(['status_presensi' => 'terkunci']);

        return back()->with('success', 'Presensi berhasil dikunci.');
    }

    public function ajukanRevisi(Request $request, Pertemuan $pertemuan)
    {
        $this->ownedKelas((int) $pertemuan->kelas_id);

        if ($pertemuan->status_presensi !== 'terkunci') {
            return back()->with('warning', 'Pengajuan revisi hanya diperlukan saat presensi terkunci.');
        }

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:1000'],
        ]);

        $sudahPending = PengajuanRevisi::where('pertemuan_id', $pertemuan->id)
            ->where('status', 'pending')
            ->exists();

        if ($sudahPending) {
            return back()->with('warning', 'Masih ada pengajuan revisi berstatus pending untuk pertemuan ini.');
        }

        PengajuanRevisi::create([
            'pertemuan_id' => $pertemuan->id,
            'dosen_id'     => Auth::id(),
            'alasan'       => $validated['alasan'],
            'status'       => 'pending',
        ]);

        return back()->with('success', 'Pengajuan revisi dikirim ke Admin untuk divalidasi.');
    }
}
