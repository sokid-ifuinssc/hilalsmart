<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\BeritaAcara;
use App\Models\KehadiranUjian;
use App\Models\LogKeamanan;
use Illuminate\Support\Facades\Schema;
use App\Models\PengaturanSekolah;
use App\Models\PengawasJadwal;
use App\Services\DaftarHadirService;
use App\Services\KeamananLogService;
use Illuminate\Http\Request;

class PengawasanController extends Controller
{
    public function __construct(private KeamananLogService $logService) {}

    /**
     * Nama Fungsi: index
     * Algoritma:
     * 1. Muat jadwal pengawasan milik guru yang login beserta ruangan dan daftar siswa di ruangan tersebut (urut nomor kursi lalu nama).
     * 2. Hitung pantauan live peserta (hadir, mengerjakan, selesai, alfa) per kolom mapel melalui `DaftarHadirService` untuk setiap ruangan tugas.
     * 3. Kirim data jadwal, berita acara, dan pantauan kehadiran ruangan ke view `guru.pengawasan.index`.
     */
    public function index(Request $request, DaftarHadirService $daftarHadirService)
    {
        $jadwal = PengawasJadwal::with([
            'paket',
            'ruang' => fn ($q) => $q->withCount('siswa')->with([
                'siswa' => fn ($sq) => $sq->with('kelas.jurusan')
                    ->orderByRaw('COALESCE(ruang_ujian_siswa.no_kursi, 999999)')
                    ->orderBy('users.name'),
            ]),
            'pengawasSemula',
        ])
            ->where('pengawas_id', $request->user()->id)
            ->whereDate('tanggal', '>=', now()->subDays(14)->toDateString())
            ->orderBy('tanggal')
            ->get();

        $acara = BeritaAcara::whereIn('ruang_ujian_id', $jadwal->pluck('ruang_ujian_id'))
            ->get()->keyBy(fn ($b) => $b->ruang_ujian_id . '|' . $b->tanggal->toDateString());

        $pantauan = [];
        foreach ($jadwal as $j) {
            if (! $j->paket || ! $j->ruang) {
                continue;
            }
            $hasil = $daftarHadirService->bangunDataRuangan(
                $j->paket,
                $j->tanggal->toDateString(),
                collect([$j->ruang])
            );
            $pantauan[$j->id] = [
                'kolom' => $hasil['per_ruang'][0]['kolom'] ?? [],
                'baris' => $hasil['per_ruang'][0]['baris'] ?? [],
                'ringkasan' => $hasil['per_ruang'][0]['ringkasan'] ?? [],
            ];
        }

        $bisaSimpanKehadiran = KehadiranUjian::punyaTabel();

        // Detail pelanggaran siswa per ruangan (sumber sama dengan Log Keamanan Super Admin)
        $pelanggaran = [];
        if (Schema::hasTable('log_keamanan')) {
            foreach ($jadwal as $j) {
                if (! $j->ruang) {
                    continue;
                }
                $pelanggaran[$j->id] = LogKeamanan::where('aksi', 'pelanggaran_ujian')
                    ->whereIn('user_id', $j->ruang->siswa->pluck('id'))
                    ->whereDate('created_at', $j->tanggal->toDateString())
                    ->orderByDesc('created_at')
                    ->get();
            }
        }

        return view('guru.pengawasan.index', compact('jadwal', 'acara', 'pantauan', 'bisaSimpanKehadiran', 'pelanggaran'));
    }

    /**
     * Nama Fungsi: simpanKehadiran
     * Algoritma:
     * 1. Pastikan jadwal pengawasan memang milik guru yang login dan tabel `kehadiran_ujian` sudah tersedia.
     * 2. Batasi daftar siswa hanya pada peserta yang menempati ruang tugas tersebut dan daftar ujian hanya pada ujian di tanggal tugas.
     * 3. Simpan penyesuaian status (Hadir/Sakit/Izin/Alfa atau Otomatis) melalui `DaftarHadirService::simpanStatusManual()`.
     */
    public function simpanKehadiran(Request $request, PengawasJadwal $jadwal, DaftarHadirService $daftarHadirService)
    {
        $this->milikSaya($request, $jadwal);

        if (! KehadiranUjian::punyaTabel()) {
            return back()->with('error', 'Tabel kehadiran ujian belum tersedia. Minta admin menjalankan "php artisan migrate --force".');
        }

        if ($jadwal->tanggal->isFuture() && ! $jadwal->tanggal->isToday()) {
            return back()->with('error', 'Daftar hadir baru dapat disesuaikan pada hari pelaksanaan.');
        }

        $data = $request->validate([
            'status' => ['nullable', 'array'],
            'status.*' => ['nullable', 'array'],
            'status.*.*' => ['nullable', 'in:otomatis,hadir,sakit,izin,alfa'],
        ]);

        $jadwal->loadMissing(['paket', 'ruang.siswa']);
        $allowedUserIds = $jadwal->ruang ? $jadwal->ruang->siswa->pluck('id') : collect();
        $ujianTanggalMap = $jadwal->paket
            ? $jadwal->paket->ujian()->whereDate('waktu_mulai', $jadwal->tanggal->toDateString())->get()->keyBy('id')
            : collect();

        $daftarHadirService->simpanStatusManual(
            $data['status'] ?? [],
            $allowedUserIds,
            $ujianTanggalMap,
            $jadwal->paket_ujian_id,
            $jadwal->ruang_ujian_id,
            [],
            $request->user()->id,
            $jadwal->tanggal->toDateString()
        );

        return back()->with('success', 'Daftar kehadiran peserta ruangan disimpan.');
    }

    /**
     * Nama Fungsi: cetakDaftarHadir
     * Algoritma:
     * 1. Pastikan jadwal pengawasan milik guru yang login agar guru hanya dapat mencetak ruangan yang diawasinya saja.
     * 2. Susun data daftar hadir 1 lembar khusus ruangan tersebut per kolom mata pelajaran lewat `DaftarHadirService`.
     * 3. Render view cetak `admin.cetak-dokumen.daftar-hadir` dengan `$modePengawas = true`.
     */
    public function cetakDaftarHadir(Request $request, PengawasJadwal $jadwal, DaftarHadirService $daftarHadirService)
    {
        $this->milikSaya($request, $jadwal);

        $jadwal->load([
            'paket',
            'ruang' => fn ($q) => $q->withCount('siswa')->with([
                'siswa' => fn ($sq) => $sq->with('kelas.jurusan')
                    ->orderByRaw('COALESCE(ruang_ujian_siswa.no_kursi, 999999)')
                    ->orderBy('users.name'),
            ]),
            'pengawas',
            'pengawasSemula',
        ]);

        $paket = $jadwal->paket;
        $tanggal = $jadwal->tanggal->toDateString();
        $hasil = ($paket && $jadwal->ruang)
            ? $daftarHadirService->bangunDataRuangan($paket, $tanggal, collect([$jadwal->ruang]))
            : ['per_ruang' => [], 'kolom_semua' => [], 'baris_semua' => [], 'ringkasan_semua' => []];

        return view('admin.cetak-dokumen.daftar-hadir', [
            'paketList' => collect($paket ? [$paket] : []),
            'paket' => $paket,
            'mode' => 'per_ruang',
            'sumber' => 'ruang',
            'ruangId' => $jadwal->ruang_ujian_id,
            'kelasId' => null,
            'tanggal' => $tanggal,
            'ujianId' => null,
            'ujianTerpilih' => null,
            'tanggalSurat' => $tanggal,
            'ruangList' => collect($jadwal->ruang ? [$jadwal->ruang] : []),
            'kelasList' => collect(),
            'tanggalList' => [$tanggal],
            'ujianPaket' => collect(),
            'halamanList' => $hasil['per_ruang'] ?? [],
            'kolomSemua' => $hasil['kolom_semua'] ?? [],
            'barisSemua' => $hasil['baris_semua'] ?? [],
            'ringkasanSemua' => $hasil['ringkasan_semua'] ?? [],
            'pengaturan' => PengaturanSekolah::semua(),
            'kompetensi' => $daftarHadirService->daftarKompetensiKeahlian(),
            'modePengawas' => true,
            'kembaliUrl' => route('guru.pengawasan.index'),
        ]);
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
        $jadwal->loadMissing('ruang', 'paket');
        $this->logService->kirimNotifikasiPerubahan(
            'Pengawas Hadir Mengawas',
            "{$request->user()->name} sudah absen hadir mengawas di {$jadwal->ruang->nama} ({$jadwal->paket->nama}).",
            'success',
            'pengawasan',
            route('admin.monitoring-ruangan.index', ['paket_id' => $jadwal->paket_ujian_id]),
            'admin',
            null,
            $request->user()
        );

        return back()->with('success', 'Absen pengawas tercatat. Selamat bertugas!');
    }

    /**
     * Nama Fungsi: berhalangan
     * Algoritma:
     * 1. Pastikan jadwal milik guru yang login & tanggal tugas belum terlewat.
     * 2. Ubah status pengawas menjadi `tidak_hadir` beserta alasan berhalangan.
     * 3. Catat ke log keamanan & kirim notifikasi darurat ke Admin agar segera menunjuk pengawas pengganti.
     */
    public function berhalangan(Request $request, PengawasJadwal $jadwal)
    {
        $this->milikSaya($request, $jadwal);
        $data = $request->validate(['catatan' => ['required', 'string', 'max:500']]);
        if ($jadwal->tanggal->lt(now()->startOfDay())) {
            return back()->with('error', 'Tanggal tugas sudah lewat.');
        }
        $jadwal->update(['status' => 'tidak_hadir', 'absen_at' => now(), 'catatan' => $data['catatan']]);
        $jadwal->loadMissing('ruang', 'paket');

        $log = $this->logService->catatAktivitas(
            $request,
            'pengawas_berhalangan',
            'pengawasan',
            "{$request->user()->name} berhalangan mengawas di {$jadwal->ruang->nama} ({$data['catatan']})",
            'peringatan',
            $request->user(),
            ['ruang' => $jadwal->ruang->nama, 'tanggal' => $jadwal->tanggal->toDateString()]
        );
        $this->logService->kirimNotifikasiPerubahan(
            'Pengawas Berhalangan Hadir!',
            "{$request->user()->name} berhalangan di {$jadwal->ruang->nama} ({$jadwal->tanggal->translatedFormat('d M')}). Alasan: {$data['catatan']}. Segera tunjuk pengganti!",
            'danger',
            'pengawasan',
            route('admin.paket-ujian.pengawas.index', ['paket' => $jadwal->paket_ujian_id, 'tanggal' => $jadwal->tanggal->toDateString()]),
            'admin',
            null,
            $request->user(),
            $log?->id
        );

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
