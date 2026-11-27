<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KartuUjianController extends Controller
{
    /**
     * Cetak Kartu Peserta Ujian (Admin & Superadmin).
     * SATU kartu per siswa per PAKET ujian (mis. PTS) yang memuat seluruh mapel & jadwalnya.
     */
    public function index(Request $request)
    {
        if ($belumMigrasi = $this->belumMigrasi()) {
            return $belumMigrasi;
        }
        $paketList = PaketUjian::withCount('ujian')->having('ujian_count', '>', 0)->orderByDesc('id')->get();

        $paket = $paketList->firstWhere('id', (int) $request->input('paket_id')) ?? $paketList->first();

        $siswaList = collect();
        $ujianAktif = collect();
        $ruangSiswa = [];
        $kelasIdsUjian = [];

        if ($paket) {
            $ujianAktif = $paket->ujian()->with(['mapel', 'kelas'])->get();
            $kelasIdsUjian = $ujianAktif->flatMap(fn ($u) => $u->kelas->pluck('id'))->unique()->values()->all();

            $siswaList = User::siswa()
                ->with(['kelas.jurusan'])
                ->where('is_active', true)
                ->when(! $request->boolean('semua_kelas'), fn ($q) => $q->whereIn('kelas_id', $kelasIdsUjian))
                ->when($request->filled('kelas_id'), fn ($q) => $q->where('kelas_id', (int) $request->input('kelas_id')))
                ->when($request->filled('ruang_id'), fn ($q) => $q->whereIn('id', DB::table('ruang_ujian_siswa')
                    ->where('ruang_ujian_id', (int) $request->input('ruang_id'))->pluck('user_id')))
                ->when($request->filled('q'), function ($q) use ($request) {
                    $v = trim((string) $request->input('q'));
                    $punyaNisn = Schema::hasColumn('users', 'nisn');
                    $q->where(function ($w) use ($v, $punyaNisn) {
                        $w->where('name', 'like', "%$v%")->orWhere('username', 'like', "%$v%");
                        if ($punyaNisn) {
                            $w->orWhere('nisn', 'like', "%$v%");
                        }
                    });
                })
                ->orderBy('kelas_id')->orderBy('name')->get();

            $ruangSiswa = $this->petaRuang($paket);
        }

        return view('admin.kartu-ujian.index', [
            'paketList' => $paketList,
            'paket' => $paket,
            'ujianAktif' => $ujianAktif,
            'kelasList' => Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get(),
            'ruangList' => $paket ? $paket->ruang()->get() : collect(),
            'siswaList' => $siswaList,
            'ruangSiswa' => $ruangSiswa,
        ]);
    }

    /** Kartu & jadwal cadangan milik siswa sendiri. */
    public function siswa(Request $request)
    {
        if ($belumMigrasi = $this->belumMigrasi()) {
            return $belumMigrasi;
        }
        $user = $request->user()->load('kelas.jurusan');

        $paketList = PaketUjian::whereHas('ujian.kelas', fn ($k) => $k->where('kelas.id', $user->kelas_id))
            ->orderByDesc('id')->get();
        $paket = $paketList->firstWhere('id', (int) $request->input('paket_id')) ?? $paketList->first();

        $ujianAktif = $paket
            ? $paket->ujian()->with(['mapel', 'kelas'])->get()
            : collect();

        return view('siswa.kartu-ujian', [
            'user' => $user,
            'paketList' => $paketList,
            'paket' => $paket,
            'ujianAktif' => $ujianAktif,
            'ruangSiswa' => $paket ? $this->petaRuang($paket) : [],
        ]);
    }

    /** Cetak jadwal paket ujian untuk kelas siswa sendiri. */
    public function jadwalSiswa(Request $request, PaketUjian $paket)
    {
        $user = $request->user()->load('kelas.jurusan');
        abort_unless($paket->ujian()->whereHas('kelas', fn ($k) => $k->where('kelas.id', $user->kelas_id))->exists(), 404);

        return view('paket-ujian.cetak-jadwal', [
            'paket' => $paket,
            'matriks' => $paket->jadwalMatriksPerHari($user->kelas_id),
            'kelas' => $user->kelas,
        ]);
    }

    /** Pesan jelas bila migrasi paket ujian belum dijalankan di server. */
    private function belumMigrasi()
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('paket_ujian') && \Illuminate\Support\Facades\Schema::hasColumn('ujian', 'paket_ujian_id')) {
            return null;
        }

        return redirect()->route('dashboard')
            ->with('error', 'Fitur Paket Ujian belum aktif: jalankan "php artisan migrate --force" di server.');
    }

    /** user_id => ['ruang' => nama, 'kursi' => no] untuk paket. */
    private function petaRuang(PaketUjian $paket): array
    {
        return DB::table('ruang_ujian_siswa')
            ->join('ruang_ujian', 'ruang_ujian.id', '=', 'ruang_ujian_siswa.ruang_ujian_id')
            ->where('ruang_ujian_siswa.paket_ujian_id', $paket->id)
            ->get(['ruang_ujian_siswa.user_id', 'ruang_ujian.nama', 'ruang_ujian_siswa.no_kursi'])
            ->mapWithKeys(fn ($r) => [$r->user_id => ['ruang' => $r->nama, 'kursi' => $r->no_kursi]])
            ->all();
    }
}
