<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfilController extends Controller
{
    public function edit()
    {
        return view('profil', ['user' => auth()->user()->load('kelas.jurusan', 'mapelDiampu')]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'nullable|email|max:150',
            'no_hp' => 'nullable|string|max:25',
        ], [], ['name' => 'Nama', 'email' => 'Email', 'no_hp' => 'No. HP']);

        $request->user()->update($data);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request)
    {
        $user = $request->user();
        abort_unless($user->canChangeOwnCredentials(), 403, 'Siswa tidak diizinkan mengubah username maupun kata sandi. Hubungi Admin/Operator sekolah.');

        $data = $request->validate([
            'password_lama' => 'required|string',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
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

        $user->forceFill([
            'password' => $data['password'],
            'password_plain' => $data['password'],
            'must_change_password' => false,
        ])->save();
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Kata sandi berhasil diganti.');
    }
}

