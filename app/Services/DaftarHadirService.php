<?php

namespace App\Services;

use App\Models\Jurusan;
use App\Models\KehadiranUjian;
use App\Models\PaketUjian;
use App\Models\PengawasJadwal;
use App\Models\RuangUjian;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Models\User;
use Illuminate\Support\Collection;

class DaftarHadirService
{
    /**
     * Nama Fungsi: bangunDataRuangan
     * Algoritma:
     * 1. Muat ujian pada paket untuk tanggal terpilih (atau saring satu ujian bila `$ujianId` diisi) lengkap dengan mapel, kelas, eskul, dan peserta perorangan.
     * 2. Muat data pengerjaan (`UjianPeserta`) dan status manual (`KehadiranUjian` bila tabel tersedia) untuk seluruh siswa dalam `$ruangList`, diindeks `ujian_id|user_id`.
     * 3. Kelompokkan ujian ke kolom mata pelajaran terurut kronologis (`kelompokkanKolomMapel()`).
     * 4. Untuk tiap ruangan, saring kolom mapel relevan (fallback ke seluruh kolom hari itu bila kosong) lalu evaluasi setiap siswa per kolom mapel (`Hadir`, `Sakit`, `Izin`, `Alfa`, atau `–`), sekaligus bangun daftar baris gabungan seluruh ruangan.
     */
    public function bangunDataRuangan(
        PaketUjian $paket,
        string $tanggal,
        Collection $ruangList,
        ?int $ujianId = null
    ): array {
        $ruangValid = $ruangList->filter()->values();
        $ujianHari = $this->muatUjianTanggal($paket, $tanggal, $ujianId);

        $semuaSiswaIds = $ruangValid->flatMap(fn (RuangUjian $r) => $r->siswa->pluck('id'))
            ->unique()->values()->all();
        $ujianIds = $ujianHari->pluck('id')->all();

        [$attemptsMap, $manualMap] = $this->muatStatusPengerjaanDanManual($ujianIds, $semuaSiswaIds);

        $pengawasPerRuang = $tanggal !== ''
            ? PengawasJadwal::with(['pengawas', 'pengawasSemula'])
                ->where('paket_ujian_id', $paket->id)
                ->whereDate('tanggal', $tanggal)
                ->get()
                ->keyBy('ruang_ujian_id')
            : collect();

        $kolomSemua = $this->kelompokkanKolomMapel($ujianHari);
        $perRuang = [];
        $barisSemua = [];

        foreach ($ruangValid as $ruang) {
            $siswaRuang = $ruang->siswa;
            $siswaIdsRuang = $siswaRuang->pluck('id')->filter()->unique()->values();
            $kelasIdsRuang = $siswaRuang->pluck('kelas_id')->filter()->unique()->values();

            $kolomRuang = collect($kolomSemua)->filter(function (array $kol) use ($siswaIdsRuang, $kelasIdsRuang) {
                return $kol['ujian_list']->contains(
                    fn (Ujian $u) => $u->diikutiOlehKelompok($siswaIdsRuang, $kelasIdsRuang)
                );
            })->values()->all();

            if (empty($kolomRuang)) {
                $kolomRuang = $kolomSemua;
            }

            $barisRuang = [];
            foreach ($siswaRuang as $siswa) {
                $selRuang = $this->bangunSelBaris($siswa, $kolomRuang, $attemptsMap, $manualMap);
                $barisRuang[] = [
                    'siswa' => $siswa,
                    'kelas_nama' => $siswa->kelas?->nama ?? '-',
                    'ruang_id' => $ruang->id,
                    'ruang_nama' => $ruang->nama,
                    'no_kursi' => $siswa->pivot?->no_kursi ?? null,
                    'sel' => $selRuang,
                ];

                $selSemua = count($kolomRuang) === count($kolomSemua)
                    ? $selRuang
                    : $this->bangunSelBaris($siswa, $kolomSemua, $attemptsMap, $manualMap);

                $barisSemua[] = [
                    'siswa' => $siswa,
                    'kelas_nama' => $siswa->kelas?->nama ?? '-',
                    'ruang_id' => $ruang->id,
                    'ruang_nama' => $ruang->nama,
                    'no_kursi' => $siswa->pivot?->no_kursi ?? null,
                    'sel' => $selSemua,
                ];
            }

            $perRuang[] = [
                'ruang' => $ruang,
                'pengawas' => $pengawasPerRuang->get($ruang->id),
                'kolom' => $kolomRuang,
                'baris' => $barisRuang,
                'ringkasan' => $this->hitungRingkasanBaris($barisRuang, $kolomRuang),
            ];
        }

        return [
            'tanggal' => $tanggal,
            'ujian_hari' => $ujianHari,
            'kolom_semua' => $kolomSemua,
            'baris_semua' => $barisSemua,
            'per_ruang' => $perRuang,
            'ringkasan_semua' => $this->hitungRingkasanBaris($barisSemua, $kolomSemua),
        ];
    }

    /**
     * Nama Fungsi: bangunDataPerKelas
     * Algoritma: Menyusun struktur daftar hadir berkolom mata pelajaran per Kelas (digunakan bila Admin memilih mode cetak Per Kelas).
     */
    public function bangunDataPerKelas(
        ?PaketUjian $paket,
        string $tanggal,
        Collection $kelasList,
        Collection $siswaPerKelas,
        ?int $ujianId = null
    ): array {
        $ujianHari = $paket ? $this->muatUjianTanggal($paket, $tanggal, $ujianId) : collect();
        $semuaSiswaIds = $siswaPerKelas->flatten(1)->pluck('id')->unique()->values()->all();
        $ujianIds = $ujianHari->pluck('id')->all();

        [$attemptsMap, $manualMap] = $this->muatStatusPengerjaanDanManual($ujianIds, $semuaSiswaIds);
        $kolomSemua = $this->kelompokkanKolomMapel($ujianHari);

        $perKelas = [];
        foreach ($kelasList as $kelas) {
            $siswaKelas = $siswaPerKelas->get($kelas->id, collect());
            $siswaIds = $siswaKelas->pluck('id')->unique()->values();
            $kelasIds = collect([$kelas->id]);

            $kolomKelas = collect($kolomSemua)->filter(function (array $kol) use ($siswaIds, $kelasIds) {
                return $kol['ujian_list']->contains(
                    fn (Ujian $u) => $u->diikutiOlehKelompok($siswaIds, $kelasIds)
                );
            })->values()->all();

            if (empty($kolomKelas)) {
                $kolomKelas = $kolomSemua;
            }

            $baris = [];
            foreach ($siswaKelas as $siswa) {
                $baris[] = [
                    'siswa' => $siswa,
                    'kelas_nama' => $kelas->nama,
                    'ruang_id' => null,
                    'ruang_nama' => '-',
                    'no_kursi' => null,
                    'sel' => $this->bangunSelBaris($siswa, $kolomKelas, $attemptsMap, $manualMap),
                ];
            }

            $perKelas[] = [
                'kelas' => $kelas,
                'kolom' => $kolomKelas,
                'baris' => $baris,
                'ringkasan' => $this->hitungRingkasanBaris($baris, $kolomKelas),
            ];
        }

        return [
            'tanggal' => $tanggal,
            'ujian_hari' => $ujianHari,
            'kolom_semua' => $kolomSemua,
            'per_kelas' => $perKelas,
        ];
    }

    /**
     * Nama Fungsi: simpanStatusManual
     * Algoritma:
     * 1. Validasi keberadaan tabel `kehadiran_ujian`.
     * 2. Iterasi input `status[user_id][ujian_id]`; hanya izinkan siswa dalam `$allowedUserIds` dan ujian dalam `$allowedUjianIds`.
     * 3. Jika bernilai kosong atau `otomatis`, hapus override manual agar status kembali mengikuti pengerjaan ujian siswa; jika `hadir/sakit/izin/alfa`, simpan via `updateOrCreate`.
     */
    public function simpanStatusManual(
        array $inputStatus,
        Collection $allowedUserIds,
        Collection $ujianTanggalMap,
        ?int $paketId,
        ?int $ruangIdDefault,
        array $userRuangMap,
        int $pencatatId,
        string $tanggalDefault
    ): void {
        if (! KehadiranUjian::punyaTabel()) {
            return;
        }

        $validStatus = array_keys(KehadiranUjian::STATUS);

        foreach ($inputStatus as $uidRaw => $perUjian) {
            $uid = (int) $uidRaw;
            if (! is_array($perUjian) || ! $allowedUserIds->contains($uid)) {
                continue;
            }

            foreach ($perUjian as $ujianIdRaw => $nilai) {
                $ujianId = (int) $ujianIdRaw;
                if (! $ujianTanggalMap->has($ujianId)) {
                    continue;
                }

                $nilai = trim((string) $nilai);
                if ($nilai === '' || $nilai === 'otomatis') {
                    KehadiranUjian::where('ujian_id', $ujianId)->where('user_id', $uid)->delete();
                    continue;
                }

                if (! in_array($nilai, $validStatus, true)) {
                    continue;
                }

                $ujianObj = $ujianTanggalMap->get($ujianId);
                $tgl = $ujianObj?->waktu_mulai?->toDateString() ?: $tanggalDefault;

                KehadiranUjian::updateOrCreate(
                    ['ujian_id' => $ujianId, 'user_id' => $uid],
                    [
                        'paket_ujian_id' => $paketId,
                        'ruang_ujian_id' => $ruangIdDefault ?: ($userRuangMap[$uid] ?? null),
                        'tanggal' => $tgl,
                        'status' => $nilai,
                        'dicatat_oleh' => $pencatatId,
                    ]
                );
            }
        }
    }

    /**
     * Nama Fungsi: muatUjianTanggal
     * Algoritma: Muat seluruh ujian paket pada `$tanggal` (atau saring satu `$ujianId` bila diberikan) dengan eager load peserta.
     */
    private function muatUjianTanggal(PaketUjian $paket, string $tanggal, ?int $ujianId = null): Collection
    {
        if ($tanggal === '' && ! $ujianId) {
            return collect();
        }

        $with = ['mapel', 'kelas'];
        if (Ujian::punyaTabelEskul()) {
            $with[] = 'eskul.siswa';
        }
        if (Ujian::punyaTabelUjianSiswa()) {
            $with[] = 'siswaPeserta';
        }

        return $paket->ujian()
            ->with($with)
            ->when($ujianId, fn ($q) => $q->where('id', $ujianId))
            ->when($tanggal !== '', fn ($q) => $q->whereDate('waktu_mulai', $tanggal))
            ->orderBy('waktu_mulai')
            ->get();
    }

    /**
     * Nama Fungsi: muatStatusPengerjaanDanManual
     * Algoritma: Ambil seluruh record `UjianPeserta` dan `KehadiranUjian` terkait dalam 2 query datar lalu indeks berdasarkan `ujian_id|user_id`.
     */
    private function muatStatusPengerjaanDanManual(array $ujianIds, array $siswaIds): array
    {
        if (empty($ujianIds) || empty($siswaIds)) {
            return [collect(), collect()];
        }

        $attemptsMap = UjianPeserta::whereIn('ujian_id', $ujianIds)
            ->whereIn('user_id', $siswaIds)
            ->get()
            ->keyBy(fn (UjianPeserta $p) => $p->ujian_id . '|' . $p->user_id);

        $manualMap = KehadiranUjian::punyaTabel()
            ? KehadiranUjian::whereIn('ujian_id', $ujianIds)
                ->whereIn('user_id', $siswaIds)
                ->get()
                ->keyBy(fn (KehadiranUjian $k) => $k->ujian_id . '|' . $k->user_id)
            : collect();

        return [$attemptsMap, $manualMap];
    }

    /**
     * Nama Fungsi: kelompokkanKolomMapel
     * Algoritma: Mengelompokkan beberapa jadwal ujian yang bernama mapel sama (mis. beda tingkat kelas pada hari yang sama) menjadi satu kolom mata pelajaran yang ringkas.
     */
    private function kelompokkanKolomMapel(Collection $ujianList): array
    {
        $kolom = [];

        foreach ($ujianList as $u) {
            $nama = trim((string) ($u->mapel?->nama ?? $u->judul));
            $key = 'm_' . mb_strtolower($nama);

            if (! isset($kolom[$key])) {
                $kolom[$key] = [
                    'key' => $key,
                    'label' => $nama,
                    'kode' => $u->mapel?->kode ?? $u->kode,
                    'waktu_mulai' => $u->waktu_mulai?->format('H.i'),
                    'waktu_selesai' => $u->waktu_selesai?->format('H.i'),
                    'ujian_list' => collect(),
                ];
            }

            $kolom[$key]['ujian_list']->push($u);
        }

        return array_values($kolom);
    }

    /**
     * Nama Fungsi: bangunSelBaris
     * Algoritma: Untuk satu siswa, petakan masing-masing kolom mapel ke ujian yang diikuti siswa lalu evaluasi status kehadiran dan pengerjaan live-nya.
     */
    private function bangunSelBaris(User $siswa, array $kolom, Collection $attemptsMap, Collection $manualMap): array
    {
        $sel = [];
        foreach ($kolom as $kol) {
            $ujianSiswa = $kol['ujian_list']->first(fn (Ujian $u) => $this->siswaTerdaftarPadaUjian($siswa, $u));
            $sel[$kol['key']] = $this->evaluasiSel($siswa, $ujianSiswa, $attemptsMap, $manualMap);
        }

        return $sel;
    }

    /**
     * Nama Fungsi: siswaTerdaftarPadaUjian
     * Algoritma: Cek secara in-memory pada relasi yang sudah di-eager-load apakah `$siswa` termasuk target ujian via kelas, peserta perorangan, atau anggota eskul.
     */
    private function siswaTerdaftarPadaUjian(User $siswa, Ujian $ujian): bool
    {
        if ($siswa->kelas_id && $ujian->kelas->contains('id', $siswa->kelas_id)) {
            return true;
        }

        if (Ujian::punyaTabelUjianSiswa() && $ujian->relationLoaded('siswaPeserta') && $ujian->siswaPeserta->contains('id', $siswa->id)) {
            return true;
        }

        if (Ujian::punyaTabelEskul() && $ujian->relationLoaded('eskul')) {
            foreach ($ujian->eskul as $es) {
                if ($es->relationLoaded('siswa') && $es->siswa->contains('id', $siswa->id)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Nama Fungsi: evaluasiSel
     * Algoritma:
     * 1. Jika tidak ada ujian wajib untuk siswa pada kolom mapel ini, tandai `tidak_ikut` (`–`).
     * 2. Baca status live pengerjaan (`selesai`, `mengerjakan`, atau `belum`) dari `UjianPeserta`.
     * 3. Gunakan status manual bila ada; jika belum disetel pengawas, anggap `hadir` bila siswa sudah memulai/menyelesaikan ujian dan `alfa` bila belum masuk.
     */
    private function evaluasiSel(User $siswa, ?Ujian $ujian, Collection $attemptsMap, Collection $manualMap): array
    {
        if (! $ujian) {
            return [
                'wajib' => false,
                'ujian_id' => null,
                'status' => 'tidak_ikut',
                'label' => '–',
                'live' => 'tidak_ikut',
                'manual' => null,
                'pelanggaran' => 0,
            ];
        }

        $kunci = $ujian->id . '|' . $siswa->id;
        /** @var UjianPeserta|null $attempt */
        $attempt = $attemptsMap->get($kunci);
        /** @var KehadiranUjian|null $manual */
        $manual = $manualMap->get($kunci);

        $live = 'belum';
        if ($attempt) {
            $live = $attempt->isSelesai() ? 'selesai' : 'mengerjakan';
        }

        $status = $manual?->status ?? ($attempt ? 'hadir' : 'alfa');

        return [
            'wajib' => true,
            'ujian_id' => $ujian->id,
            'status' => $status,
            'label' => KehadiranUjian::STATUS[$status] ?? ucfirst($status),
            'live' => $live,
            'manual' => $manual?->status,
            'pelanggaran' => (int) ($attempt?->pelanggaran ?? 0),
        ];
    }

    /**
     * Nama Fungsi: hitungRingkasanBaris
     * Algoritma: Menghitung jumlah siswa hadir, sedang mengerjakan, sudah selesai, belum hadir/alfa, serta statistik hadir/alfa per kolom mapel untuk kotak ringkasan dan berita acara.
     */
    private function hitungRingkasanBaris(array $baris, array $kolom): array
    {
        $totalSiswa = count($baris);
        $hadirMinimalSatu = 0;
        $sedangMengerjakan = 0;
        $sudahSelesai = 0;
        $belumHadir = 0;
        $daftarAlfa = [];
        $perKolom = [];

        foreach ($kolom as $kol) {
            $perKolom[$kol['key']] = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alfa' => 0];
        }

        foreach ($baris as $row) {
            $adaHadir = false;
            $adaMengerjakan = false;
            $adaSelesai = false;
            $semuaNonHadir = true;
            $adaWajib = false;

            foreach ($row['sel'] as $k => $cell) {
                if (! $cell['wajib']) {
                    continue;
                }
                $adaWajib = true;
                if (isset($perKolom[$k][$cell['status']])) {
                    $perKolom[$k][$cell['status']]++;
                }
                if ($cell['status'] === 'hadir') {
                    $adaHadir = true;
                    $semuaNonHadir = false;
                }
                if ($cell['live'] === 'mengerjakan') {
                    $adaMengerjakan = true;
                } elseif ($cell['live'] === 'selesai') {
                    $adaSelesai = true;
                }
            }

            if ($adaHadir) {
                $hadirMinimalSatu++;
            }
            if ($adaMengerjakan) {
                $sedangMengerjakan++;
            } elseif ($adaSelesai) {
                $sudahSelesai++;
            }
            if ($adaWajib && $semuaNonHadir) {
                $belumHadir++;
                $daftarAlfa[] = $row['siswa']->name . ($row['kelas_nama'] !== '-' ? ' (' . $row['kelas_nama'] . ')' : '');
            }
        }

        return [
            'total_siswa' => $totalSiswa,
            'hadir' => $hadirMinimalSatu,
            'sedang_mengerjakan' => $sedangMengerjakan,
            'sudah_selesai' => $sudahSelesai,
            'belum_hadir' => $belumHadir,
            'daftar_tidak_hadir' => $daftarAlfa,
            'per_kolom' => $perKolom,
        ];
    }

    /**
     * Nama Fungsi: daftarKompetensiKeahlian
     * Algoritma: Format seluruh nama jurusan sekolah menjadi teks kapital terpisah koma dan "DAN" untuk kop surat resmi.
     */
    public function daftarKompetensiKeahlian(): string
    {
        $jurusanArr = Jurusan::orderBy('id')->pluck('nama')->map(fn ($n) => mb_strtoupper((string) $n))->all();

        if (count($jurusanArr) > 1) {
            $terakhir = array_pop($jurusanArr);

            return implode(', ', $jurusanArr) . ' DAN ' . $terakhir;
        }

        if (count($jurusanArr) === 1) {
            return $jurusanArr[0];
        }

        return 'TEKNIK KOMPUTER DAN JARINGAN, TEKNIK KENDARAAN RINGAN DAN PERBANKAN';
    }
}
