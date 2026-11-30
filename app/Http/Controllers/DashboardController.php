<?php

namespace App\Http\Controllers;

use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PengawasJadwal;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $user = auth()->user();

        return match (true) {
            $user->isAdmin() => $this->admin($user),
            $user->isGuru() => $this->guru($user),
            $user->isSiswa() => $this->siswa($user),
            default => $this->tendik($user),
        };
    }

    private function admin(User $user)
    {
        $stat = [
            'siswa' => User::siswa()->count(),
            'guru' => User::guru()->count(),
            'tendik' => User::tendik()->count(),
            'jurusan' => Jurusan::count(),
            'kelas' => Kelas::count(),
            'mapel' => Mapel::count(),
            'ujian' => Ujian::count(),
            'ujian_aktif' => Ujian::where('is_active', true)
                ->where('waktu_mulai', '<=', now())->where('waktu_selesai', '>=', now())->count(),
        ];

        $ujianTerdekat = Ujian::with('mapel', 'kelas')->withCount('soal')
            ->where('is_active', true)->where('waktu_selesai', '>=', now())
            ->orderBy('waktu_mulai')->limit(6)->get();

        $hasilTerbaru = UjianPeserta::with('ujian.mapel', 'user.kelas')
            ->where('status', 'selesai')->latest('selesai_at')->limit(8)->get();

        return view('dashboard.admin', compact('user', 'stat', 'ujianTerdekat', 'hasilTerbaru'));
    }

    private function guru(User $user)
    {
        $mapelIds = $user->mapelIdsKelola() ?? [];
        $ujianQuery = fn () => Ujian::whereIn('mapel_id', $mapelIds);

        $stat = [
            'mapel' => count($mapelIds),
            'ujian' => $ujianQuery()->count(),
            'ujian_aktif' => $ujianQuery()->where('is_active', true)
                ->where('waktu_mulai', '<=', now())->where('waktu_selesai', '>=', now())->count(),
            'peserta' => UjianPeserta::whereHas('ujian', fn ($q) => $q->whereIn('mapel_id', $mapelIds))
                ->where('status', 'selesai')->count(),
        ];

        $mapel = $user->mapelDiampu()->withCount(['soal', 'ujian'])->get();

        $ujianTerbaru = Ujian::with('mapel', 'kelas', 'pembuat')->withCount(['soal', 'peserta'])
            ->whereIn('mapel_id', $mapelIds)->latest('waktu_mulai')->limit(6)->get();

        $hasilTerbaru = UjianPeserta::with('ujian.mapel', 'user.kelas')
            ->whereHas('ujian', fn ($q) => $q->whereIn('mapel_id', $mapelIds))
            ->where('status', 'selesai')->latest('selesai_at')->limit(8)->get();

        return view('dashboard.guru', compact('user', 'stat', 'mapel', 'ujianTerbaru', 'hasilTerbaru'));
    }

    private function siswa(User $user)
    {
        $user->load('kelas.jurusan');

        $attempts = UjianPeserta::with('ujian.mapel')
            ->where('user_id', $user->id)->get()->keyBy('ujian_id');

        $ujianKelas = Ujian::with('mapel')->withCount('soal')
            ->untukSiswa($user)
            ->where('waktu_selesai', '>=', now()->subDay())
            ->orderBy('waktu_mulai')->get();

        // Ujian yang masih bisa/akan dikerjakan
        $tersedia = $ujianKelas->filter(function ($u) use ($attempts) {
            $a = $attempts->get($u->id);

            return ($a && ! $a->isSelesai()) || (! $a && $u->waktu_selesai->isFuture());
        })->values();

        $selesai = $attempts->filter(fn ($a) => $a->isSelesai());

        $stat = [
            'diikuti' => $selesai->count(),
            'rata' => $selesai->count() ? round((float) $selesai->avg('nilai'), 1) : null,
            'tuntas' => $selesai->filter(fn ($a) => $a->isTuntas())->count(),
            'tersedia' => $tersedia->count(),
        ];

        $riwayat = $selesai->sortByDesc('selesai_at')->take(5)->values();

        return view('dashboard.siswa', compact('user', 'tersedia', 'attempts', 'stat', 'riwayat'));
    }

    private function tendik(User $user)
    {
        $tugasPengawasan = PengawasJadwal::with(['paket', 'ruang'])
            ->where('pengawas_id', $user->id)
            ->whereDate('tanggal', '>=', now()->subDays(14)->toDateString())
            ->orderBy('tanggal')
            ->get();

        return view('dashboard.tendik', compact('user', 'tugasPengawasan'));
    }
}

