<?php

namespace App\Http\Controllers;

use App\Models\BidangKeahlian;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\PengajuanRevisi;
use App\Models\Pertemuan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;


class AdminController extends Controller
{
    // Standar durasi 1 SKS = 50 menit (ubah angka ini jika aturan kampus berbeda)
    private const MENIT_PER_SKS = 50;

    private const HARI_KULIAH = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    private const SLOT_JAM_MULAI = [
        '07:30', '08:00', '09:30', '10:00', '10:30',
        '13:00', '13:30', '15:00', '15:30', '16:00',
    ];

    private function daftarBidangKeahlian(): array
    {
        return BidangKeahlian::orderBy('nama')->pluck('nama')->all();
    }

    private function pecahBidang(?string $raw): array
    {
        $bagian = preg_split('/[,;]+/', (string) $raw) ?: [];
        $hasil = [];
        $seen = [];

        foreach ($bagian as $item) {
            $bersih = trim((string) preg_replace('/\s+/', ' ', $item));
            if ($bersih === '') {
                continue;
            }
            $key = mb_strtolower($bersih);
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $hasil[] = $bersih;
            }
        }

        return $hasil;
    }

    private function normalisasiBidang(?string $raw): ?string
    {
        $daftar = $this->pecahBidang($raw);
        return !empty($daftar) ? implode(', ', $daftar) : null;
    }

    private function toMenit(string $jam): int
    {
        $bagian = explode(':', substr(trim($jam), 0, 5));
        return ((int) ($bagian[0] ?? 0) * 60) + (int) ($bagian[1] ?? 0);
    }

    private function formatMenitKeJam(int $totalMenit): string
    {
        return sprintf('%02d:%02d', intdiv($totalMenit, 60), $totalMenit % 60);
    }

    private function hitungJamBerakhir(string $jamMulai, int $sks): ?string
    {
        $akhir = $this->toMenit($jamMulai) + ($sks * self::MENIT_PER_SKS);
        if ($akhir >= 24 * 60) {
            return null;
        }
        return $this->formatMenitKeJam($akhir);
    }

    private function adaBentrokJadwal(
        string $tahunAjaran,
        string $hari,
        string $jamMulai,
        string $jamBerakhir,
        string $namaKelas,
        int $dosenId,
        ?int $ignoreKelasId = null,
        ?int $mataKuliahId = null
    ): ?string {
        $startBaru = $this->toMenit($jamMulai);
        $endBaru = $this->toMenit($jamBerakhir);
        $tahunNorm = trim($tahunAjaran);
        $kelasNorm = trim($namaKelas);

        $kelasLain = Kelas::with(['mataKuliah', 'dosen'])
            ->where('tahun_ajaran', $tahunNorm)
            ->where('hari', $hari)
            ->whereNotNull('jam_mulai')
            ->whereNotNull('jam_berakhir')
            ->when($ignoreKelasId, fn ($q) => $q->where('id', '!=', $ignoreKelasId))
            ->get();

        foreach ($kelasLain as $kls) {
            $startAda = $this->toMenit($kls->jam_mulai);
            $endAda = $this->toMenit($kls->jam_berakhir);
            $tumpangTindih = ($startBaru < $endAda) && ($endBaru > $startAda);

            if (!$tumpangTindih) {
                continue;
            }

            $rentangAda = substr($kls->jam_mulai, 0, 5) . '–' . substr($kls->jam_berakhir, 0, 5);
            $namaMkAda = $kls->mataKuliah->nama_mk ?? 'Mata Kuliah';

            if (strcasecmp(trim($kls->nama_kelas), $kelasNorm) === 0) {
                return "Jadwal bentrok untuk Kelas {$kelasNorm} pada hari {$hari} dengan {$namaMkAda} ({$rentangAda}).";
            }

            if ((int) $kls->dosen_id === $dosenId) {
                $bedaMk = $mataKuliahId !== null && (int) $kls->mata_kuliah_id !== $mataKuliahId;
                $label = $bedaMk ? 'Bentrok Dosen (Mata Kuliah Berbeda)' : 'Bentrok Dosen';
                $namaDosen = $kls->dosen->name ?? 'Dosen';

                return "{$label}: {$namaDosen} sudah mengajar {$namaMkAda} di Kelas {$kls->nama_kelas} pada hari {$hari} ({$rentangAda}).";
            }
        }

        return null;
    }

    private function cariKandidatDosenSesuai(MataKuliah $mk)
    {
        $semuaDosen = User::where('role', 'dosen')
            ->withCount('kelasDiampu')
            ->orderBy('kelas_diampu_count')
            ->orderBy('name')
            ->get();

        $targetList = array_map('mb_strtolower', $this->pecahBidang($mk->bidang_keahlian));
        if (!empty($targetList)) {
            $cocokPersis = $semuaDosen->filter(function ($d) use ($targetList) {
                $bidangList = array_map('mb_strtolower', $this->pecahBidang($d->bidang_keahlian));
                foreach ($bidangList as $bd) {
                    foreach ($targetList as $target) {
                        if ($bd === $target || str_contains($bd, $target) || str_contains($target, $bd)) {
                            return true;
                        }
                    }
                }
                return false;
            })->values();

            if ($cocokPersis->isNotEmpty()) {
                return $cocokPersis;
            }
        }

        // Fallback kemiripan kata kunci dari nama mata kuliah jika bidang_keahlian belum diisi
        $stopWords = ['dasar', 'lanjut', 'lanjutan', 'pengantar', 'praktikum', 'teori', 'ilmu', 'sistem', 'mata', 'kuliah', 'aplikasi', 'dan'];
        $sumberKata = mb_strtolower(trim($mk->nama_mk . ' ' . ($mk->bidang_keahlian ?? '')));
        $hasilSplit = preg_split('/[\s,&\-\/]+/', $sumberKata) ?: [];
        $kataKunci = array_filter(
            $hasilSplit,
            fn ($w) => mb_strlen($w) >= 4 && !in_array($w, $stopWords, true)
        );

        if (!empty($kataKunci)) {
            $cocokKata = $semuaDosen->filter(function ($d) use ($kataKunci) {
                $bidangList = array_map('mb_strtolower', $this->pecahBidang($d->bidang_keahlian));
                if (empty($bidangList)) {
                    return false;
                }
                foreach ($bidangList as $bd) {
                    foreach ($kataKunci as $kata) {
                        if (str_contains($bd, $kata)) {
                            return true;
                        }
                    }
                }
                return false;
            })->values();

            if ($cocokKata->isNotEmpty()) {
                return $cocokKata;
            }
        }

        return collect();
    }

    private function cariSlotBebasBentrok(
        string $tahunAjaran,
        string $namaKelas,
        int $dosenId,
        int $sks,
        ?int $ignoreKelasId = null,
        ?int $mataKuliahId = null
    ): ?array {
        $durasi = $sks * self::MENIT_PER_SKS;
        $batasAkhirKampus = $this->toMenit('18:00');

        foreach (self::HARI_KULIAH as $hari) {
            foreach (self::SLOT_JAM_MULAI as $jamMulai) {
                $startM = $this->toMenit($jamMulai);
                $endM = $startM + $durasi;

                if ($endM > $batasAkhirKampus) {
                    continue;
                }

                // Hindari jam istirahat siang (Jumat: 11:30-13:30, selain Jumat: 12:00-13:00)
                if ($hari === 'Jumat') {
                    if ($startM < $this->toMenit('13:30') && $endM > $this->toMenit('11:30')) {
                        continue;
                    }
                } else {
                    if ($startM < $this->toMenit('13:00') && $endM > $this->toMenit('12:00')) {
                        continue;
                    }
                }

                $jamBerakhir = $this->formatMenitKeJam($endM);
                $bentrok = $this->adaBentrokJadwal(
                    $tahunAjaran,
                    $hari,
                    $jamMulai,
                    $jamBerakhir,
                    $namaKelas,
                    $dosenId,
                    $ignoreKelasId,
                    $mataKuliahId
                );

                if ($bentrok === null) {
                    return [
                        'hari' => $hari,
                        'jam_mulai' => $jamMulai,
                        'jam_berakhir' => $jamBerakhir,
                    ];
                }
            }
        }

        return null;
    }

    // ==================== MASTER BIDANG KEAHLIAN ====================

    public function storeBidang(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
        ]);

        $nama = trim((string) preg_replace('/\s+/', ' ', $validated['nama']));

        if (BidangKeahlian::whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])->exists()) {
            return back()->withErrors(['nama' => "Bidang keahlian \"{$nama}\" sudah ada."]);
        }

        BidangKeahlian::create(['nama' => $nama]);

        return back()->with('success', "Bidang keahlian \"{$nama}\" berhasil ditambahkan.");
    }

        public function destroyBidang(int|string $id)
    {
        $bidang = BidangKeahlian::findOrFail($id);
        $nama = $bidang->nama;
        $target = mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $nama)));
        $dosenTerdampak = 0;

        DB::transaction(function () use ($bidang, $target, &$dosenTerdampak) {
            $bidang->delete();

            $daftarDosen = User::where('role', 'dosen')
                ->whereNotNull('bidang_keahlian')
                ->where('bidang_keahlian', '!=', '')
                ->get(['id', 'bidang_keahlian']);

            foreach ($daftarDosen as $dosen) {
                $semua = $this->pecahBidang($dosen->bidang_keahlian);
                $sisa = array_values(array_filter(
                    $semua,
                    fn (string $item) => mb_strtolower($item) !== $target
                ));

                if (count($sisa) !== count($semua)) {
                    $dosen->update([
                        'bidang_keahlian' => !empty($sisa) ? implode(', ', $sisa) : null,
                    ]);
                    $dosenTerdampak++;
                }
            }
        });

        $pesan = "Bidang keahlian \"{$nama}\" berhasil dihapus dari daftar master";
        if ($dosenTerdampak > 0) {
            $pesan .= " dan dilepas dari {$dosenTerdampak} dosen";
        }

        return back()->with('success', $pesan . '.');
    }


    // ==================== MANAJEMEN DOSEN (+ BIDANG KEAHLIAN & CSV) ====================

    public function dosen(Request $request)
    {
        $search = $request->query('q');

        $dosenList = User::where('role', 'dosen')
            ->withCount('kelasDiampu')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nomor_induk', 'like', "%{$search}%")
                      ->orWhere('name', 'like', "%{$search}%")
                      ->orWhere('prodi', 'like', "%{$search}%")
                      ->orWhere('bidang_keahlian', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $masterBidangList = BidangKeahlian::orderBy('nama')->get();
        $daftarBidangKeahlian = $masterBidangList->pluck('nama')->all();

        $semuaMk = MataKuliah::orderBy('semester')->orderBy('kode_mk')->get();
        $bidangGroupedByProdi = [];
        $bidangBelumTerhubung = collect();

        foreach ($masterBidangList as $bidang) {
            $target = mb_strtolower(trim($bidang->nama));
            $cocokMk = $semuaMk->filter(function ($mk) use ($target) {
                $daftar = array_map('mb_strtolower', $this->pecahBidang($mk->bidang_keahlian));
                return in_array($target, $daftar, true);
            });

            if ($cocokMk->isEmpty()) {
                $bidangBelumTerhubung->push($bidang);
                continue;
            }

            foreach ($cocokMk as $mk) {
                $prodiList = $this->pecahBidang($mk->prodi ?? null);
                if (empty($prodiList)) {
                    $prodiList = ['Prodi Belum Diatur'];
                }

                $semesterLabel = $mk->semester ? 'Semester ' . $mk->semester : 'Semester Belum Diatur';

                foreach ($prodiList as $prodiNama) {
                    if (!isset($bidangGroupedByProdi[$prodiNama][$semesterLabel][$bidang->id])) {
                        $bidangGroupedByProdi[$prodiNama][$semesterLabel][$bidang->id] = [
                            'bidang' => $bidang,
                            'mk_list' => [],
                        ];
                    }

                    if (!in_array($mk->kode_mk, $bidangGroupedByProdi[$prodiNama][$semesterLabel][$bidang->id]['mk_list'], true)) {
                        $bidangGroupedByProdi[$prodiNama][$semesterLabel][$bidang->id]['mk_list'][] = $mk->kode_mk;
                    }
                }
            }
        }

        uksort($bidangGroupedByProdi, function ($a, $b) {
            if ($a === 'Prodi Belum Diatur') return 1;
            if ($b === 'Prodi Belum Diatur') return -1;
            return strcasecmp($a, $b);
        });

        foreach ($bidangGroupedByProdi as &$semesterGroups) {
            uksort($semesterGroups, function ($a, $b) {
                $numA = (int) preg_replace('/\D+/', '', $a);
                $numB = (int) preg_replace('/\D+/', '', $b);
                return ($numA ?: 99) <=> ($numB ?: 99);
            });
        }
        unset($semesterGroups);

        return view('admin.dosen', compact(
            'dosenList',
            'search',
            'daftarBidangKeahlian',
            'masterBidangList',
            'bidangGroupedByProdi',
            'bidangBelumTerhubung'
        ));


        return view('admin.dosen', compact('dosenList', 'search', 'daftarBidangKeahlian', 'masterBidangList'));
    }

    public function storeDosen(Request $request)
    {
        $validated = $request->validate([
            'nomor_induk' => ['required', 'string', 'max:50', 'unique:users,nomor_induk'],
            'name' => ['required', 'string', 'max:255'],
            'prodi' => ['required', 'string', 'max:150'],
            'bidang_keahlian' => ['nullable', 'string', 'max:500'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
        ], [
            'nomor_induk.unique' => 'NIDN sudah terdaftar.',
            'email.unique' => 'Email sudah terdaftar.',
        ]);

        User::create([
            'nomor_induk' => trim($validated['nomor_induk']),
            'name' => trim($validated['name']),
            'prodi' => trim($validated['prodi']),
            'bidang_keahlian' => $this->normalisasiBidang($validated['bidang_keahlian'] ?? null),
            'email' => trim((string) ($validated['email'] ?? '')) ?: null,
            'password' => Hash::make('dosen123'),
            'role' => 'dosen',
            'must_change_password' => true,
        ]);

        return back()->with('success', 'Akun dosen baru berhasil ditambahkan.');
    }

    public function updateDosen(Request $request, int|string $id)
    {
        $dosen = User::where('role', 'dosen')->findOrFail($id);

        $validated = $request->validate([
            'nomor_induk' => ['required', 'string', 'max:50', Rule::unique('users', 'nomor_induk')->ignore($dosen->id)],
            'name' => ['required', 'string', 'max:255'],
            'prodi' => ['required', 'string', 'max:150'],
            'bidang_keahlian' => ['nullable', 'string', 'max:500'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($dosen->id)],
        ]);

        $dataUpdate = [
            'nomor_induk' => trim($validated['nomor_induk']),
            'name' => trim($validated['name']),
            'prodi' => trim($validated['prodi']),
            'bidang_keahlian' => $this->normalisasiBidang($validated['bidang_keahlian'] ?? null),
            'email' => trim((string) ($validated['email'] ?? '')) ?: null,
        ];

        if ($request->boolean('reset_password')) {
            $dataUpdate['password'] = Hash::make('dosen123');
            $dataUpdate['must_change_password'] = true;
        }

        $dosen->update($dataUpdate);

        return back()->with('success', "Data dosen {$dosen->name} berhasil diperbarui.");
    }

    public function downloadTemplateDosen()
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['nidn', 'nama_lengkap', 'prodi', 'bidang_keahlian', 'email']);
            fputcsv($handle, ['0015099203', 'Rina Wijaya, M.Kom.', 'Teknik Informatika', 'Pemrograman & Pengembangan Web, Basis Data & Sistem Informasi', 'rina.dosen@kampus.ac.id']);
            fputcsv($handle, ['0018118904', 'Hendri Saputra, S.T., M.T.', 'Sistem Informasi', 'Basis Data & Sistem Informasi', '']);
            fclose($handle);
        }, 'template_import_dosen.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function importDosen(Request $request)
    {
        $request->validate([
            'file_csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'file_csv.required' => 'Pilih file CSV terlebih dahulu.',
            'file_csv.mimes' => 'Format file harus berupa .csv.',
            'file_csv.max' => 'Ukuran file maksimal 2 MB.',
        ]);

        $handle = fopen($request->file('file_csv')->getRealPath(), 'r');
        $firstLine = fgets($handle);

        if ($firstLine === false) {
            fclose($handle);
            return back()->withErrors(['file_csv' => 'File CSV yang diunggah kosong.']);
        }

        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $header = fgetcsv($handle, 0, $delimiter);
        if (!$header || count($header) < 3) {
            fclose($handle);
            return back()->withErrors(['file_csv' => 'Format kolom CSV tidak sesuai template.']);
        }

        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        $kolom = array_map(fn ($h) => strtolower(trim($h)), $header);

        if ($kolom[0] !== 'nidn' || $kolom[1] !== 'nama_lengkap' || $kolom[2] !== 'prodi') {
            fclose($handle);
            return back()->withErrors(['file_csv' => 'Header CSV wajib diawali: nidn, nama_lengkap, prodi, bidang_keahlian, email.']);
        }

        $punyaKolomBidang = isset($kolom[3]) && $kolom[3] === 'bidang_keahlian';

        $defaultPassword = Hash::make('dosen123');
        $berhasil = 0;
        $dilewati = 0;
        $gagal = 0;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count(array_filter($row, fn ($val) => trim((string) $val) !== '')) === 0) {
                continue;
            }

            $nidn = trim($row[0] ?? '');
            $nama = trim($row[1] ?? '');
            $prodi = trim($row[2] ?? '');

            if ($punyaKolomBidang) {
                $bidang = $this->normalisasiBidang($row[3] ?? null);
                $email = trim($row[4] ?? '') ?: null;
            } else {
                $bidang = null;
                $email = trim($row[3] ?? '') ?: null;
            }

            if ($nidn === '' || $nama === '' || $prodi === '') {
                $gagal++;
                continue;
            }

            $sudahAda = User::where('nomor_induk', $nidn)
                ->when($email, fn ($q) => $q->orWhere('email', $email))
                ->exists();

            if ($sudahAda) {
                $dilewati++;
                continue;
            }

            User::create([
                'nomor_induk' => $nidn,
                'name' => $nama,
                'prodi' => $prodi,
                'bidang_keahlian' => $bidang,
                'email' => $email,
                'password' => $defaultPassword,
                'role' => 'dosen',
                'must_change_password' => true,
            ]);

            $berhasil++;
        }

        fclose($handle);

        $ringkasan = "Import selesai: {$berhasil} akun dosen berhasil dibuat";
        if ($dilewati > 0) {
            $ringkasan .= ", {$dilewati} dilewati (NIDN/email sudah ada)";
        }
        if ($gagal > 0) {
            $ringkasan .= ", {$gagal} baris tidak lengkap";
        }

        return back()->with('success', $ringkasan . '.');
    }

    // ==================== DATA MASTER MATA KULIAH (+ BIDANG KEAHLIAN) ====================

    public function mataKuliah(Request $request)
    {
        $search = $request->query('q');
        $tanggal = $request->query('tanggal');

        $mataKuliahList = MataKuliah::withCount('kelas')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('kode_mk', 'like', "%{$search}%")
                      ->orWhere('nama_mk', 'like', "%{$search}%")
                      ->orWhere('bidang_keahlian', 'like', "%{$search}%")
                      ->orWhere('semester', 'like', "%{$search}%");
                });
            })
            ->when($tanggal, fn ($query, $tanggal) => $query->whereDate('created_at', $tanggal))
            ->latest()
            ->orderBy('kode_mk')
            ->paginate(10)
            ->withQueryString();

        $daftarBidangKeahlian = $this->daftarBidangKeahlian();

        return view('admin.akademik.mata-kuliah', compact('mataKuliahList', 'search', 'tanggal', 'daftarBidangKeahlian'));
    }

    public function storeMataKuliah(Request $request)
    {
        $validated = $request->validate([
            'kode_mk' => ['required', 'string', 'max:20', 'unique:mata_kuliah,kode_mk'],
            'nama_mk' => ['required', 'string', 'max:255'],
            'bidang_keahlian' => ['nullable', 'string', 'max:150'],
            'sks' => ['required', 'integer', 'min:1', 'max:6'],
            'semester' => ['required', 'integer', 'min:1', 'max:8'],
        ], [
            'kode_mk.unique' => 'Kode mata kuliah sudah digunakan.',
        ]);

        $validated['bidang_keahlian'] = trim((string) ($validated['bidang_keahlian'] ?? '')) ?: null;

        MataKuliah::create($validated);

        return back()->with('success', 'Mata kuliah baru berhasil ditambahkan.');
    }

    public function updateMataKuliah(Request $request, int|string $id)
    {
        $mk = MataKuliah::findOrFail($id);

        $validated = $request->validate([
            'kode_mk' => ['required', 'string', 'max:20', Rule::unique('mata_kuliah', 'kode_mk')->ignore($mk->id)],
            'nama_mk' => ['required', 'string', 'max:255'],
            'bidang_keahlian' => ['nullable', 'string', 'max:150'],
            'sks' => ['required', 'integer', 'min:1', 'max:6'],
            'semester' => ['required', 'integer', 'min:1', 'max:8'],
        ]);

        $validated['bidang_keahlian'] = trim((string) ($validated['bidang_keahlian'] ?? '')) ?: null;

        $mk->update($validated);

        return back()->with('success', "Mata kuliah {$mk->nama_mk} berhasil diperbarui.");
    }

    // ==================== MANAJEMEN KELAS (SERENTAK, AUTO DOSEN & ANTI BENTROK) ====================

    public function kelas(Request $request)
    {
        $search = $request->query('q');
        $filterKelas = $request->query('nama_kelas');
        $filterStatus = $request->query('status');

        $baseQuery = Kelas::with(['mataKuliah', 'dosen'])
            ->withCount('mahasiswa')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_kelas', 'like', "%{$search}%")
                      ->orWhere('kode_gabung', 'like', "%{$search}%")
                      ->orWhere('tahun_ajaran', 'like', "%{$search}%")
                      ->orWhere('hari', 'like', "%{$search}%")
                      ->orWhereHas('mataKuliah', fn ($mk) => $mk->where('nama_mk', 'like', "%{$search}%")
                          ->orWhere('kode_mk', 'like', "%{$search}%")
                          ->orWhere('bidang_keahlian', 'like', "%{$search}%"))
                      ->orWhereHas('dosen', fn ($d) => $d->where('name', 'like', "%{$search}%")
                          ->orWhere('nomor_induk', 'like', "%{$search}%")
                          ->orWhere('bidang_keahlian', 'like', "%{$search}%"));
                });
            })
            ->when($filterKelas, fn ($query, $nama) => $query->where('nama_kelas', $nama))
            ->when($filterStatus === 'dibuka', fn ($query) => $query->where('dibuka_untuk_mahasiswa', true))
            ->when($filterStatus === 'ditutup', fn ($query) => $query->where('dibuka_untuk_mahasiswa', false))
            ->orderBy('nama_kelas')
            ->latest();

        $allKelasList = (clone $baseQuery)->get();
        $kelasList = $baseQuery->paginate(10)->withQueryString();

        $daftarNamaKelas = Kelas::select('nama_kelas')->distinct()->orderBy('nama_kelas')->pluck('nama_kelas');
        $daftarTahunAjaran = Kelas::select('tahun_ajaran')->whereNotNull('tahun_ajaran')->distinct()->orderByDesc('tahun_ajaran')->pluck('tahun_ajaran');

        $mataKuliahList = MataKuliah::orderBy('semester')->orderBy('kode_mk')->get();
        $dosenList = User::where('role', 'dosen')->withCount('kelasDiampu')->orderBy('kelas_diampu_count')->orderBy('name')->get();

        // Data ringkas untuk sinkronisasi otomatis dosen & deteksi jadwal bentrok di sisi browser
        $dosenJson = $dosenList->map(fn ($d) => [
            'id' => (int) $d->id,
            'name' => $d->name,
            'nidn' => $d->nomor_induk,
            'bidang_keahlian' => (string) ($d->bidang_keahlian ?? ''),
            'beban_kelas' => (int) $d->kelas_diampu_count,
        ])->values();

        $jadwalTerpakaiJson = Kelas::with('mataKuliah:id,nama_mk', 'dosen:id,name')
            ->whereNotNull('hari')
            ->whereNotNull('jam_mulai')
            ->whereNotNull('jam_berakhir')
            ->get()
            ->map(fn ($k) => [
                'id' => (int) $k->id,
                'nama_kelas' => $k->nama_kelas,
                'tahun_ajaran' => (string) $k->tahun_ajaran,
                'dosen_id' => (int) $k->dosen_id,
                'dosen_nama' => $k->dosen->name ?? '',
                'nama_mk' => $k->mataKuliah->nama_mk ?? '',
                'hari' => $k->hari,
                'jam_mulai' => substr($k->jam_mulai, 0, 5),
                'jam_berakhir' => substr($k->jam_berakhir, 0, 5),
            ])->values();

        $ringkasanStatus = [
            'total' => Kelas::count(),
            'dibuka' => Kelas::where('dibuka_untuk_mahasiswa', true)->count(),
            'ditutup' => Kelas::where('dibuka_untuk_mahasiswa', false)->count(),
        ];

        $hariKuliah = self::HARI_KULIAH;
        $menitPerSks = self::MENIT_PER_SKS;
        $slotJamMulai = self::SLOT_JAM_MULAI;

        return view('admin.akademik.kelas', compact(
            'kelasList',
            'allKelasList',
            'daftarNamaKelas',
            'daftarTahunAjaran',
            'mataKuliahList',
            'dosenList',
            'dosenJson',
            'jadwalTerpakaiJson',
            'ringkasanStatus',
            'hariKuliah',
            'menitPerSks',
            'slotJamMulai',
            'search',
            'filterKelas',
            'filterStatus'
        ));
    }

    public function toggleSemuaKelas(Request $request)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:0,1'],
            'tahun_ajaran' => ['nullable', 'string', 'max:50'],
        ]);

        $statusBaru = $validated['status'] === '1';
        $tahunAjaran = trim((string) ($validated['tahun_ajaran'] ?? ''));

        $jumlah = Kelas::query()
            ->when($tahunAjaran !== '', fn ($q) => $q->where('tahun_ajaran', $tahunAjaran))
            ->update(['dibuka_untuk_mahasiswa' => $statusBaru]);

        if ($jumlah === 0) {
            return back()->with('warning', 'Tidak ada kelas yang ditemukan untuk diperbarui.');
        }

        $aksiTeks = $statusBaru ? 'dibuka' : 'ditutup';
        $labelTahun = $tahunAjaran !== '' ? " untuk tahun ajaran {$tahunAjaran}" : ' (seluruh tahun ajaran)';

        return back()->with('success', "Status pemilihan untuk {$jumlah} kelas berhasil {$aksiTeks} secara serentak{$labelTahun}.");
    }

    public function storeKelas(Request $request)
    {
        $request->validate([
            'mata_kuliah_id' => ['required', 'exists:mata_kuliah,id'],
            'nama_kelas_pilih' => ['required', 'string', 'max:50'],
            'nama_kelas_baru' => ['nullable', 'string', 'max:50'],
            'tahun_ajaran' => ['required', 'string', 'max:50'],
            'dosen_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'dosen')],
            'hari' => ['nullable', Rule::in(self::HARI_KULIAH)],
            'jam_mulai' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'maks_mahasiswa' => ['required', 'integer', 'min:1', 'max:500'],
            'dibuka_untuk_mahasiswa' => ['required', 'boolean'],
        ], [
            'dosen_id.exists' => 'Dosen pengampu yang dipilih tidak valid.',
            'tahun_ajaran.required' => 'Tahun ajaran wajib diisi.',
            'jam_mulai.regex' => 'Format jam mulai harus HH:MM (contoh: 08:00).',
            'maks_mahasiswa.min' => 'Kuota minimum kelas adalah 1 mahasiswa.',
        ]);

        $mk = MataKuliah::findOrFail($request->mata_kuliah_id);

        $namaKelas = $request->nama_kelas_pilih === '__baru__'
            ? trim((string) $request->nama_kelas_baru)
            : trim((string) $request->nama_kelas_pilih);

        $tahunAjaran = trim((string) $request->tahun_ajaran);

        if ($namaKelas === '') {
            return back()->withInput()->withErrors([
                'nama_kelas_baru' => 'Nama kelas baru wajib diisi.',
            ]);
        }

        $sudahAda = Kelas::where('mata_kuliah_id', $mk->id)
            ->where('nama_kelas', $namaKelas)
            ->where('tahun_ajaran', $tahunAjaran)
            ->exists();

        if ($sudahAda) {
            return back()->withInput()->withErrors([
                'nama_kelas_pilih' => "Kelas {$namaKelas} untuk mata kuliah {$mk->nama_mk} pada tahun ajaran {$tahunAjaran} sudah tersedia.",
            ]);
        }

        // Pilih dosen otomatis berdasarkan bidang keahlian jika dikosongkan
        $dosenId = $request->filled('dosen_id') ? (int) $request->dosen_id : null;
        if (!$dosenId) {
            $kandidat = $this->cariKandidatDosenSesuai($mk);
            if ($kandidat->isEmpty()) {
                return back()->withInput()->withErrors([
                    'dosen_id' => 'Belum ada dosen dengan bidang keahlian yang sinkron dengan mata kuliah ini. Pilih dosen secara manual atau lengkapi bidang keahlian dosen.',
                ]);
            }
            $dosenId = (int) $kandidat->first()->id;
        }

        // Tentukan jadwal (otomatis cari slot bebas bentrok jika hari/jam_mulai kosong)
        $hari = $request->filled('hari') ? $request->hari : null;
        $jamMulai = $request->filled('jam_mulai') ? substr($request->jam_mulai, 0, 5) : null;

        if (!$hari || !$jamMulai) {
            $slot = $this->cariSlotBebasBentrok($tahunAjaran, $namaKelas, $dosenId, (int) $mk->sks, null, (int) $mk->id);
            if (!$slot) {
                return back()->withInput()->withErrors([
                    'hari' => 'Tidak ditemukan slot jadwal kosong bebas bentrok pada jam kuliah normal. Silakan atur hari dan jam secara manual.',
                ]);
            }
            $hari = $slot['hari'];
            $jamMulai = $slot['jam_mulai'];
            $jamBerakhir = $slot['jam_berakhir'];
        } else {
            $jamBerakhir = $this->hitungJamBerakhir($jamMulai, (int) $mk->sks);
            if (!$jamBerakhir) {
                return back()->withInput()->withErrors([
                    'jam_mulai' => 'Jam berakhir melewati pukul 23:59.',
                ]);
            }
        }

        $bentrok = $this->adaBentrokJadwal($tahunAjaran, $hari, $jamMulai, $jamBerakhir, $namaKelas, $dosenId, null, (int) $mk->id);
        if ($bentrok !== null) {
            return back()->withInput()->withErrors(['jam_mulai' => $bentrok]);
        }

        do {
            $kodeGabung = strtoupper(Str::random(6));
        } while (Kelas::where('kode_gabung', $kodeGabung)->exists());

        $dosen = User::findOrFail($dosenId);

        Kelas::create([
            'mata_kuliah_id' => $mk->id,
            'dosen_id' => $dosenId,
            'nama_kelas' => $namaKelas,
            'kode_gabung' => $kodeGabung,
            'tahun_ajaran' => $tahunAjaran,
            'hari' => $hari,
            'jam_mulai' => $jamMulai,
            'jam_berakhir' => $jamBerakhir,
            'maks_mahasiswa' => $request->maks_mahasiswa,
            'dibuka_untuk_mahasiswa' => $request->boolean('dibuka_untuk_mahasiswa'),
        ]);

        return back()->with(
            'success',
            "Kelas {$namaKelas} ({$mk->nama_mk}) berhasil dibuka! Dosen: {$dosen->name}, Jadwal: {$hari} {$jamMulai}–{$jamBerakhir}, Kode: {$kodeGabung}."
        );
    }

    public function updateKelas(Request $request, int|string $id)
    {
        $kelas = Kelas::withCount('mahasiswa')->findOrFail($id);

        $validated = $request->validate([
            'mata_kuliah_id' => ['required', 'exists:mata_kuliah,id'],
            'nama_kelas' => ['required', 'string', 'max:50'],
            'tahun_ajaran' => ['required', 'string', 'max:50'],
            'dosen_id' => ['required', Rule::exists('users', 'id')->where('role', 'dosen')],
            'hari' => ['required', Rule::in(self::HARI_KULIAH)],
            'jam_mulai' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'maks_mahasiswa' => ['required', 'integer', 'min:1', 'max:500'],
            'dibuka_untuk_mahasiswa' => ['required', 'boolean'],
        ], [
            'hari.required' => 'Hari pelaksanaan kelas wajib dipilih.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
        ]);

        $mk = MataKuliah::findOrFail($validated['mata_kuliah_id']);
        $namaKelas = trim($validated['nama_kelas']);
        $tahunAjaran = trim($validated['tahun_ajaran']);
        $dosenId = (int) $validated['dosen_id'];
        $jamMulai = substr($validated['jam_mulai'], 0, 5);
        $jamBerakhir = $this->hitungJamBerakhir($jamMulai, (int) $mk->sks);

        if (!$jamBerakhir) {
            return back()->withErrors(['jam_mulai' => 'Jam berakhir melewati pukul 23:59.']);
        }

        $duplikat = Kelas::where('mata_kuliah_id', $mk->id)
            ->where('nama_kelas', $namaKelas)
            ->where('tahun_ajaran', $tahunAjaran)
            ->where('id', '!=', $kelas->id)
            ->exists();

        if ($duplikat) {
            return back()->withErrors([
                'nama_kelas' => "Kelas {$namaKelas} untuk mata kuliah tersebut pada tahun ajaran {$tahunAjaran} sudah digunakan.",
            ]);
        }

        if ($validated['maks_mahasiswa'] < $kelas->mahasiswa_count) {
            return back()->withErrors([
                'maks_mahasiswa' => "Maksimum kuota tidak boleh kurang dari jumlah mahasiswa yang sudah terdaftar ({$kelas->mahasiswa_count} mahasiswa).",
            ]);
        }

        $bentrok = $this->adaBentrokJadwal(
            $tahunAjaran,
            $validated['hari'],
            $jamMulai,
            $jamBerakhir,
            $namaKelas,
            $dosenId,
            $kelas->id,
            (int) $mk->id
        );

        if ($bentrok !== null) {
            return back()->withErrors(['jam_mulai' => $bentrok]);
        }

        $kelas->update([
            'mata_kuliah_id' => $mk->id,
            'dosen_id' => $dosenId,
            'nama_kelas' => $namaKelas,
            'tahun_ajaran' => $tahunAjaran,
            'hari' => $validated['hari'],
            'jam_mulai' => $jamMulai,
            'jam_berakhir' => $jamBerakhir,
            'maks_mahasiswa' => $validated['maks_mahasiswa'],
            'dibuka_untuk_mahasiswa' => $request->boolean('dibuka_untuk_mahasiswa'),
        ]);

        return back()->with('success', "Data kelas {$namaKelas} ({$validated['hari']}, {$jamMulai}–{$jamBerakhir}) berhasil diperbarui.");
    }

    // Halaman 4: Dashboard Admin
    public function dashboard()
    {
        $totalMahasiswa = User::where('role', 'mahasiswa')->count();
        $totalDosen = User::where('role', 'dosen')->count();
        $totalMatkul = MataKuliah::count();
        $totalKelas = Kelas::count();

        $revisiPending = PengajuanRevisi::with(['dosen', 'pertemuan.kelas.mataKuliah'])
            ->where('status', 'pending')
            ->latest()
            ->get();

        $pertemuanTerbaru = Pertemuan::with(['kelas.mataKuliah', 'kelas.dosen'])
            ->withCount('presensi')
            ->latest('tanggal')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalMahasiswa',
            'totalDosen',
            'totalMatkul',
            'totalKelas',
            'revisiPending',
            'pertemuanTerbaru'
        ));
    }

    // ==================== MANAJEMEN MAHASISWA (+ CSV & PAGINATION) ====================

    public function mahasiswa(Request $request)
    {
        $search = $request->query('q');

        $mahasiswaList = User::where('role', 'mahasiswa')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nomor_induk', 'like', "%{$search}%")
                      ->orWhere('name', 'like', "%{$search}%")
                      ->orWhere('prodi', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.mahasiswa', compact('mahasiswaList', 'search'));
    }

    public function storeMahasiswa(Request $request)
    {
        $validated = $request->validate([
            'nomor_induk' => ['required', 'string', 'max:50', 'unique:users,nomor_induk'],
            'name' => ['required', 'string', 'max:255'],
            'prodi' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
        ], [
            'nomor_induk.unique' => 'NIM sudah terdaftar.',
            'email.unique' => 'Email sudah terdaftar.',
        ]);

        User::create([
            'nomor_induk' => trim($validated['nomor_induk']),
            'name' => trim($validated['name']),
            'prodi' => trim($validated['prodi']),
            'email' => trim((string) ($validated['email'] ?? '')) ?: null,
            'password' => Hash::make('mhs123'),
            'role' => 'mahasiswa',
            'must_change_password' => true,
        ]);

        return back()->with('success', 'Akun mahasiswa baru berhasil ditambahkan.');
    }

    public function downloadTemplateMahasiswa()
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['nim', 'nama_lengkap', 'prodi', 'email']);
            fputcsv($handle, ['202501010', 'Rizky Ramadhan', 'Sistem Informasi', 'rizky@kampus.ac.id']);
            fputcsv($handle, ['202501011', 'Salsa Azzahra', 'Teknik Informatika', '']);
            fclose($handle);
        }, 'template_import_mahasiswa.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function importMahasiswa(Request $request)
    {
        $request->validate([
            'file_csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'file_csv.required' => 'Pilih file CSV terlebih dahulu.',
            'file_csv.mimes' => 'Format file harus berupa .csv.',
            'file_csv.max' => 'Ukuran file maksimal 2 MB.',
        ]);

        $handle = fopen($request->file('file_csv')->getRealPath(), 'r');
        $firstLine = fgets($handle);

        if ($firstLine === false) {
            fclose($handle);
            return back()->withErrors(['file_csv' => 'File CSV yang diunggah kosong.']);
        }

        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $header = fgetcsv($handle, 0, $delimiter);
        if (!$header || count($header) < 3) {
            fclose($handle);
            return back()->withErrors(['file_csv' => 'Format kolom CSV tidak sesuai template (minimal: nim, nama_lengkap, prodi).']);
        }

        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        $kolom = array_map(fn ($h) => strtolower(trim($h)), $header);

        if ($kolom[0] !== 'nim' || $kolom[1] !== 'nama_lengkap' || $kolom[2] !== 'prodi') {
            fclose($handle);
            return back()->withErrors(['file_csv' => 'Header CSV wajib berurutan: nim, nama_lengkap, prodi, email.']);
        }

        $defaultPassword = Hash::make('mhs123');
        $berhasil = 0;
        $dilewati = 0;
        $gagal = 0;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count(array_filter($row, fn ($val) => trim((string) $val) !== '')) === 0) {
                continue;
            }

            $nim = trim($row[0] ?? '');
            $nama = trim($row[1] ?? '');
            $prodi = trim($row[2] ?? '');
            $email = trim($row[3] ?? '') ?: null;

            if ($nim === '' || $nama === '' || $prodi === '') {
                $gagal++;
                continue;
            }

            $sudahAda = User::where('nomor_induk', $nim)
                ->when($email, fn ($q) => $q->orWhere('email', $email))
                ->exists();

            if ($sudahAda) {
                $dilewati++;
                continue;
            }

            User::create([
                'nomor_induk' => $nim,
                'name' => $nama,
                'prodi' => $prodi,
                'email' => $email,
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'must_change_password' => true,
            ]);

            $berhasil++;
        }

        fclose($handle);

        $ringkasan = "Import selesai: {$berhasil} akun mahasiswa berhasil dibuat";
        if ($dilewati > 0) {
            $ringkasan .= ", {$dilewati} dilewati (NIM/email sudah ada)";
        }
        if ($gagal > 0) {
            $ringkasan .= ", {$gagal} baris tidak lengkap";
        }

        return back()->with('success', $ringkasan . '.');
    }

    public function updateMahasiswa(Request $request, int|string $id)
    {
        $mahasiswa = User::where('role', 'mahasiswa')->findOrFail($id);

        $validated = $request->validate([
            'nomor_induk' => ['required', 'string', 'max:50', Rule::unique('users', 'nomor_induk')->ignore($mahasiswa->id)],
            'name' => ['required', 'string', 'max:255'],
            'prodi' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($mahasiswa->id)],
        ]);

        $dataUpdate = [
            'nomor_induk' => trim($validated['nomor_induk']),
            'name' => trim($validated['name']),
            'prodi' => trim($validated['prodi']),
            'email' => trim((string) ($validated['email'] ?? '')) ?: null,
        ];

        if ($request->boolean('reset_password')) {
            $dataUpdate['password'] = Hash::make('mhs123');
            $dataUpdate['must_change_password'] = true;
        }

        $mahasiswa->update($dataUpdate);

        return back()->with('success', "Data mahasiswa {$mahasiswa->name} berhasil diperbarui.");
    }

    // ==================== HAPUS DATA (MAHASISWA, DOSEN, MK, KELAS) ====================

    public function destroyMahasiswa(int|string $id)
    {
        $mahasiswa = User::where('role', 'mahasiswa')->findOrFail($id);
        $nama = $mahasiswa->name;
        $mahasiswa->delete();

        return back()->with('success', "Data mahasiswa {$nama} berhasil dihapus.");
    }

    public function destroyDosen(int|string $id)
    {
        $dosen = User::where('role', 'dosen')->findOrFail($id);
        $nama = $dosen->name;
        $dosen->delete();

        return back()->with('success', "Data dosen {$nama} berhasil dihapus.");
    }

    public function destroyMataKuliah(int|string $id)
    {
        MataKuliah::findOrFail($id)->delete();

        return back()->with('success', 'Mata kuliah berhasil dihapus.');
    }

    public function destroyKelas(int|string $id)
    {
        $kelas = Kelas::findOrFail($id);
        $nama = $kelas->nama_kelas;
        $kelas->delete();

        return back()->with('success', "Kelas {$nama} berhasil dihapus.");
    }

    // ==================== REVISI & MONITORING PRESENSI ====================

    public function revisiPresensi(Request $request)
    {
        $search = $request->query('q');
        $tanggal = $request->query('tanggal');

        $revisiList = PengajuanRevisi::with(['dosen', 'pertemuan.kelas.mataKuliah'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('alasan', 'like', "%{$search}%")
                      ->orWhere('status', 'like', "%{$search}%")
                      ->orWhereHas('dosen', fn ($d) => $d->where('name', 'like', "%{$search}%"))
                      ->orWhereHas('pertemuan.kelas.mataKuliah', fn ($mk) => $mk->where('nama_mk', 'like', "%{$search}%"))
                      ->orWhereHas('pertemuan.kelas', fn ($k) => $k->where('nama_kelas', 'like', "%{$search}%"));
                });
            })
            ->when($tanggal, function ($query, $tanggal) {
                $query->whereDate('created_at', $tanggal);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.akademik.revisi-presensi', compact('revisiList', 'search', 'tanggal'));
    }

    public function prosesRevisi(Request $request, int|string $id)
    {
        $request->validate([
            'aksi' => ['required', 'in:disetujui,ditolak'],
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ]);

        $revisi = PengajuanRevisi::with('pertemuan')->findOrFail($id);

        $revisi->update([
            'status' => $request->aksi,
            'catatan_admin' => $request->catatan_admin,
        ]);

        if ($request->aksi === 'disetujui' && $revisi->pertemuan) {
            $revisi->pertemuan->update(['status_presensi' => 'terbuka']);
        }

        $pesan = $request->aksi === 'disetujui'
            ? 'Pengajuan revisi disetujui dan kunci presensi pertemuan telah dibuka kembali.'
            : 'Pengajuan revisi presensi telah ditolak.';

        return back()->with('success', $pesan);
    }

    public function monitoringPresensi(Request $request)
    {
        $search = $request->query('q');
        $tanggal = $request->query('tanggal');

        $baseQuery = Pertemuan::with(['kelas.mataKuliah', 'kelas.dosen', 'presensi'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('judul_topik', 'like', "%{$search}%")
                      ->orWhereHas('kelas.mataKuliah', fn ($mk) => $mk->where('nama_mk', 'like', "%{$search}%"))
                      ->orWhereHas('kelas', fn ($k) => $k->where('nama_kelas', 'like', "%{$search}%"))
                      ->orWhereHas('kelas.dosen', fn ($d) => $d->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($tanggal, function ($query, $tanggal) {
                $query->whereDate('tanggal', $tanggal);
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('pertemuan_ke');

        $allMonitoringPertemuan = (clone $baseQuery)->get();
        $monitoringPertemuan = $baseQuery->paginate(10)->withQueryString();

        return view('admin.akademik.monitoring-presensi', compact(
            'monitoringPertemuan',
            'allMonitoringPertemuan',
            'search',
            'tanggal'
        ));
    }
}
