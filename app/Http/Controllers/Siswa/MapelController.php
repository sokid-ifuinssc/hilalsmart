<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Eskul;
use App\Models\Mapel;
use App\Models\Ujian;
use Illuminate\Http\Request;

/** Menampilkan daftar mata pelajaran yang diampu/diikuti siswa sesuai kelas, eskul, dan ujiannya. */
class MapelController extends Controller
{
    /**
     * Nama Fungsi: index
     * Algoritma:
     * 1. Muat data siswa yang login beserta relasi kelas & jurusannya.
     * 2. Saring daftar mapel melalui `Mapel::untukSiswa($user)` dan filter pencarian kata kunci `q` (nama/kode).
     * 3. Hitung jumlah ujian aktif per mapel melalui `Ujian::untukSiswa($user)` lalu kirim ke tampilan `siswa.mapel`.
     */
    public function index(Request $request)
    {
        $user = auth()->user()->load('kelas.jurusan');

        $with = ['jurusan', 'jurusanList', 'kelas', 'guru'];
        if (Mapel::punyaKolomEskul() && Eskul::punyaTabel()) {
            $with[] = 'eskul';
        }

        $mapel = Mapel::with($with)
            ->untukSiswa($user)
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('nama', 'like', "%$v%")->orWhere('kode', 'like', "%$v%")))
            ->orderBy('nama')->get();

        $ujianPerMapel = Ujian::untukSiswa($user)
            ->selectRaw('mapel_id, count(*) as total')
            ->groupBy('mapel_id')
            ->pluck('total', 'mapel_id');

        return view('siswa.mapel', [
            'mapel' => $mapel,
            'ujianPerMapel' => $ujianPerMapel,
            'user' => $user,
        ]);
    }
}
