<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\BeritaAcara;
use App\Models\PengawasJadwal;
use Illuminate\Http\Request;

class PengawasanController extends Controller
{
    /** Daftar tugas mengawas milik guru yang login. */
    public function index(Request $request)
    {
        $jadwal = PengawasJadwal::with(['paket', 'ruang' => fn ($q) => $q->withCount('siswa'), 'pengawasSemula'])
            ->where('pengawas_id', $request->user()->id)
            ->whereDate('tanggal', '>=', now()->subDays(14)->toDateString())
            ->orderBy('tanggal')->get();

        $acara = BeritaAcara::whereIn('ruang_ujian_id', $jadwal->pluck('ruang_ujian_id'))
            ->get()->keyBy(fn ($b) => $b->ruang_ujian_id . '|' . $b->tanggal->toDateString());

        return view('guru.pengawasan.index', compact('jadwal', 'acara'));
    }

    private function milikSaya(Request $request, PengawasJadwal $jadwal): void
    {
        abort_unless((int) $jadwal->pengawas_id === (int) $request->user()->id, 403);
    }

    /** Absen hadir mengawas: hanya pada hari pelaksanaan. */
    public function absen(Request $request, PengawasJadwal $jadwal)
    {
        $this->milikSaya($request, $jadwal);
        if (! $jadwal->tanggal->isToday()) {
            return back()->with('error', 'Absen pengawas hanya dapat dilakukan pada hari pelaksanaan (' . $jadwal->tanggal->translatedFormat('d M Y') . ').');
        }
        $jadwal->update(['status' => 'hadir', 'absen_at' => now(), 'catatan' => null]);

        return back()->with('success', 'Absen pengawas tercatat. Selamat bertugas!');
    }

    /** Menyatakan berhalangan agar admin dapat menunjuk pengganti. */
    public function berhalangan(Request $request, PengawasJadwal $jadwal)
    {
        $this->milikSaya($request, $jadwal);
        $data = $request->validate(['catatan' => ['required', 'string', 'max:500']]);
        if ($jadwal->tanggal->lt(now()->startOfDay())) {
            return back()->with('error', 'Tanggal tugas sudah lewat.');
        }
        $jadwal->update(['status' => 'tidak_hadir', 'absen_at' => now(), 'catatan' => $data['catatan']]);

        return back()->with('warning', 'Pemberitahuan berhalangan dikirim. Admin akan menunjuk pengganti.');
    }

    /** Isi berita acara hari tersebut untuk ruang yang diawasi. */
    public function beritaAcara(Request $request, PengawasJadwal $jadwal)
    {
        $this->milikSaya($request, $jadwal);
        if ($jadwal->tanggal->isFuture() && ! $jadwal->tanggal->isToday()) {
            return back()->with('error', 'Berita acara baru dapat diisi pada hari pelaksanaan.');
        }
        $data = $request->validate([
            'jumlah_tidak_hadir' => ['required', 'integer', 'min:0', 'max:1000'],
            'nama_tidak_hadir' => ['nullable', 'string', 'max:2000'],
            'catatan' => ['nullable', 'string', 'max:3000'],
        ]);

        BeritaAcara::updateOrCreate(
            ['ruang_ujian_id' => $jadwal->ruang_ujian_id, 'tanggal' => $jadwal->tanggal->toDateString()],
            $data + ['paket_ujian_id' => $jadwal->paket_ujian_id, 'dibuat_oleh' => $request->user()->id]
        );

        return back()->with('success', 'Berita acara disimpan.');
    }
}
