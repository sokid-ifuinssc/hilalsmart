<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Ujian;
use Illuminate\Http\Request;

/** Siswa dapat melihat seluruh mata pelajaran (dengan filter kelas & jurusan). */
class MapelController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user()->load('kelas.jurusan');

        $mapel = Mapel::with(['jurusan', 'jurusanList', 'kelas', 'guru'])
            ->when($request->kelas, function ($q, $kelasId) {
                $kelas = Kelas::find($kelasId);

                return $kelas ? $q->untukKelas($kelas) : $q;
            })
            ->when($request->jurusan === 'umum', fn ($q) => $q->whereNull('jurusan_id')->whereDoesntHave('jurusanList')->whereDoesntHave('kelas'))
            ->when($request->jurusan && $request->jurusan !== 'umum', fn ($q) => $q->untukJurusan((int) $request->jurusan, true))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('nama', 'like', "%$v%")->orWhere('kode', 'like', "%$v%")))
            ->orderBy('nama')->get();

        // Jumlah ujian aktif per mapel untuk kelas siswa
        $ujianPerMapel = Ujian::untukKelas($user->kelas_id)
            ->selectRaw('mapel_id, count(*) as total')->groupBy('mapel_id')->pluck('total', 'mapel_id');

        return view('siswa.mapel', [
            'mapel' => $mapel,
            'ujianPerMapel' => $ujianPerMapel,
            'jurusanList' => Jurusan::orderBy('kode')->get(),
            'kelasList' => Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get(),
            'user' => $user,
        ]);
    }
}
