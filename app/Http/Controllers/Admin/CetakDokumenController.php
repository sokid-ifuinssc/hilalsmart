<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\PengaturanSekolah;
use App\Models\PengawasJadwal;
use App\Models\RuangUjian;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CetakDokumenController extends Controller
{
    /**
     * Nama Fungsi: index
     * Algoritma:
     * 1. Verifikasi tabel paket_ujian tersedia agar aman bila migrasi belum dijalankan.
     * 2. Muat daftar Paket Ujian dan tentukan paket terpilih dari parameter `paket_id` (prioritas paket yang berisi ujian).
     * 3. Kumpulkan ringkasan kesiapan cetak (jumlah mapel, hari ujian, ruang, peserta ruang, jadwal pengawas) beserta opsi filter untuk 5 dokumen resmi panitia.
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
            'kelasList',
            'pengaturan'
        ));
    }

    /**
     * Nama Fungsi: daftarHadir
     * Algoritma:
     * 1. Baca parameter paket, sumber (`ruang` atau `kelas`), filter `ruang_id`/`kelas_id`, `tanggal`, `ujian_id`, dan `tanggal_surat`.
     * 2. Muat seluruh ujian milik paket beserta relasi mapel, kelas, eskul, dan peserta perorangan.
     * 3. Susun daftar halaman cetak: per Ruang (urut nomor kursi lalu nama siswa, lengkap dengan pengawas jika tanggal dipilih) atau per Kelas (seluruh siswa aktif kelas tersebut).
     * 4. Saring daftar mapel/waktu yang cocok untuk peserta di setiap halaman agar informasi sesi pada lembar daftar hadir akurat.
     */
    public function daftarHadir(Request $request)
    {
        if (! Schema::hasTable('paket_ujian')) {
            return redirect()->route('dashboard')
                ->with('error', 'Fitur Paket Ujian belum aktif: jalankan "php artisan migrate --force" di server.');
        }

        $paketList = PaketUjian::withCount(['ujian', 'ruang'])->orderByDesc('id')->get();
        $paket = $this->pilihPaketAktif($paketList, $request->input('paket_id'), true);

        $sumber = $request->input('sumber', 'ruang') === 'kelas' ? 'kelas' : 'ruang';
        $ruangId = $request->filled('ruang_id') ? (int) $request->input('ruang_id') : null;
        $kelasId = $request->filled('kelas_id') ? (int) $request->input('kelas_id') : null;
        $tanggal = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->input('tanggal', ''))
            ? (string) $request->input('tanggal')
            : '';
        $ujianId = $request->filled('ujian_id') ? (int) $request->input('ujian_id') : null;

        $withUjian = ['mapel', 'kelas'];
        if (Ujian::punyaTabelEskul()) {
            $withUjian[] = 'eskul.siswa';
        }
        if (Ujian::punyaTabelUjianSiswa()) {
            $withUjian[] = 'siswaPeserta';
        }

        $ujianPaket = $paket
            ? $paket->ujian()->with($withUjian)->orderBy('waktu_mulai')->get()
            : collect();
        $ujianTerpilih = $ujianId ? $ujianPaket->firstWhere('id', $ujianId) : null;

        if ($ujianTerpilih && $tanggal === '' && $ujianTerpilih->waktu_mulai) {
            $tanggal = $ujianTerpilih->waktu_mulai->toDateString();
        }

        $tanggalSurat = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->input('tanggal_surat', ''))
            ? (string) $request->input('tanggal_surat')
            : ($tanggal !== '' ? $tanggal : now()->toDateString());

        $ujianSaring = $ujianPaket->filter(function (Ujian $u) use ($tanggal, $ujianTerpilih) {
            if ($ujianTerpilih) {
                return $u->id === $ujianTerpilih->id;
            }
            if ($tanggal !== '') {
                return $u->waktu_mulai?->toDateString() === $tanggal;
            }

            return true;
        })->values();

        $halamanList = [];
        $ruangList = $paket ? $paket->ruang()->withCount('siswa')->orderBy('nama')->get() : collect();
        $kelasList = Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get();
        $tanggalList = $paket ? $paket->tanggalPelaksanaan() : [];

        if ($sumber === 'ruang' && $paket) {
            $ruangCetak = $paket->ruang()
                ->with(['siswa' => function ($q) {
                    $q->with('kelas.jurusan')
                        ->orderByRaw('COALESCE(ruang_ujian_siswa.no_kursi, 999999)')
                        ->orderBy('users.name');
                }])
                ->when($ruangId, fn ($q) => $q->where('id', $ruangId))
                ->orderBy('nama')
                ->get();

            $jadwalPengawas = $tanggal !== ''
                ? PengawasJadwal::with(['pengawas', 'pengawasSemula'])
                    ->where('paket_ujian_id', $paket->id)
                    ->whereDate('tanggal', $tanggal)
                    ->get()
                    ->keyBy('ruang_ujian_id')
                : collect();

            foreach ($ruangCetak as $r) {
                $siswaUnit = $r->siswa;
                $mapelCocok = $this->saringMapelUnit($ujianSaring, $siswaUnit);

                $halamanList[] = [
                    'judul_unit' => $r->nama,
                    'jenis_unit' => 'Ruang',
                    'siswa' => $siswaUnit,
                    'pengawas' => $jadwalPengawas[$r->id] ?? null,
                    'mapel_list' => $mapelCocok,
                ];
            }
        } else {
            $kelasCetak = $kelasList->when($kelasId, fn ($col) => $col->where('id', $kelasId))->values();
            $siswaPerKelas = User::siswa()
                ->where('is_active', true)
                ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
                ->with('kelas.jurusan')
                ->orderBy('name')
                ->get()
                ->groupBy('kelas_id');

            foreach ($kelasCetak as $k) {
                $siswaUnit = $siswaPerKelas->get($k->id, collect());
                $mapelCocok = $this->saringMapelUnit($ujianSaring, $siswaUnit, collect([$k->id]));

                $halamanList[] = [
                    'judul_unit' => 'Kelas ' . $k->nama,
                    'jenis_unit' => 'Kelas',
                    'siswa' => $siswaUnit,
                    'pengawas' => null,
                    'mapel_list' => $mapelCocok,
                ];
            }
        }

        return view('admin.cetak-dokumen.daftar-hadir', [
            'paketList' => $paketList,
            'paket' => $paket,
            'sumber' => $sumber,
            'ruangId' => $ruangId,
            'kelasId' => $kelasId,
            'tanggal' => $tanggal,
            'ujianId' => $ujianId,
            'ujianTerpilih' => $ujianTerpilih,
            'tanggalSurat' => $tanggalSurat,
            'ruangList' => $ruangList,
            'kelasList' => $kelasList,
            'tanggalList' => $tanggalList,
            'ujianPaket' => $ujianPaket,
            'halamanList' => $halamanList,
            'pengaturan' => PengaturanSekolah::semua(),
            'kompetensi' => $this->daftarKompetensiKeahlian(),
        ]);
    }

    /**
     * Nama Fungsi: jadwalPengawas
     * Algoritma:
     * 1. Muat daftar Paket Ujian dan pilih paket yang diminta (atau yang sudah memiliki jadwal pengawas/ujian).
     * 2. Gabungkan tanggal pelaksanaan mapel paket dengan tanggal pengawas yang sudah tersimpan.
     * 3. Susun matriks `tanggal × ruang` beserta ringkasan jam ujian harian serta rekap total tugas masing-masing pengawas.
     */
    public function jadwalPengawas(Request $request)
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

        if ($paket) {
            $ruangList = $paket->ruang()->withCount('siswa')->orderBy('nama')->get();
            $jadwalSemua = PengawasJadwal::with(['ruang', 'pengawas', 'pengawasSemula'])
                ->where('paket_ujian_id', $paket->id)
                ->orderBy('tanggal')
                ->get();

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
            'format' => $format,
            'tanggalSurat' => $tanggalSurat,
            'namaPanitia' => $namaPanitia,
            'pengaturan' => $pengaturan,
            'kompetensi' => $this->daftarKompetensiKeahlian(),
        ]);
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

    /**
     * Nama Fungsi: daftarKompetensiKeahlian
     * Algoritma: Format seluruh nama jurusan sekolah menjadi teks kapital terpisah koma dan "DAN" untuk kop surat resmi.
     */
    private function daftarKompetensiKeahlian(): string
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

    /**
     * Nama Fungsi: saringMapelUnit
     * Algoritma: Saring ujian dari `$ujianSaring` yang pesertanya cocok dengan himpunan siswa atau kelas unit cetak.
     */
    private function saringMapelUnit(Collection $ujianSaring, Collection $siswaUnit, ?Collection $kelasOverride = null): Collection
    {
        $siswaIds = $siswaUnit->pluck('id')->filter()->unique()->values();
        $kelasIds = $kelasOverride && $kelasOverride->isNotEmpty()
            ? $kelasOverride
            : $siswaUnit->pluck('kelas_id')->filter()->unique()->values();

        if ($siswaIds->isEmpty() && $kelasIds->isEmpty()) {
            return $ujianSaring;
        }

        return $ujianSaring->filter(fn (Ujian $u) => $u->diikutiOlehKelompok($siswaIds, $kelasIds))->values();
    }
}
