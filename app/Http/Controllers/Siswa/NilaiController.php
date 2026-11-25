<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Mapel;
use App\Models\UjianPeserta;
use Illuminate\Http\Request;

/** Histori nilai seluruh ujian milik siswa. */
class NilaiController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        $semua = UjianPeserta::with('ujian.mapel')
            ->where('user_id', $user->id)->where('status', 'selesai')
            ->whereHas('ujian')
            ->latest('selesai_at')->get();

        $hasil = $semua
            ->when($request->mapel, fn ($c, $v) => $c->filter(fn ($p) => $p->ujian->mapel_id == $v))
            ->when($request->jenis, fn ($c, $v) => $c->filter(fn ($p) => $p->ujian->jenis === $v))
            ->values();

        $terlihat = $hasil->filter(fn ($p) => $p->ujian->tampilkan_nilai);

        return view('siswa.nilai', [
            'hasil' => $hasil,
            'mapelList' => Mapel::whereIn('id', $semua->pluck('ujian.mapel_id')->unique())->orderBy('nama')->get(),
            'ringkas' => [
                'jumlah' => $hasil->count(),
                'rata' => $terlihat->count() ? round((float) $terlihat->avg('nilai'), 1) : null,
                'tuntas' => $terlihat->filter(fn ($p) => $p->isTuntas())->count(),
                'tertinggi' => $terlihat->count() ? (float) $terlihat->max('nilai') : null,
            ],
        ]);
    }
}

