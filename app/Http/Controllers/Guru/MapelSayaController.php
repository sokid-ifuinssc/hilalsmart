<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Mapel;
use Illuminate\Http\Request;

class MapelSayaController extends Controller
{
    /** Mapel yang ditugaskan kepada guru yang sedang login. */
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = $user->mapelDiampu();

        $mapel = $query->with(['jurusan', 'jurusanList', 'kelas'])
            ->withCount(['soal', 'ujian'])
            ->when($request->kelas, function ($q, $kelasId) {
                $kelas = Kelas::find($kelasId);

                return $kelas ? $q->untukKelas($kelas) : $q;
            })
            ->when($request->jurusan === 'umum', fn ($q) => $q->whereNull('mapel.jurusan_id')->whereDoesntHave('jurusanList')->whereDoesntHave('kelas'))
            ->when($request->jurusan && $request->jurusan !== 'umum', fn ($q) => $q->untukJurusan((int) $request->jurusan, true))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('mapel.nama', 'like', "%$v%")->orWhere('mapel.kode', 'like', "%$v%")))
            ->get();

        $kelasList = Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get();
        $jurusanList = Jurusan::orderBy('kode')->get();

        return view('guru.mapel.index', compact('mapel', 'kelasList', 'jurusanList'));
    }

    public function update(Request $request, Mapel $mapel)
    {
        $this->authorizeMapel($mapel->id);

        $data = $request->validate([
            'deskripsi' => 'nullable|string|max:2000',
        ], [], ['deskripsi' => 'Deskripsi']);

        $mapel->update($data);

        return back()->with('success', "Deskripsi mapel {$mapel->nama} diperbarui.");
    }
}
