<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\RuangUjian;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RuangUjianController extends Controller
{
    public function index(PaketUjian $paket)
    {
        $ruang = $paket->ruang()->with('siswa.kelas')->get();
        $sudahDitempatkan = DB::table('ruang_ujian_siswa')->where('paket_ujian_id', $paket->id)->count();

        return view('admin.paket-ujian.ruang', compact('paket', 'ruang', 'sudahDitempatkan'));
    }

    public function store(Request $request, PaketUjian $paket)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:60'],
            'kapasitas' => ['nullable', 'integer', 'min:0', 'max:500'],
        ]);
        if ($paket->ruang()->where('nama', $data['nama'])->exists()) {
            return back()->with('error', 'Nama ruang sudah dipakai pada paket ini.')->withInput();
        }
        $paket->ruang()->create(['nama' => $data['nama'], 'kapasitas' => $data['kapasitas'] ?? 0]);

        return back()->with('success', 'Ruang ditambahkan.');
    }

    public function update(Request $request, PaketUjian $paket, RuangUjian $ruang)
    {
        abort_unless($ruang->paket_ujian_id === $paket->id, 404);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:60'],
            'kapasitas' => ['nullable', 'integer', 'min:0', 'max:500'],
        ]);
        if ($paket->ruang()->where('nama', $data['nama'])->where('id', '!=', $ruang->id)->exists()) {
            return back()->with('error', 'Nama ruang sudah dipakai pada paket ini.');
        }
        $ruang->update(['nama' => $data['nama'], 'kapasitas' => $data['kapasitas'] ?? 0]);

        return back()->with('success', 'Ruang diperbarui.');
    }

    public function destroy(PaketUjian $paket, RuangUjian $ruang)
    {
        abort_unless($ruang->paket_ujian_id === $paket->id, 404);
        $ruang->delete();

        return redirect()->route('admin.paket-ujian.ruang.index', $paket)->with('success', 'Ruang dihapus.');
    }

    /** Halaman pengisian siswa pada ruang. */
    public function show(Request $request, PaketUjian $paket, RuangUjian $ruang)
    {
        abort_unless($ruang->paket_ujian_id === $paket->id, 404);

        $ruang->load('siswa.kelas');
        $kelasPeserta = Kelas::with('jurusan')
            ->whereIn('id', $paket->ujian()->with('kelas')->get()->flatMap(fn ($u) => $u->kelas->pluck('id'))->unique())
            ->orderBy('tingkat')->orderBy('nama')->get();

        $kelasId = $request->filled('kelas_id') ? (int) $request->input('kelas_id') : null;
        $calon = collect();
        if ($kelasId) {
            $ditempatkan = DB::table('ruang_ujian_siswa')->where('paket_ujian_id', $paket->id)->pluck('user_id');
            $calon = User::siswa()->with('kelas')->where('is_active', true)
                ->where('kelas_id', $kelasId)->whereNotIn('id', $ditempatkan)
                ->orderBy('name')->get();
        }

        return view('admin.paket-ujian.ruang-show', compact('paket', 'ruang', 'kelasPeserta', 'kelasId', 'calon'));
    }

    public function attachSiswa(Request $request, PaketUjian $paket, RuangUjian $ruang)
    {
        abort_unless($ruang->paket_ujian_id === $paket->id, 404);
        $data = $request->validate(['user_ids' => ['required', 'array'], 'user_ids.*' => ['integer', 'exists:users,id']]);

        $ids = User::siswa()->whereIn('id', $data['user_ids'])->pluck('id');
        $sudah = DB::table('ruang_ujian_siswa')->where('paket_ujian_id', $paket->id)->whereIn('user_id', $ids)->pluck('user_id');
        $baru = $ids->diff($sudah)->values();

        $terisi = DB::table('ruang_ujian_siswa')->where('ruang_ujian_id', $ruang->id)->count();
        if ($ruang->kapasitas > 0 && $terisi + $baru->count() > $ruang->kapasitas) {
            return back()->with('error', "Melebihi kapasitas ruang ({$ruang->kapasitas}). Terisi {$terisi}, akan ditambah {$baru->count()}.");
        }

        $kursi = (int) (DB::table('ruang_ujian_siswa')->where('ruang_ujian_id', $ruang->id)->max('no_kursi') ?? 0);
        $rows = [];
        foreach ($baru as $uid) {
            $rows[] = [
                'ruang_ujian_id' => $ruang->id, 'paket_ujian_id' => $paket->id, 'user_id' => $uid,
                'no_kursi' => ++$kursi, 'created_at' => now(), 'updated_at' => now(),
            ];
        }
        DB::table('ruang_ujian_siswa')->insert($rows);

        return back()->with('success', count($rows) . ' siswa dimasukkan ke ' . $ruang->nama . '.');
    }

    public function detachSiswa(Request $request, PaketUjian $paket, RuangUjian $ruang)
    {
        abort_unless($ruang->paket_ujian_id === $paket->id, 404);
        $data = $request->validate(['user_ids' => ['required', 'array'], 'user_ids.*' => ['integer']]);
        DB::table('ruang_ujian_siswa')->where('ruang_ujian_id', $ruang->id)->whereIn('user_id', $data['user_ids'])->delete();

        return back()->with('success', 'Siswa dikeluarkan dari ruang.');
    }
}
