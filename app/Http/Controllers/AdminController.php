<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\PengajuanRevisi;
use App\Models\Pertemuan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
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

    // Halaman 5: Manajemen Mahasiswa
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
            'nomor_induk' => ['required', 'string', 'max:30', 'unique:users,nomor_induk'],
            'name' => ['required', 'string', 'max:255'],
            'prodi' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
        ], [
            'nomor_induk.unique' => 'NIM tersebut sudah terdaftar di sistem.',
        ]);

        User::create([
            'nomor_induk' => $validated['nomor_induk'],
            'name' => $validated['name'],
            'prodi' => $validated['prodi'],
            'email' => $validated['email'] ?? null,
            'password' => 'mhs123', // Otomatis di-hash oleh Model User
            'role' => 'mahasiswa',
            'must_change_password' => true,
        ]);

        return back()->with('success', 'Akun mahasiswa berhasil ditambahkan (Password awal: mhs123).');
    }

    public function downloadTemplateMahasiswa()
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel langsung memisahkan kolom dengan rapi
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

        // Deteksi otomatis pemisah koma (,) atau titik koma (;) dari Excel
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $header = fgetcsv($handle, 0, $delimiter);
        if (!$header || count($header) < 3) {
            fclose($handle);
            return back()->withErrors(['file_csv' => 'Format kolom CSV tidak sesuai template (minimal: nim, nama_lengkap, prodi).']);
        }

        // Bersihkan UTF-8 BOM pada kolom pertama jika ada
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        $kolom = array_map(fn ($h) => strtolower(trim($h)), $header);

        if ($kolom[0] !== 'nim' || $kolom[1] !== 'nama_lengkap' || $kolom[2] !== 'prodi') {
            fclose($handle);
            return back()->withErrors(['file_csv' => 'Header CSV wajib berurutan: nim, nama_lengkap, prodi, email.']);
        }

        // Hash password sekali di luar loop agar proses ratusan baris tetap cepat
        $defaultPassword = Hash::make('mhs123');
        $berhasil = 0;
        $dilewati = 0;
        $gagal = 0;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            // Lewati baris kosong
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

            // Lewati otomatis jika NIM atau Email sudah terdaftar agar tidak duplikat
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

    public function updateMahasiswa(Request $request, $id)
    {
        $mahasiswa = User::where('role', 'mahasiswa')->findOrFail($id);

        $validated = $request->validate([
            'nomor_induk' => ['required', 'string', 'max:30', Rule::unique('users', 'nomor_induk')->ignore($mahasiswa->id)],
            'name' => ['required', 'string', 'max:255'],
            'prodi' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($mahasiswa->id)],
        ]);

        $dataUpdate = [
            'nomor_induk' => $validated['nomor_induk'],
            'name' => $validated['name'],
            'prodi' => $validated['prodi'],
            'email' => $validated['email'] ?? null,
        ];

        if ($request->boolean('reset_password')) {
            $dataUpdate['password'] = 'mhs123';
            $dataUpdate['must_change_password'] = true;
        }

        $mahasiswa->update($dataUpdate);

        return back()->with('success', 'Data mahasiswa berhasil diperbarui.');
    }

    public function destroyMahasiswa($id)
    {
        $mahasiswa = User::where('role', 'mahasiswa')->findOrFail($id);
        $mahasiswa->delete();

        return back()->with('success', 'Data mahasiswa berhasil dihapus.');
    }

    // Halaman 6: Manajemen Dosen (Dengan Pagination 10 Data)
    public function dosen(Request $request)
    {
        $search = $request->query('q');

        $dosenList = User::where('role', 'dosen')
            ->withCount('kelasDiampu')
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

        return view('admin.dosen', compact('dosenList', 'search'));
    }

    public function downloadTemplateDosen()
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar Microsoft Excel otomatis memisahkan kolom
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['nidn', 'nama_lengkap', 'prodi', 'email']);
            fputcsv($handle, ['0015099203', 'Rina Wijaya, M.Kom.', 'Teknik Informatika', 'rina.dosen@kampus.ac.id']);
            fputcsv($handle, ['0018118904', 'Hendri Saputra, S.T., M.T.', 'Sistem Informasi', '']);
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

        // Deteksi otomatis pemisah koma (,) atau titik koma (;) dari Excel
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $header = fgetcsv($handle, 0, $delimiter);
        if (!$header || count($header) < 3) {
            fclose($handle);
            return back()->withErrors(['file_csv' => 'Format kolom CSV tidak sesuai template (minimal: nidn, nama_lengkap, prodi).']);
        }

        // Bersihkan UTF-8 BOM pada kolom pertama jika ada
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        $kolom = array_map(fn ($h) => strtolower(trim($h)), $header);

        if ($kolom[0] !== 'nidn' || $kolom[1] !== 'nama_lengkap' || $kolom[2] !== 'prodi') {
            fclose($handle);
            return back()->withErrors(['file_csv' => 'Header CSV wajib berurutan: nidn, nama_lengkap, prodi, email.']);
        }

        // Hash password sekali di luar loop agar proses impor tetap cepat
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
            $email = trim($row[3] ?? '') ?: null;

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

    // Halaman 7A: Data Master Mata Kuliah
    public function mataKuliah(Request $request)
    {
        $search = $request->query('q');
        $tanggal = $request->query('tanggal');

        $mataKuliahList = MataKuliah::withCount('kelas')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('kode_mk', 'like', "%{$search}%")
                      ->orWhere('nama_mk', 'like', "%{$search}%")
                      ->orWhere('semester', 'like', "%{$search}%");
                });
            })
            ->when($tanggal, function ($query, $tanggal) {
                $query->whereDate('created_at', $tanggal);
            })
            ->latest()
            ->orderBy('kode_mk')
            ->paginate(10)
            ->withQueryString();

        return view('admin.akademik.mata-kuliah', compact('mataKuliahList', 'search', 'tanggal'));
    }

    public function storeMataKuliah(Request $request)
    {
        $validated = $request->validate([
            'kode_mk' => ['required', 'string', 'max:20', 'unique:mata_kuliah,kode_mk'],
            'nama_mk' => ['required', 'string', 'max:255'],
            'sks' => ['required', 'integer', 'min:1', 'max:6'],
            'semester' => ['required', 'integer', 'min:1', 'max:8'],
        ], [
            'kode_mk.unique' => 'Kode mata kuliah sudah digunakan.',
        ]);

        MataKuliah::create($validated);

        return back()->with('success', 'Mata kuliah baru berhasil ditambahkan.');
    }

    public function destroyMataKuliah($id)
    {
        MataKuliah::findOrFail($id)->delete();

        return back()->with('success', 'Mata kuliah berhasil dihapus.');
    }

    // Halaman 7B: Riwayat & Persetujuan Revisi Presensi Dosen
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

    public function prosesRevisi(Request $request, $id)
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

    // Halaman 7C: Monitoring Rekap Kehadiran Perkuliahan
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