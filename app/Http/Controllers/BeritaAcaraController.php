<?php

namespace App\Http\Controllers;

use App\Models\BeritaAcara;
use App\Models\PaketUjian;
use App\Models\PengawasJadwal;
use Illuminate\Http\Request;

class BeritaAcaraController extends Controller
{
    /**
     * Cetak berita acara per hari. Admin/superadmin: semua ruang (atau satu ruang via ?ruang_id).
     * Guru: hanya ruang yang ia awasi pada hari tersebut.
     */
    public function cetak(Request $request, PaketUjian $paket, string $tanggal)
    {
        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) === 1, 404);
        $user = $request->user();

        $jadwal = PengawasJadwal::with(['ruang.siswa.kelas', 'pengawas', 'pengawasSemula'])
            ->where('paket_ujian_id', $paket->id)->whereDate('tanggal', $tanggal)
            ->when($request->filled('ruang_id'), fn ($q) => $q->where('ruang_ujian_id', (int) $request->input('ruang_id')))
            ->get()->sortBy(fn ($j) => $j->ruang->nama)->values();

        if (! $user->isAdmin()) {
            abort_unless($user->isGuru(), 403);
            $jadwal = $jadwal->where('pengawas_id', $user->id)->values();
            abort_if($jadwal->isEmpty(), 403);
        }

        $ujianHari = $paket->ujian()->with(['mapel', 'kelas'])->whereDate('waktu_mulai', $tanggal)->get();
        $acara = BeritaAcara::where('paket_ujian_id', $paket->id)->whereDate('tanggal', $tanggal)->get()->keyBy('ruang_ujian_id');

        return view('paket-ujian.berita-acara', compact('paket', 'tanggal', 'jadwal', 'ujianHari', 'acara'));
    }
}
