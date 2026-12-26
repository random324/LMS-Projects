<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    public function index()
    {
        return view('profil.index', [
            'user' => Auth::user(),
        ]);
    }

    public function updateProfil(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required'         => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini salah. Silakan periksa kembali.',
            'password.required'                 => 'Password baru wajib diisi.',
            'password.min'                      => 'Password baru minimal 6 karakter.',
            'password.confirmed'                => 'Konfirmasi password baru tidak cocok.',
        ]);


        $user->update($validated);

        return back()->with('success', 'Informasi profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();
        $isFirstLogin = $user->must_change_password;

        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.current_password' => 'Password lama tidak sesuai.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        // Password otomatis di-hash oleh cast 'hashed' di Model User
        $user->update([
            'password' => $request->password,
            'must_change_password' => false,
        ]);

        // Jika baru saja menyelesaikan ganti password perdana, langsung arahkan ke dashboard role
        if ($isFirstLogin) {
            return match ($user->role) {
                'admin' => redirect()->route('admin.dashboard')->with('success', 'Password berhasil diperbarui! Akun Anda kini aktif sepenuhnya.'),
                'dosen' => redirect()->route('dosen.dashboard')->with('success', 'Password berhasil diperbarui! Akun Anda kini aktif sepenuhnya.'),
                default => redirect()->route('mahasiswa.dashboard')->with('success', 'Password berhasil diperbarui! Akun Anda kini aktif sepenuhnya.'),
            };
        }

        return back()->with('success', 'Password akun berhasil diubah.');
    }
}