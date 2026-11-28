<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfilController extends Controller
{
    public function edit()
    {
        return view('profil', ['user' => auth()->user()->load('kelas.jurusan', 'mapelDiampu')]);
    }

    /**
     * Nama Fungsi: update
     * Algoritma:
     * 1. Validasi data profil dasar (`name`, `email`, `no_hp`).
     * 2. Jika pengguna bukan siswa (`canChangeOwnCredentials`), validasi pula `username` agar unik; jika siswa, abaikan input `username`.
     * 3. Simpan perubahan ke tabel `users` dan kembalikan pesan sukses.
     */
    public function update(Request $request)
    {
        $user = $request->user();

        $rules = [
            'name' => 'required|string|max:150',
            'email' => 'nullable|email|max:150',
            'no_hp' => 'nullable|string|max:25',
        ];
        $messages = [];
        $attributes = ['name' => 'Nama', 'email' => 'Email', 'no_hp' => 'No. HP'];

        if ($user->canChangeOwnCredentials()) {
            $rules['username'] = [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9._\-]+$/',
                Rule::unique('users', 'username')->ignore($user->id),
            ];
            $messages['username.regex'] = 'Username hanya boleh huruf, angka, titik, strip, dan garis bawah.';
            $attributes['username'] = 'Username';
        }

        $data = $request->validate($rules, $messages, $attributes);
        if (! $user->canChangeOwnCredentials()) {
            unset($data['username']);
        }

        $user->update($data);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Nama Fungsi: password
     * Algoritma:
     * 1. Pastikan pengguna bukan siswa (`canChangeOwnCredentials`), tolak 403 bila siswa mencoba mengganti kata sandi.
     * 2. Validasi `password_lama` dan `password` baru (min. 8 karakter, maks. 100, huruf & angka).
     * 3. Simpan hash `password`, perbarui `password_plain` (jika kolom tersedia) agar Admin/Superadmin selalu melihat sandi terbaru, serta reset `must_change_password`.
     */
    public function password(Request $request)
    {
        $user = $request->user();
        abort_unless($user->canChangeOwnCredentials(), 403, 'Siswa tidak diizinkan mengubah username maupun kata sandi. Hubungi Admin/Operator sekolah.');

        $data = $request->validate([
            'password_lama' => 'required|string',
            'password' => ['required', 'string', 'max:100', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [], [
            'password_lama' => 'Kata sandi lama',
            'password' => 'Kata sandi baru',
        ]);

        if (! Hash::check($data['password_lama'], $user->password)) {
            return back()->withErrors(['password_lama' => 'Kata sandi lama tidak sesuai.']);
        }
        if (Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Kata sandi baru tidak boleh sama dengan yang lama.']);
        }

        $attrs = [
            'password' => $data['password'],
            'must_change_password' => false,
        ];
        if (Schema::hasColumn('users', 'password_plain')) {
            $attrs['password_plain'] = $data['password'];
        }

        $user->forceFill($attrs)->save();
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Kata sandi berhasil diganti.');
    }
}

