<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Http\Request;

class KartuUjianController extends Controller
{
    /**
     * Halaman Cetak Kartu Ujian untuk Admin & Superadmin.
     * Kartu ujian dapat dicetak ketika sudah ada Ujian yang dibuat (misal PTS, PAS, PAT, UH, Tryout).
     */
    public function index(Request $request)
    {
        // Ambil seluruh ujian yang sudah dibuat beserta mapel & kelas tujuannya
        $semuaUjian = Ujian::with(['mapel', 'kelas'])
            ->orderByDesc('waktu_mulai')
            ->get();

        // Kelompokkan ujian berdasarkan jenis (PTS, PAS, PAT, UH, Tryout, dll.) yang sudah memiliki ujian
        $jenisTersedia = [];
        foreach (Ujian::JENIS as $kode => $label) {
            $count = $semuaUjian->where('jenis', $kode)->count();
            if ($count > 0) {
                $jenisTersedia[$kode] = [
                    'kode' => $kode,
                    'label' => $label,
                    'jumlah_ujian' => $count,
                ];
            }
        }

        // Pilih jenis ujian aktif (default ke jenis dari ujian terbaru yang dibuat)
        $jenisTerpilih = $request->get('jenis');
        if (! $jenisTerpilih || ! isset($jenisTersedia[$jenisTerpilih])) {
            $jenisTerpilih = array_key_first($jenisTersedia);
        }

        $ujianIdTerpilih = $request->filled('ujian_id') ? (int) $request->input('ujian_id') : null;
        $ujianPadaJenis = $jenisTerpilih
            ? $semuaUjian->where('jenis', $jenisTerpilih)->values()
            : collect();

        if ($ujianIdTerpilih && ! $ujianPadaJenis->contains('id', $ujianIdTerpilih)) {
            $ujianIdTerpilih = null;
        }

        $ujianAktif = $ujianIdTerpilih
            ? $ujianPadaJenis->where('id', $ujianIdTerpilih)->values()
            : $ujianPadaJenis;

        // Kelas yang terlibat dalam ujian jenis ini
        $kelasIdsUjian = $ujianAktif->flatMap(fn ($u) => $u->kelas->pluck('id'))->unique()->values()->all();

        $kelasList = Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get();

        $siswaList = collect();
        if ($jenisTerpilih && $ujianAktif->isNotEmpty()) {
            $siswaQuery = User::siswa()
                ->with(['kelas.jurusan'])
                ->where('is_active', true)
                ->when(! empty($kelasIdsUjian) && ! $request->boolean('semua_kelas'), fn ($q) => $q->whereIn('kelas_id', $kelasIdsUjian))
                ->when($request->filled('kelas_id'), fn ($q) => $q->where('kelas_id', (int) $request->input('kelas_id')))
                ->when($request->filled('user_id'), fn ($q) => $q->where('id', (int) $request->input('user_id')))
                ->when($request->filled('q'), function ($q) use ($request) {
                    $v = trim((string) $request->input('q'));
                    $q->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('username', 'like', "%$v%"));
                })
                ->orderBy('kelas_id')
                ->orderBy('name');

            $siswaList = $siswaQuery->get();
        }

        $judulKartu = $jenisTerpilih
            ? 'KARTU PESERTA UJIAN ' . strtoupper(Ujian::JENIS[$jenisTerpilih] ?? $jenisTerpilih) . " ({$jenisTerpilih})"
            : 'KARTU PESERTA UJIAN';

        return view('admin.kartu-ujian.index', compact(
            'semuaUjian',
            'jenisTersedia',
            'jenisTerpilih',
            'ujianPadaJenis',
            'ujianIdTerpilih',
            'ujianAktif',
            'kelasList',
            'kelasIdsUjian',
            'siswaList',
            'judulKartu'
        ));
    }

    /**
     * Halaman Kartu Ujian Cadangan milik Siswa sendiri (jika lupa bawa / hilang).
     */
    public function siswa(Request $request)
    {
        $user = auth()->user()->load('kelas.jurusan');

        $ujianSiswa = Ujian::with(['mapel', 'kelas'])
            ->whereHas('kelas', fn ($k) => $k->where('kelas.id', $user->kelas_id))
            ->orderByDesc('waktu_mulai')
            ->get();

        $jenisTersedia = [];
        foreach (Ujian::JENIS as $kode => $label) {
            $count = $ujianSiswa->where('jenis', $kode)->count();
            if ($count > 0) {
                $jenisTersedia[$kode] = [
                    'kode' => $kode,
                    'label' => $label,
                    'jumlah_ujian' => $count,
                ];
            }
        }

        $jenisTerpilih = $request->get('jenis');
        if (! $jenisTerpilih || ! isset($jenisTersedia[$jenisTerpilih])) {
            $jenisTerpilih = array_key_first($jenisTersedia);
        }

        $ujianAktif = $jenisTerpilih
            ? $ujianSiswa->where('jenis', $jenisTerpilih)->values()
            : collect();

        $judulKartu = $jenisTerpilih
            ? 'KARTU PESERTA UJIAN ' . strtoupper(Ujian::JENIS[$jenisTerpilih] ?? $jenisTerpilih) . " ({$jenisTerpilih})"
            : 'KARTU PESERTA UJIAN';

        return view('siswa.kartu-ujian', compact(
            'user',
            'jenisTersedia',
            'jenisTerpilih',
            'ujianAktif',
            'judulKartu'
        ));
    }
}

