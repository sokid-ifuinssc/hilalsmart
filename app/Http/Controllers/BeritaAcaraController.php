<?php

namespace App\Http\Controllers;

use App\Models\BeritaAcara;
use App\Models\PaketUjian;
use App\Models\PengawasJadwal;
use App\Models\RuangUjian;
use App\Models\Ujian;
use App\Services\DaftarHadirService;
use Illuminate\Http\Request;

class BeritaAcaraController extends Controller
{
    /**
     * Nama Fungsi: cetak
     * Algoritma:
     * 1. Validasi format tanggal `Y-m-d` dan otorisasi pengguna (Admin/Superadmin boleh semua ruang, Guru hanya ruang yang diawasi).
     * 2. Muat jadwal pengawas pada tanggal terkait; untuk Admin yang memilih `semua_ruang` atau belum menetapkan pengawas, buat entri ruang kosong agar formulir Berita Acara tetap dapat dicetak.
     * 3. Muat ujian pada tanggal tersebut beserta relasi kelas, eskul, dan peserta perorangan agar daftar mapel per ruang akurat.
     */
    public function cetak(Request $request, PaketUjian $paket, string $tanggal, DaftarHadirService $daftarHadirService)
    {
        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) === 1, 404);
        $user = $request->user();
        $ruangId = $request->filled('ruang_id') ? (int) $request->input('ruang_id') : null;

        $jadwal = PengawasJadwal::with(['ruang.siswa.kelas', 'pengawas', 'pengawasSemula'])
            ->where('paket_ujian_id', $paket->id)->whereDate('tanggal', $tanggal)
            ->when($ruangId, fn ($q) => $q->where('ruang_ujian_id', $ruangId))
            ->get()->sortBy(fn ($j) => $j->ruang?->nama ?? '')->values();

        if (! $user->isAdmin()) {
            abort_unless($user->isGuru() || $user->isTendik(), 403);
            $jadwal = $jadwal->where('pengawas_id', $user->id)->values();
            abort_if($jadwal->isEmpty(), 403);
        } elseif ($request->boolean('semua_ruang') || $jadwal->isEmpty()) {
            $perRuang = $jadwal->keyBy('ruang_ujian_id');
            $semuaRuang = RuangUjian::with('siswa.kelas')
                ->where('paket_ujian_id', $paket->id)
                ->when($ruangId, fn ($q) => $q->where('id', $ruangId))
                ->orderBy('nama')
                ->get();

            $jadwal = $semuaRuang->map(function (RuangUjian $ruang) use ($perRuang, $paket, $tanggal) {
                if ($perRuang->has($ruang->id)) {
                    return $perRuang->get($ruang->id);
                }
                $kosong = new PengawasJadwal([
                    'paket_ujian_id' => $paket->id,
                    'ruang_ujian_id' => $ruang->id,
                    'tanggal' => $tanggal,
                    'status' => 'belum',
                ]);
                $kosong->setRelation('ruang', $ruang);

                return $kosong;
            })->values();
        }

        $withHari = ['mapel', 'kelas'];
        if (Ujian::punyaTabelEskul()) {
            $withHari[] = 'eskul.siswa';
        }
        if (Ujian::punyaTabelUjianSiswa()) {
            $withHari[] = 'siswaPeserta';
        }

        $ujianHari = $paket->ujian()->with($withHari)->whereDate('waktu_mulai', $tanggal)->get();
        $acara = BeritaAcara::where('paket_ujian_id', $paket->id)->whereDate('tanggal', $tanggal)->get()->keyBy('ruang_ujian_id');

        $kompetensi = $daftarHadirService->daftarKompetensiKeahlian();

        return view('paket-ujian.berita-acara', compact('paket', 'tanggal', 'jadwal', 'ujianHari', 'acara', 'kompetensi'));
    }
}
