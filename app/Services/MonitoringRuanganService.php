<?php

namespace App\Services;

use App\Models\PaketUjian;
use App\Models\PengawasJadwal;
use App\Models\RuangUjian;
use App\Models\UjianPeserta;
use App\Models\User;
use Illuminate\Support\Collection;

class MonitoringRuanganService
{
    /**
     * Nama Fungsi: bangunRingkasanMonitoring
     * Algoritma:
     * 1. Ambil seluruh tanggal pelaksanaan pada paket ujian dan tentukan tanggal aktif (pilihan -> hari ini -> tanggal pertama).
     * 2. Muat semua ujian pada paket di tanggal aktif beserta mapel & kelas; saring ke satu ujian bila filter `ujianId` valid.
     * 3. Muat seluruh ruang ujian beserta daftar siswa (urut nomor kursi lalu nama) & jadwal pengawas pada tanggal aktif.
     * 4. Muat seluruh record pengerjaan (`UjianPeserta`) untuk ujian target & siswa di ruang paket, lalu kelompokkan per `user_id`.
     * 5. Hitung statistik per ruangan dengan `hitungStatistikRuangan()`, lalu agregasikan KPI global & diagram persentase.
     */
    public function bangunRingkasanMonitoring(PaketUjian $paket, ?string $tanggal = null, ?int $ujianId = null): array
    {
        $tanggalList = $paket->tanggalPelaksanaan();
        $hariIni = now()->toDateString();

        if ($tanggal && in_array($tanggal, $tanggalList, true)) {
            $tanggalAktif = $tanggal;
        } elseif (in_array($hariIni, $tanggalList, true)) {
            $tanggalAktif = $hariIni;
        } elseif (! empty($tanggalList)) {
            $tanggalAktif = $tanggalList[0];
        } else {
            $tanggalAktif = $hariIni;
        }

        $ujianHari = $paket->ujian()
            ->with(['mapel', 'kelas'])
            ->whereDate('waktu_mulai', $tanggalAktif)
            ->orderBy('waktu_mulai')
            ->get();

        $ujianTerpilih = ($ujianId && $ujianHari->contains('id', $ujianId))
            ? $ujianHari->firstWhere('id', $ujianId)
            : null;

        // $ujianId === 0 berarti "Semua Mapel"; null berarti otomatis mengikuti jam pelaksanaan.
        $otomatis = $ujianId === null && $tanggalAktif === $hariIni;
        if ($ujianTerpilih) {
            $ujianTarget = collect([$ujianTerpilih]);
        } elseif ($otomatis && $ujianHari->isNotEmpty()) {
            $ujianTarget = $this->pilihUjianBerdasarkanJam($ujianHari);
        } else {
            $ujianTarget = $ujianHari;
        }
        $ujianTargetIds = $ujianTarget->pluck('id')->all();

        $ruangList = $paket->ruang()
            ->with(['siswa' => fn ($q) => $q->with('kelas.jurusan')->orderBy('ruang_ujian_siswa.no_kursi')->orderBy('users.name')])
            ->get();

        $pengawasPerRuang = PengawasJadwal::with(['pengawas', 'pengawasSemula'])
            ->where('paket_ujian_id', $paket->id)
            ->whereDate('tanggal', $tanggalAktif)
            ->get()
            ->keyBy('ruang_ujian_id');

        $semuaSiswaIds = $ruangList->flatMap(fn (RuangUjian $r) => $r->siswa->pluck('id'))->unique()->values()->all();

        $attemptsByUser = (! empty($ujianTargetIds) && ! empty($semuaSiswaIds))
            ? UjianPeserta::with('ujian.mapel')
                ->whereIn('ujian_id', $ujianTargetIds)
                ->whereIn('user_id', $semuaSiswaIds)
                ->orderByDesc('mulai_at')
                ->get()
                ->groupBy('user_id')
            : collect();

        $daftarRuangan = [];
        $global = [
            'total_ruangan' => $ruangList->count(),
            'ruangan_kosong' => 0,
            'ruangan_berpengawas' => 0,
            'ruangan_tanpa_pengawas' => 0,
            'pengawas_hadir' => 0,
            'pengawas_berhalangan' => 0,
            'total_siswa' => 0,
            'hadir' => 0,
            'sedang_mengerjakan' => 0,
            'sudah_selesai' => 0,
            'belum_mulai' => 0,
            'belum_selesai' => 0,
            'total_pelanggaran' => 0,
        ];

        foreach ($ruangList as $ruang) {
            $statRuang = $this->hitungStatistikRuangan(
                $ruang,
                $pengawasPerRuang->get($ruang->id),
                $attemptsByUser,
                $ujianTarget
            );
            $daftarRuangan[] = $statRuang;

            if ($statRuang['status_kotak']['is_kosong']) {
                $global['ruangan_kosong']++;
            }
            if ($statRuang['status_kotak']['warna'] === 'hijau') {
                $global['ruangan_berpengawas']++;
            } else {
                $global['ruangan_tanpa_pengawas']++;
            }
            if ($statRuang['status_kotak']['kode'] === 'hadir') {
                $global['pengawas_hadir']++;
            } elseif ($statRuang['status_kotak']['kode'] === 'berhalangan') {
                $global['pengawas_berhalangan']++;
            }

            $global['total_siswa'] += $statRuang['total_siswa'];
            $global['hadir'] += $statRuang['hadir'];
            $global['sedang_mengerjakan'] += $statRuang['sedang_mengerjakan'];
            $global['sudah_selesai'] += $statRuang['sudah_selesai'];
            $global['belum_mulai'] += $statRuang['belum_mulai'];
            $global['belum_selesai'] += $statRuang['belum_selesai'];
            $global['total_pelanggaran'] += $statRuang['total_pelanggaran'];
        }

        $global['diagram'] = $this->hitungPersentaseDiagram(
            $global['total_siswa'],
            $global['sudah_selesai'],
            $global['sedang_mengerjakan'],
            $global['belum_mulai']
        );

        return [
            'tanggal_list' => $tanggalList,
            'tanggal_aktif' => $tanggalAktif,
            'ujian_hari' => $ujianHari,
            'ujian_terpilih_id' => $ujianTerpilih?->id,
            'mode_otomatis' => $otomatis,
            'ujian_target_ids' => $ujianTarget->pluck('id')->all(),
            'global' => $global,
            'ruangan' => $daftarRuangan,
            'diperbarui_pada' => now()->format('H:i:s'),
        ];
    }

    /**
     * Nama Fungsi: pilihUjianBerdasarkanJam
     * Algoritma: Pilih ujian yang sedang berlangsung; bila tidak ada, ambil sesi terakhir yang sudah dimulai;
     * bila belum ada yang dimulai, ambil sesi paling awal hari itu.
     */
    private function pilihUjianBerdasarkanJam(Collection $ujianHari): Collection
    {
        $now = now();
        $berjalan = $ujianHari->filter(fn ($u) => $u->waktu_mulai && $u->waktu_selesai
            && $now->gte($u->waktu_mulai) && $now->lte($u->waktu_selesai));
        if ($berjalan->isNotEmpty()) {
            return $berjalan->values();
        }

        $sudahMulai = $ujianHari->filter(fn ($u) => $u->waktu_mulai && $now->gte($u->waktu_mulai));
        $acuan = $sudahMulai->isNotEmpty()
            ? $sudahMulai->max('waktu_mulai')
            : $ujianHari->min('waktu_mulai');

        return $ujianHari->filter(fn ($u) => $u->waktu_mulai && $u->waktu_mulai->equalTo($acuan))->values();
    }

    /**
     * Nama Fungsi: hitungStatistikRuangan
     * Algoritma:
     * 1. Tentukan warna kotak & status pengawas via `tentukanStatusKotakRuangan()`.
     * 2. Evaluasi seluruh siswa di ruangan lewat `klasifikasiStatusPeserta()` agar tiap siswa masuk tepat 1 status.
     * 3. Akumulasi jumlah hadir, sedang mengerjakan, sudah selesai, belum mulai, belum selesai, dan pelanggaran.
     * 4. Hitung persentase & gradien diagram via `hitungPersentaseDiagram()`.
     */
    public function hitungStatistikRuangan(
        RuangUjian $ruang,
        ?PengawasJadwal $pengawasJadwal,
        Collection $attemptsByUser,
        Collection $ujianTarget
    ): array {
        $totalSiswa = $ruang->siswa->count();
        $statusKotak = $this->tentukanStatusKotakRuangan($totalSiswa, $pengawasJadwal);

        $peserta = [];
        $sedangMengerjakan = 0;
        $sudahSelesai = 0;
        $belumMulai = 0;
        $totalPelanggaran = 0;

        foreach ($ruang->siswa as $siswa) {
            $detail = $this->klasifikasiStatusPeserta(
                $siswa,
                $attemptsByUser->get($siswa->id, collect()),
                $ujianTarget
            );
            $peserta[] = $detail;

            if ($detail['status'] === 'sedang_mengerjakan') {
                $sedangMengerjakan++;
            } elseif ($detail['status'] === 'sudah_selesai') {
                $sudahSelesai++;
            } else {
                $belumMulai++;
            }
            $totalPelanggaran += $detail['pelanggaran'];
        }

        $hadir = $sedangMengerjakan + $sudahSelesai;
        $belumSelesai = $sedangMengerjakan + $belumMulai;

        return [
            'id' => $ruang->id,
            'nama' => $ruang->nama,
            'kapasitas' => (int) $ruang->kapasitas,
            'kelas_ringkas' => $ruang->siswa->pluck('kelas.nama')->filter()->unique()->values()->implode(', '),
            'status_kotak' => $statusKotak,
            'pengawas' => $pengawasJadwal ? [
                'nama' => $pengawasJadwal->pengawas?->name ?? '-',
                'username' => $pengawasJadwal->pengawas?->username ?? '-',
                'pengganti_dari' => $pengawasJadwal->pengawasSemula?->name,
                'status' => $pengawasJadwal->status,
                'absen_at' => $pengawasJadwal->absen_at?->format('H:i'),
                'catatan' => $pengawasJadwal->catatan,
            ] : null,
            'total_siswa' => $totalSiswa,
            'hadir' => $hadir,
            'sedang_mengerjakan' => $sedangMengerjakan,
            'sudah_selesai' => $sudahSelesai,
            'belum_mulai' => $belumMulai,
            'belum_selesai' => $belumSelesai,
            'total_pelanggaran' => $totalPelanggaran,
            'diagram' => $this->hitungPersentaseDiagram($totalSiswa, $sudahSelesai, $sedangMengerjakan, $belumMulai),
            'peserta' => $peserta,
        ];
    }

    /**
     * Nama Fungsi: klasifikasiStatusPeserta
     * Algoritma:
     * 1. Cari ujian target yang ditujukan bagi kelas siswa; bila tidak ada kecocokan kelas, gunakan seluruh ujian target sebagai fallback.
     * 2. Saring record `UjianPeserta` milik siswa untuk ujian relevan.
     * 3. Prioritas status saling-lepas:
     *    - Jika ada pengerjaan berstatus `berlangsung` dan belum melewati `batas_at + 15 detik` => `sedang_mengerjakan`.
     *    - Jika ada pengerjaan berstatus `selesai` (atau `berlangsung` yang telah melewati batas waktu) => `sudah_selesai`.
     *    - Jika belum ada record sama sekali => `belum_mulai`.
     */
    public function klasifikasiStatusPeserta(User $siswa, Collection $attemptsSiswa, Collection $ujianTarget): array
    {
        $ujianRelevan = $ujianTarget->filter(fn ($u) => $u->kelas->contains('id', $siswa->kelas_id))->values();
        if ($ujianRelevan->isEmpty()) {
            $ujianRelevan = $ujianTarget;
        }
        $relevanIds = $ujianRelevan->pluck('id')->all();

        $attempts = $attemptsSiswa->filter(fn (UjianPeserta $a) => in_array($a->ujian_id, $relevanIds, true))->values();

        $sedang = $attempts->first(
            fn (UjianPeserta $a) => $a->status === 'berlangsung' && $a->batas_at && now()->lte($a->batas_at->copy()->addSeconds(15))
        );
        $selesai = $attempts->first(
            fn (UjianPeserta $a) => $a->status === 'selesai'
                || ($a->status === 'berlangsung' && $a->batas_at && now()->gt($a->batas_at->copy()->addSeconds(15)))
        );

        $aktif = $sedang ?? $selesai;

        if ($sedang) {
            $status = 'sedang_mengerjakan';
            $statusLabel = 'Sedang Mengerjakan';
        } elseif ($selesai) {
            $status = 'sudah_selesai';
            $statusLabel = 'Sudah Selesai';
        } else {
            $status = 'belum_mulai';
            $statusLabel = 'Belum Mulai';
        }

        $namaMapel = $aktif?->ujian?->mapel?->nama
            ?? $aktif?->ujian?->judul
            ?? ($ujianRelevan->first()?->mapel?->nama ?? '-');

        return [
            'id' => $siswa->id,
            'name' => $siswa->name,
            'username' => $siswa->username,
            'kelas' => $siswa->kelas?->nama ?? '-',
            'no_kursi' => $siswa->pivot?->no_kursi ?? '-',
            'status' => $status,
            'status_label' => $statusLabel,
            'hadir' => $status !== 'belum_mulai',
            'mapel' => $namaMapel,
            'mulai_at' => $aktif?->mulai_at?->format('H:i'),
            'selesai_at' => $aktif?->selesai_at?->format('H:i'),
            'sisa_menit' => $sedang ? (int) ceil($sedang->sisaDetik() / 60) : null,
            'pelanggaran' => (int) $attempts->sum('pelanggaran'),
            'nilai' => $selesai && $selesai->nilai !== null ? (float) $selesai->nilai : null,
            'ip_address' => $aktif?->ip_address,
        ];
    }

    /**
     * Nama Fungsi: tentukanStatusKotakRuangan
     * Algoritma:
     * 1. Cek apakah ruangan belum diisi siswa (`totalSiswa === 0`) -> tandai `is_kosong = true`.
     * 2. Jika ada pengawas dengan status `hadir` => kotak `hijau`, kode `hadir`.
     * 3. Jika ada pengawas dengan status `belum` => kotak `hijau`, kode `terjadwal`.
     * 4. Jika ada pengawas dengan status `tidak_hadir` => kotak `merah`, kode `berhalangan`.
     * 5. Jika tidak ada pengawas sama sekali => kotak `merah`, kode `tanpa_pengawas`.
     */
    public function tentukanStatusKotakRuangan(int $totalSiswa, ?PengawasJadwal $pengawasJadwal): array
    {
        $isKosong = $totalSiswa === 0;

        if ($pengawasJadwal && $pengawasJadwal->status === 'hadir') {
            return [
                'warna' => 'hijau',
                'kode' => 'hadir',
                'label' => 'Ada Pengawas (Hadir)',
                'is_kosong' => $isKosong,
            ];
        }

        if ($pengawasJadwal && $pengawasJadwal->status === 'belum') {
            return [
                'warna' => 'hijau',
                'kode' => 'terjadwal',
                'label' => 'Ada Pengawas (Belum Absen)',
                'is_kosong' => $isKosong,
            ];
        }

        if ($pengawasJadwal && $pengawasJadwal->status === 'tidak_hadir') {
            return [
                'warna' => 'merah',
                'kode' => 'berhalangan',
                'label' => 'Pengawas Berhalangan',
                'is_kosong' => $isKosong,
            ];
        }

        return [
            'warna' => 'merah',
            'kode' => 'tanpa_pengawas',
            'label' => 'Belum Ada Pengawas',
            'is_kosong' => $isKosong,
        ];
    }

    /**
     * Nama Fungsi: hitungPersentaseDiagram
     * Algoritma:
     * 1. Bila total peserta = 0, kembalikan seluruh persentase = 0 dan stop sudut = 0.
     * 2. Hitung persentase selesai, mengerjakan, belum mulai, hadir, dan belum selesai (pembulatan 1 desimal).
     * 3. Hitung titik akumulasi persentase (`stop_selesai`, `stop_mengerjakan`) untuk CSS `conic-gradient`.
     */
    public function hitungPersentaseDiagram(int $total, int $selesai, int $mengerjakan, int $belumMulai): array
    {
        if ($total <= 0) {
            return [
                'pct_selesai' => 0.0,
                'pct_mengerjakan' => 0.0,
                'pct_belum_mulai' => 0.0,
                'pct_hadir' => 0.0,
                'pct_belum_selesai' => 0.0,
                'stop_selesai' => 0.0,
                'stop_mengerjakan' => 0.0,
            ];
        }

        $pctSelesai = round(($selesai / $total) * 100, 1);
        $pctMengerjakan = round(($mengerjakan / $total) * 100, 1);
        $pctBelumMulai = max(0.0, round(100 - $pctSelesai - $pctMengerjakan, 1));
        $pctHadir = round((($selesai + $mengerjakan) / $total) * 100, 1);
        $pctBelumSelesai = round((($mengerjakan + $belumMulai) / $total) * 100, 1);

        return [
            'pct_selesai' => $pctSelesai,
            'pct_mengerjakan' => $pctMengerjakan,
            'pct_belum_mulai' => $pctBelumMulai,
            'pct_hadir' => $pctHadir,
            'pct_belum_selesai' => $pctBelumSelesai,
            'stop_selesai' => $pctSelesai,
            'stop_mengerjakan' => min(100.0, round($pctSelesai + $pctMengerjakan, 1)),
        ];
    }
}
