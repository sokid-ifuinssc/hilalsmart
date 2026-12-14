<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KehadiranUjian;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\PengaturanSekolah;
use App\Models\PengawasJadwal;
use App\Models\RuangUjian;
use App\Models\User;
use App\Services\DaftarHadirService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CetakDokumenController extends Controller
{
    /**
     * Nama Fungsi: index
     * Algoritma:
     * 1. Verifikasi tabel `paket_ujian` tersedia agar aman bila migrasi belum dijalankan.
     * 2. Muat daftar Paket Ujian dan tentukan paket terpilih dari parameter `paket_id` (prioritas paket yang berisi ujian).
     * 3. Kumpulkan ringkasan kesiapan cetak beserta opsi filter untuk 5 dokumen resmi panitia.
     */
    public function index(Request $request)
    {
        if (! Schema::hasTable('paket_ujian')) {
            return redirect()->route('dashboard')
                ->with('error', 'Fitur Paket Ujian belum aktif: jalankan "php artisan migrate --force" di server.');
        }

        $paketList = PaketUjian::withCount(['ujian', 'ruang', 'pengawasJadwal'])
            ->orderByDesc('id')
            ->get();

        $paket = $this->pilihPaketAktif($paketList, $request->input('paket_id'), true);

        $tanggalList = $paket ? $paket->tanggalPelaksanaan() : [];
        $ruangList = $paket ? $paket->ruang()->withCount('siswa')->orderBy('nama')->get() : collect();
        $ujianList = $paket ? $paket->ujian()->with('mapel')->orderBy('waktu_mulai')->get() : collect();
        $totalPesertaRuang = $paket
            ? (int) DB::table('ruang_ujian_siswa')->where('paket_ujian_id', $paket->id)->count()
            : 0;
        $totalPengawasTerjadwal = $paket
            ? (int) PengawasJadwal::where('paket_ujian_id', $paket->id)->count()
            : 0;
        $totalPengawasHadir = $paket
            ? (int) PengawasJadwal::where('paket_ujian_id', $paket->id)->where('status', 'hadir')->count()
            : 0;

        $kelasList = Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get();
        $pengaturan = PengaturanSekolah::semua();

        return view('admin.cetak-dokumen.index', compact(
            'paketList',
            'paket',
            'tanggalList',
            'ruangList',
            'ujianList',
            'totalPesertaRuang',
            'totalPengawasTerjadwal',
            'totalPengawasHadir',
            'kelasList',
            'pengaturan'
        ));
    }

    /**
     * Nama Fungsi: daftarHadir
     * Algoritma:
     * 1. Tentukan paket, mode (`per_ruang`, `rekap_semua`, atau `per_kelas`), ruang/kelas filter, serta tanggal pelaksanaan (otomatis pilih tanggal hari ini/pertama paket kecuali `tanggal=kosong`).
     * 2. Bangun data kehadiran berkolom mata pelajaran via `DaftarHadirService`.
     * 3. Kirim hasil ke view cetak `admin.cetak-dokumen.daftar-hadir` dengan 1 lembar per ruangan (mode `per_ruang`), 1 tabel rekapan seluruh ruangan (mode `rekap_semua`), atau per kelas.
     */
    public function daftarHadir(Request $request, DaftarHadirService $daftarHadirService)
    {
        if (! Schema::hasTable('paket_ujian')) {
            return redirect()->route('dashboard')
                ->with('error', 'Fitur Paket Ujian belum aktif: jalankan "php artisan migrate --force" di server.');
        }

        $paketList = PaketUjian::withCount(['ujian', 'ruang'])->orderByDesc('id')->get();
        $paket = $this->pilihPaketAktif($paketList, $request->input('paket_id'), true);

        $mode = (string) $request->input('mode', '');
        if (! in_array($mode, ['per_ruang', 'rekap_semua', 'per_kelas'], true)) {
            $sumberLegacy = (string) $request->input('sumber', 'ruang');
            $mode = $sumberLegacy === 'kelas' ? 'per_kelas' : 'per_ruang';
        }

        $ruangId = $request->filled('ruang_id') ? (int) $request->input('ruang_id') : null;
        $kelasId = $request->filled('kelas_id') ? (int) $request->input('kelas_id') : null;
        $ujianId = $request->filled('ujian_id') ? (int) $request->input('ujian_id') : null;

        $tanggalList = $paket ? $paket->tanggalPelaksanaan() : [];
        $ujianPaket = $paket ? $paket->ujian()->with('mapel')->orderBy('waktu_mulai')->get() : collect();
        $ujianTerpilih = $ujianId ? $ujianPaket->firstWhere('id', $ujianId) : null;

        $tanggalParam = (string) $request->input('tanggal', '');
        if ($tanggalParam === 'kosong') {
            $tanggal = '';
        } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalParam)) {
            $tanggal = $tanggalParam;
        } elseif ($ujianTerpilih && $ujianTerpilih->waktu_mulai) {
            $tanggal = $ujianTerpilih->waktu_mulai->toDateString();
        } else {
            $hariIni = now()->toDateString();
            $tanggal = in_array($hariIni, $tanggalList, true) ? $hariIni : ($tanggalList[0] ?? '');
        }

        $tanggalSurat = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->input('tanggal_surat', ''))
            ? (string) $request->input('tanggal_surat')
            : ($tanggal !== '' ? $tanggal : now()->toDateString());

        $ruangList = $paket ? $paket->ruang()->withCount('siswa')->orderBy('nama')->get() : collect();
        $kelasList = Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get();

        $halamanList = [];
        $kolomSemua = [];
        $barisSemua = [];
        $ringkasanSemua = [];

        if ($mode !== 'per_kelas' && $paket) {
            $ruangCetak = $paket->ruang()
                ->with(['siswa' => function ($q) {
                    $q->with('kelas.jurusan')
                        ->orderByRaw('COALESCE(ruang_ujian_siswa.no_kursi, 999999)')
                        ->orderBy('users.name');
                }])
                ->when($ruangId, fn ($q) => $q->where('id', $ruangId))
                ->orderBy('nama')
                ->get();

            $hasil = $daftarHadirService->bangunDataRuangan($paket, $tanggal, $ruangCetak, $ujianId);
            $halamanList = $hasil['per_ruang'];
            $kolomSemua = $hasil['kolom_semua'];
            $barisSemua = $hasil['baris_semua'];
            $ringkasanSemua = $hasil['ringkasan_semua'];
        } else {
            $kelasCetak = $kelasList->when($kelasId, fn ($col) => $col->where('id', $kelasId))->values();
            $siswaPerKelas = User::siswa()
                ->where('is_active', true)
                ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
                ->with('kelas.jurusan')
                ->orderBy('name')
                ->get()
                ->groupBy('kelas_id');

            $hasil = $daftarHadirService->bangunDataPerKelas($paket, $tanggal, $kelasCetak, $siswaPerKelas, $ujianId);
            $halamanList = $hasil['per_kelas'];
            $kolomSemua = $hasil['kolom_semua'];
        }

        return view('admin.cetak-dokumen.daftar-hadir', [
            'paketList' => $paketList,
            'paket' => $paket,
            'mode' => $mode,
            'sumber' => $mode === 'per_kelas' ? 'kelas' : 'ruang',
            'ruangId' => $ruangId,
            'kelasId' => $kelasId,
            'tanggal' => $tanggal,
            'tanggalKosong' => $tanggalParam === 'kosong',
            'ujianId' => $ujianId,
            'ujianTerpilih' => $ujianTerpilih,
            'tanggalSurat' => $tanggalSurat,
            'ruangList' => $ruangList,
            'kelasList' => $kelasList,
            'tanggalList' => $tanggalList,
            'ujianPaket' => $ujianPaket,
            'halamanList' => $halamanList,
            'kolomSemua' => $kolomSemua,
            'barisSemua' => $barisSemua,
            'ringkasanSemua' => $ringkasanSemua,
            'pengaturan' => PengaturanSekolah::semua(),
            'kompetensi' => $daftarHadirService->daftarKompetensiKeahlian(),
            'modePengawas' => false,
            'kembaliUrl' => route('admin.cetak-dokumen.index', $paket ? ['paket_id' => $paket->id] : []),
        ]);
    }

    /**
     * Nama Fungsi: rekapKehadiran
     * Algoritma:
     * 1. Muat daftar Paket Ujian dan pilih paket aktif, tanggal pelaksanaan, serta filter ruangan opsional.
     * 2. Bangun matriks rekapan seluruh ruangan & kolom mata pelajaran melalui `DaftarHadirService`.
     * 3. Tampilkan rekapan lengkap Admin/Superadmin beserta opsi penyesuaian status manual dan tombol cetak 1 lembar/ruang maupun rekapan semua ruangan.
     */
    public function rekapKehadiran(Request $request, DaftarHadirService $daftarHadirService)
    {
        if (! Schema::hasTable('paket_ujian')) {
            return redirect()->route('dashboard')
                ->with('error', 'Fitur Paket Ujian belum aktif: jalankan "php artisan migrate --force" di server.');
        }

        $paketList = PaketUjian::withCount(['ujian', 'ruang'])->orderByDesc('id')->get();
        $paket = $this->pilihPaketAktif($paketList, $request->input('paket_id'), true);

        $tanggalList = $paket ? $paket->tanggalPelaksanaan() : [];
        $tanggalParam = (string) $request->input('tanggal', '');
        $hariIni = now()->toDateString();
        $tanggal = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalParam)
            ? $tanggalParam
            : (in_array($hariIni, $tanggalList, true) ? $hariIni : ($tanggalList[0] ?? $hariIni));

        $ruangId = $request->filled('ruang_id') ? (int) $request->input('ruang_id') : null;
        $ruangList = $paket ? $paket->ruang()->withCount('siswa')->orderBy('nama')->get() : collect();

        $rekap = [
            'kolom_semua' => [],
            'baris_semua' => [],
            'per_ruang' => [],
            'ringkasan_semua' => ['total_siswa' => 0, 'hadir' => 0, 'sedang_mengerjakan' => 0, 'sudah_selesai' => 0, 'belum_hadir' => 0],
        ];

        if ($paket) {
            $ruangTarget = $paket->ruang()
                ->with(['siswa' => function ($q) {
                    $q->with('kelas.jurusan')
                        ->orderByRaw('COALESCE(ruang_ujian_siswa.no_kursi, 999999)')
                        ->orderBy('users.name');
                }])
                ->when($ruangId, fn ($q) => $q->where('id', $ruangId))
                ->orderBy('nama')
                ->get();

            $rekap = $daftarHadirService->bangunDataRuangan($paket, $tanggal, $ruangTarget);
        }

        return view('admin.cetak-dokumen.rekap-kehadiran', [
            'paketList' => $paketList,
            'paket' => $paket,
            'tanggalList' => $tanggalList,
            'tanggal' => $tanggal,
            'ruangList' => $ruangList,
            'ruangId' => $ruangId,
            'rekap' => $rekap,
            'bisaSimpanKehadiran' => KehadiranUjian::punyaTabel(),
        ]);
    }

    /**
     * Nama Fungsi: simpanKehadiranAdmin
     * Algoritma: Validasi permintaan penyesuaian status kehadiran dari halaman Rekapan Admin/Superadmin dan simpan via `DaftarHadirService::simpanStatusManual()`.
     */
    public function simpanKehadiranAdmin(Request $request, DaftarHadirService $daftarHadirService)
    {
        if (! KehadiranUjian::punyaTabel()) {
            return back()->with('error', 'Tabel kehadiran ujian belum tersedia. Jalankan "php artisan migrate --force" di server.');
        }

        $data = $request->validate([
            'paket_id' => ['required', 'integer', 'exists:paket_ujian,id'],
            'tanggal' => ['required', 'date'],
            'status' => ['nullable', 'array'],
            'status.*' => ['nullable', 'array'],
            'status.*.*' => ['nullable', 'in:otomatis,hadir,sakit,izin,alfa'],
        ]);

        $paket = PaketUjian::findOrFail((int) $data['paket_id']);
        $ruangRows = DB::table('ruang_ujian_siswa')
            ->where('paket_ujian_id', $paket->id)
            ->get(['user_id', 'ruang_ujian_id']);

        $allowedUserIds = $ruangRows->pluck('user_id')->unique()->values();
        $userRuangMap = $ruangRows->pluck('ruang_ujian_id', 'user_id')->all();
        $ujianTanggalMap = $paket->ujian()
            ->whereDate('waktu_mulai', $data['tanggal'])
            ->get()
            ->keyBy('id');

        $daftarHadirService->simpanStatusManual(
            $data['status'] ?? [],
            $allowedUserIds,
            $ujianTanggalMap,
            $paket->id,
            null,
            $userRuangMap,
            $request->user()->id,
            $data['tanggal']
        );

        return back()->with('success', 'Rekapan daftar kehadiran seluruh ruangan berhasil disimpan.');
    }

    /**
     * Nama Fungsi: jadwalPengawas
     * Algoritma:
     * 1. Muat daftar Paket Ujian dan pilih paket yang diminta (atau yang sudah memiliki jadwal pengawas/ujian).
     * 2. Gabungkan tanggal pelaksanaan mapel paket dengan tanggal pengawas yang sudah tersimpan.
     * 3. Susun matriks `tanggal × ruang` beserta ringkasan jam ujian harian serta rekap total tugas masing-masing pengawas.
     */
    public function jadwalPengawas(Request $request, DaftarHadirService $daftarHadirService)
    {
        if (! Schema::hasTable('paket_ujian')) {
            return redirect()->route('dashboard')
                ->with('error', 'Fitur Paket Ujian belum aktif: jalankan "php artisan migrate --force" di server.');
        }

        $paketList = PaketUjian::withCount(['ujian', 'ruang', 'pengawasJadwal'])
            ->orderByDesc('id')
            ->get();
        $paket = $paketList->firstWhere('id', (int) $request->input('paket_id'))
            ?? $paketList->firstWhere('pengawas_jadwal_count', '>', 0)
            ?? $paketList->firstWhere('ujian_count', '>', 0)
            ?? $paketList->first();

        $format = $request->input('format', 'matriks') === 'rincian' ? 'rincian' : 'matriks';
        $tanggalSurat = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->input('tanggal_surat', ''))
            ? (string) $request->input('tanggal_surat')
            : now()->toDateString();

        $pengaturan = PengaturanSekolah::semua();
        $namaPanitia = $request->exists('nama_panitia')
            ? trim((string) $request->input('nama_panitia'))
            : trim((string) ($pengaturan['nama_panitia'] ?? ''));

        $ruangList = collect();
        $tanggalList = [];
        $matriks = [];
        $jamPerHari = [];
        $rekapPengawas = collect();
        $totalHadir = 0;

        if ($paket) {
            $ruangList = $paket->ruang()->withCount('siswa')->orderBy('nama')->get();
            $jadwalSemua = PengawasJadwal::with(['ruang', 'pengawas', 'pengawasSemula'])
                ->where('paket_ujian_id', $paket->id)
                ->orderBy('tanggal')
                ->get();

            $totalHadir = $jadwalSemua->where('status', 'hadir')->count();

            $tanggalList = collect($paket->tanggalPelaksanaan())
                ->merge($jadwalSemua->map(fn ($j) => $j->tanggal?->toDateString())->filter())
                ->unique()
                ->sort()
                ->values()
                ->all();

            foreach ($jadwalSemua as $j) {
                $tgl = $j->tanggal?->toDateString();
                if ($tgl) {
                    $matriks[$tgl][$j->ruang_ujian_id] = $j;
                }
            }

            $jamPerHari = $this->bangunJamPerHari($paket);

            $rekapPengawas = $jadwalSemua
                ->filter(fn ($j) => $j->pengawas !== null)
                ->groupBy('pengawas_id')
                ->map(function (Collection $items) {
                    $guru = $items->first()->pengawas;

                    return [
                        'nama' => $guru->name,
                        'username' => $guru->username,
                        'jumlah_hari' => $items->count(),
                        'daftar_ruang' => $items->map(fn ($j) => $j->ruang?->nama)->filter()->unique()->sort()->values()->all(),
                    ];
                })
                ->sortBy(fn ($r) => sprintf('%04d_%s', 9999 - $r['jumlah_hari'], $r['nama']))
                ->values();
        }

        return view('admin.cetak-dokumen.jadwal-pengawas', [
            'paketList' => $paketList,
            'paket' => $paket,
            'ruangList' => $ruangList,
            'tanggalList' => $tanggalList,
            'matriks' => $matriks,
            'jamPerHari' => $jamPerHari,
            'rekapPengawas' => $rekapPengawas,
            'totalHadir' => $totalHadir,
            'format' => $format,
            'tanggalSurat' => $tanggalSurat,
            'namaPanitia' => $namaPanitia,
            'pengaturan' => $pengaturan,
            'kompetensi' => $daftarHadirService->daftarKompetensiKeahlian(),
        ]);
    }

    /**
     * Nama Fungsi: daftarHadirPengawas
     * Algoritma:
     * 1. Muat daftar Paket Ujian dan pilih paket yang diminta (atau paket yang memiliki jadwal/ujian).
     * 2. Ambil seluruh jadwal pengawas pada paket tersebut, lalu saring HANYA yang berstatus `hadir` (sudah absen / menyimpan kehadiran).
     * 3. Susun rincian harian, matriks kehadiran (khusus hadir), serta rekapitulasi total kehadiran masing-masing pengawas tanpa mencampur yang belum absen / tidak hadir.
     */
    public function daftarHadirPengawas(Request $request, DaftarHadirService $daftarHadirService)
    {
        if (! Schema::hasTable('paket_ujian')) {
            return redirect()->route('dashboard')
                ->with('error', 'Fitur Paket Ujian belum aktif: jalankan "php artisan migrate --force" di server.');
        }

        $paketList = PaketUjian::withCount(['ujian', 'ruang', 'pengawasJadwal'])
            ->orderByDesc('id')
            ->get();
        $paket = $paketList->firstWhere('id', (int) $request->input('paket_id'))
            ?? $paketList->firstWhere('pengawas_jadwal_count', '>', 0)
            ?? $paketList->firstWhere('ujian_count', '>', 0)
            ?? $paketList->first();

        $format = $request->input('format', 'rincian') === 'matriks' ? 'matriks' : 'rincian';
        $tanggalParam = (string) $request->input('tanggal', '');
        $tanggalFilter = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalParam) ? $tanggalParam : null;
        $tanggalSurat = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->input('tanggal_surat', ''))
            ? (string) $request->input('tanggal_surat')
            : now()->toDateString();

        $pengaturan = PengaturanSekolah::semua();
        $namaPanitia = $request->exists('nama_panitia')
            ? trim((string) $request->input('nama_panitia'))
            : trim((string) ($pengaturan['nama_panitia'] ?? ''));

        $ruangList = collect();
        $tanggalList = [];
        $tanggalCetak = [];
        $jadwalHadir = collect();
        $hadirPerTanggal = [];
        $matriksHadir = [];
        $jamPerHari = [];
        $rekapHadir = collect();
        $totalTerjadwal = 0;
        $totalBelumAbsen = 0;
        $totalTidakHadir = 0;

        if ($paket) {
            $ruangList = $paket->ruang()->withCount('siswa')->orderBy('nama')->get();
            $jadwalSemua = PengawasJadwal::with(['ruang', 'pengawas', 'pengawasSemula'])
                ->where('paket_ujian_id', $paket->id)
                ->orderBy('tanggal')
                ->get();

            $totalTerjadwal = $jadwalSemua->count();
            $totalBelumAbsen = $jadwalSemua->where('status', 'belum')->count();
            $totalTidakHadir = $jadwalSemua->where('status', 'tidak_hadir')->count();

            $jadwalHadirSemua = $jadwalSemua
                ->filter(fn ($j) => $j->status === 'hadir' && $j->pengawas !== null)
                ->values();

            $tanggalList = collect($paket->tanggalPelaksanaan())
                ->merge($jadwalSemua->map(fn ($j) => $j->tanggal?->toDateString())->filter())
                ->unique()
                ->sort()
                ->values()
                ->all();

            $jadwalHadir = $tanggalFilter
                ? $jadwalHadirSemua->filter(fn ($j) => $j->tanggal?->toDateString() === $tanggalFilter)->values()
                : $jadwalHadirSemua;

            $tanggalCetak = $tanggalFilter
                ? [$tanggalFilter]
                : $jadwalHadir->map(fn ($j) => $j->tanggal?->toDateString())->filter()->unique()->sort()->values()->all();

            foreach ($jadwalHadir->groupBy(fn ($j) => $j->tanggal?->toDateString()) as $tgl => $items) {
                if (! $tgl) {
                    continue;
                }
                $urut = $items->sortBy(fn ($j) => sprintf(
                    '%s_%s',
                    $j->ruang?->nama ?? 'ZZZ',
                    $j->absen_at?->format('H:i:s') ?? '99:99:99'
                ))->values();
                $hadirPerTanggal[$tgl] = $urut;

                foreach ($urut as $j) {
                    $matriksHadir[$tgl][$j->ruang_ujian_id] = $j;
                }
            }

            $jamPerHari = $this->bangunJamPerHari($paket);

            $rekapHadir = $jadwalHadir
                ->groupBy('pengawas_id')
                ->map(function (Collection $items) {
                    $guru = $items->first()->pengawas;
                    $rincian = $items->sortBy('tanggal')->map(fn ($j) => ($j->tanggal?->locale('id')->translatedFormat('d M') ?? '-')
                        . ' (' . ($j->ruang?->nama ?? '-') . ')')->values()->all();

                    return [
                        'nama' => $guru->name,
                        'username' => $guru->username,
                        'jumlah_hadir' => $items->count(),
                        'rincian_tugas' => $rincian,
                    ];
                })
                ->sortBy(fn ($r) => sprintf('%04d_%s', 9999 - $r['jumlah_hadir'], $r['nama']))
                ->values();
        }

        return view('admin.cetak-dokumen.daftar-hadir-pengawas', [
            'paketList' => $paketList,
            'paket' => $paket,
            'ruangList' => $ruangList,
            'tanggalList' => $tanggalList,
            'tanggalCetak' => $tanggalCetak,
            'tanggalFilter' => $tanggalFilter,
            'jadwalHadir' => $jadwalHadir,
            'hadirPerTanggal' => $hadirPerTanggal,
            'matriksHadir' => $matriksHadir,
            'jamPerHari' => $jamPerHari,
            'rekapHadir' => $rekapHadir,
            'totalTerjadwal' => $totalTerjadwal,
            'totalBelumAbsen' => $totalBelumAbsen,
            'totalTidakHadir' => $totalTidakHadir,
            'format' => $format,
            'tanggalSurat' => $tanggalSurat,
            'namaPanitia' => $namaPanitia,
            'pengaturan' => $pengaturan,
            'kompetensi' => $daftarHadirService->daftarKompetensiKeahlian(),
        ]);
    }

    /**
     * Nama Fungsi: bangunJamPerHari
     * Algoritma: Hitung rentang jam ujian (mulai paling awal - selesai paling akhir) serta jumlah mapel per tanggal paket.
     */
    private function bangunJamPerHari(PaketUjian $paket): array
    {
        $jamPerHari = [];
        $ujianPaket = $paket->ujian()->orderBy('waktu_mulai')->get();
        foreach ($ujianPaket->groupBy(fn ($u) => $u->waktu_mulai?->toDateString()) as $tgl => $items) {
            if (! $tgl) {
                continue;
            }
            $mulaiMin = $items->min('waktu_mulai');
            $selesaiMax = $items->max('waktu_selesai');
            $jamPerHari[$tgl] = [
                'rentang' => ($mulaiMin?->format('H.i') ?? '-') . ' - ' . ($selesaiMax?->format('H.i') ?? '-'),
                'jumlah_mapel' => $items->count(),
            ];
        }

        return $jamPerHari;
    }

    /**
     * Nama Fungsi: pilihPaketAktif
     * Algoritma: Cari paket sesuai `paketId`, atau fallback ke paket yang sudah berisi ujian/item pertama dalam daftar.
     */
    private function pilihPaketAktif(Collection $paketList, mixed $paketId, bool $prioritasAdaUjian = false): ?PaketUjian
    {
        if ($paketId) {
            $cocok = $paketList->firstWhere('id', (int) $paketId);
            if ($cocok) {
                return $cocok;
            }
        }

        if ($prioritasAdaUjian) {
            return $paketList->firstWhere('ujian_count', '>', 0) ?? $paketList->first();
        }

        return $paketList->first();
    }
}
