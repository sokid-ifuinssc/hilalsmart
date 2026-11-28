<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\PengaturanSekolah;
use App\Models\Ujian;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PaketUjianController extends Controller
{
    public function index()
    {
        $paketList = PaketUjian::withCount(['ujian', 'ruang'])->orderByDesc('id')->get();
        $pengaturan = PengaturanSekolah::semua();

        return view('admin.paket-ujian.index', [
            'paketList' => $paketList,
            'jenisList' => Ujian::JENIS,
            'pengaturan' => $pengaturan,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', 'in:' . implode(',', array_keys(Ujian::JENIS))],
            'tahun_ajaran' => ['nullable', 'string', 'max:20'],
            'semester' => ['nullable', 'in:Ganjil,Genap'],
        ]);
        $cfg = PengaturanSekolah::semua();
        $data['tahun_ajaran'] = filled($data['tahun_ajaran'] ?? null) ? $data['tahun_ajaran'] : $cfg['tahun_ajaran'];
        if (Schema::hasColumn('paket_ujian', 'semester')) {
            $data['semester'] = filled($data['semester'] ?? null) ? $data['semester'] : $cfg['semester'];
        } else {
            unset($data['semester']);
        }
        $data['created_by'] = $request->user()->id;
        $paket = PaketUjian::create($data);

        return redirect()->route('ujian.create', ['paket' => $paket->id])
            ->with('success', "Paket ujian \"{$paket->nama}\" dibuat. Silakan buat ujian mata pelajaran yang masuk ke paket ini.");
    }

    /**
     * Nama Fungsi: show
     * Algoritma: Muat detail paket ujian beserta daftar ujian, kelas, eskul, dan peserta perorangan di dalamnya untuk pengaturan paket & jadwal singkat.
     */
    public function show(PaketUjian $paket)
    {
        $withUjian = ['ujian.mapel', 'ujian.kelas.jurusan'];
        if (Ujian::punyaTabelEskul()) {
            $withUjian[] = 'ujian.eskul';
        }
        if (Ujian::punyaTabelUjianSiswa()) {
            $withUjian[] = 'ujian.siswaPeserta';
        }

        $paket->load($withUjian);

        return view('admin.paket-ujian.show', [
            'paket' => $paket,
            'jenisList' => Ujian::JENIS,
        ]);
    }

    /**
     * Nama Fungsi: update
     * Algoritma:
     * 1. Validasi nama, jenis, tahun ajaran, semester opsional, serta daftar jam istirahat opsional.
     * 2. Perbarui kolom `semester` bila kolomnya tersedia dan nilainya dikirim.
     * 3. Hanya perbarui `istirahat` jika field `istirahat` ikut dikirim agar edit cepat dari daftar paket tidak menghapus jam istirahat yang sudah ada.
     */
    public function update(Request $request, PaketUjian $paket)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', 'in:' . implode(',', array_keys(Ujian::JENIS))],
            'tahun_ajaran' => ['nullable', 'string', 'max:20'],
            'semester' => ['nullable', 'in:Ganjil,Genap'],
            'istirahat' => ['nullable', 'array'],
            'istirahat.*.label' => ['nullable', 'string', 'max:40'],
            'istirahat.*.mulai' => ['nullable', 'date_format:H:i'],
            'istirahat.*.selesai' => ['nullable', 'date_format:H:i'],
        ]);

        $payload = [
            'nama' => $data['nama'],
            'jenis' => $data['jenis'],
            'tahun_ajaran' => $data['tahun_ajaran'] ?? null,
        ];

        if (Schema::hasColumn('paket_ujian', 'semester') && $request->filled('semester')) {
            $payload['semester'] = $data['semester'];
        }

        if ($request->has('istirahat')) {
            $payload['istirahat'] = collect($data['istirahat'] ?? [])
                ->filter(fn ($r) => ! empty($r['mulai']) && ! empty($r['selesai']) && $r['selesai'] > $r['mulai'])
                ->map(fn ($r) => ['label' => $r['label'] ?: 'Istirahat', 'mulai' => $r['mulai'], 'selesai' => $r['selesai']])
                ->values()->all();
        }

        $paket->update($payload);

        return back()->with('success', $request->has('istirahat')
            ? 'Pengaturan paket & jam istirahat disimpan.'
            : 'Paket ujian berhasil diperbarui.');
    }

    /**
     * Nama Fungsi: detach
     * Algoritma: Memastikan ujian yang dipilih benar milik paket ini lalu menghapusnya dari daftar ujian (soal di Bank Soal tetap aman).
     */
    public function detach(PaketUjian $paket, Ujian $ujian)
    {
        if ((int) $ujian->paket_ujian_id === (int) $paket->id) {
            $ujian->delete();
        }

        return back()->with('success', 'Mapel dihapus dari paket dan daftar ujian (soal di Bank Soal tetap aman).');
    }

    /** Atur tanggal & jam tiap mapel sekaligus. */
    public function updateJadwal(Request $request, PaketUjian $paket)
    {
        $request->validate([
            'jadwal' => ['required', 'array'],
            'jadwal.*.tanggal' => ['required', 'date'],
            'jadwal.*.mulai' => ['required', 'date_format:H:i'],
            'jadwal.*.selesai' => ['required', 'date_format:H:i'],
        ]);

        $ujian = $paket->ujian()->get()->keyBy('id');
        foreach ($request->input('jadwal') as $id => $row) {
            if (! $ujian->has((int) $id)) {
                continue;
            }
            $mulai = Carbon::parse($row['tanggal'] . ' ' . $row['mulai']);
            $selesai = Carbon::parse($row['tanggal'] . ' ' . $row['selesai']);
            if ($selesai->lte($mulai)) {
                return back()->with('error', "Jam selesai {$ujian[(int) $id]->judul} harus setelah jam mulai.")->withInput();
            }
            $ujian[(int) $id]->update(['waktu_mulai' => $mulai, 'waktu_selesai' => $selesai]);
        }

        return back()->with('success', 'Jadwal ujian disimpan.');
    }

    /**
     * Nama Fungsi: updateJadwalSatu
     * Algoritma:
     * 1. Pastikan ujian yang diubah benar milik paket terkait.
     * 2. Validasi tanggal, jam mulai, dan jam selesai, serta tolak bila jam selesai <= jam mulai.
     * 3. Simpan perubahan `waktu_mulai` & `waktu_selesai` pada ujian tersebut saja dan kembalikan respons JSON (untuk simpan cepat per baris) atau redirect.
     */
    public function updateJadwalSatu(Request $request, PaketUjian $paket, Ujian $ujian)
    {
        abort_unless((int) $ujian->paket_ujian_id === (int) $paket->id, 404);

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'mulai' => ['required', 'date_format:H:i'],
            'selesai' => ['required', 'date_format:H:i'],
        ]);

        $mulai = Carbon::parse($data['tanggal'] . ' ' . $data['mulai']);
        $selesai = Carbon::parse($data['tanggal'] . ' ' . $data['selesai']);

        if ($selesai->lte($mulai)) {
            $pesan = 'Jam selesai harus setelah jam mulai.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $pesan], 422);
            }

            return back()->with('error', $pesan)->withInput();
        }

        $ujian->update(['waktu_mulai' => $mulai, 'waktu_selesai' => $selesai]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Jadwal tersimpan.',
                'waktu' => $mulai->format('H:i') . '–' . $selesai->format('H:i'),
            ]);
        }

        return back()->with('success', "Jadwal {$ujian->judul} berhasil disimpan.");
    }

    /**
     * Nama Fungsi: destroy
     * Algoritma:
     * 1. Hitung jumlah ujian yang tergabung di dalam paket.
     * 2. Dalam transaksi database, hapus seluruh ujian isi paket agar bersih dari Kelola Ujian (soal di Bank Soal tetap aman), lalu hapus paket itu sendiri.
     */
    public function destroy(PaketUjian $paket)
    {
        $jumlahUjian = $paket->ujian()->count();

        \Illuminate\Support\Facades\DB::transaction(function () use ($paket) {
            $paket->ujian()->delete();
            $paket->delete();
        });

        return redirect()->route('admin.paket-ujian.index')
            ->with('success', "Paket ujian dihapus beserta {$jumlahUjian} jadwal ujian di dalamnya (soal di Bank Soal tetap aman).");
    }

    /**
     * Nama Fungsi: cetakJadwalUmum
     * Algoritma:
     * 1. Baca pilihan sumber jadwal (`sumber` bertanda `paket:ID` atau `jenis:KODE`, atau parameter `paket_id`/`jenis`).
     * 2. Jika belum dipilih saat dibuka dari sidebar, pilih otomatis paket terbaru yang berisi ujian atau fallback ke jenis ujian yang tersedia (prioritas PTS, PAS, PAT).
     * 3. Delegasikan penyusunan data & matriks cetak ke `bangunDataCetakJadwal()`.
     */
    public function cetakJadwalUmum(Request $request)
    {
        $paket = null;
        $jenisKode = null;
        $sumber = (string) $request->input('sumber', '');

        if (str_starts_with($sumber, 'paket:')) {
            $paket = PaketUjian::find((int) substr($sumber, 6));
        } elseif (str_starts_with($sumber, 'jenis:')) {
            $kandidat = substr($sumber, 6);
            if (array_key_exists($kandidat, Ujian::JENIS)) {
                $jenisKode = $kandidat;
            }
        } elseif ($request->filled('paket_id')) {
            $paket = PaketUjian::find((int) $request->input('paket_id'));
        } elseif ($request->filled('jenis') && array_key_exists((string) $request->input('jenis'), Ujian::JENIS)) {
            $jenisKode = (string) $request->input('jenis');
        } else {
            $paket = PaketUjian::withCount('ujian')->having('ujian_count', '>', 0)->orderByDesc('id')->first();
            if (! $paket) {
                $jenisTersedia = Ujian::select('jenis')->distinct()->pluck('jenis')->all();
                foreach (['PTS', 'PAS', 'PAT'] as $prioritas) {
                    if (in_array($prioritas, $jenisTersedia, true)) {
                        $jenisKode = $prioritas;
                        break;
                    }
                }
                $jenisKode ??= $jenisTersedia[0] ?? 'PTS';
            }
        }

        return view('paket-ujian.cetak-jadwal', $this->bangunDataCetakJadwal($request, $paket, $jenisKode));
    }

    /** Cetak jadwal ujian paket (admin/superadmin). */
    public function cetakJadwal(Request $request, PaketUjian $paket)
    {
        return view('paket-ujian.cetak-jadwal', $this->bangunDataCetakJadwal($request, $paket));
    }

    /**
     * Nama Fungsi: bangunDataCetakJadwal
     * Algoritma:
     * 1. Validasi filter kelas, tanggal surat (`Y-m-d`), serta input opsional jam istirahat dari toolbar.
     * 2. Gunakan daftar istirahat paket bila ada, atau gunakan jam istirahat cepat dari toolbar bila diisi.
     * 3. Bangun matriks jadwal harian lewat `PaketUjian::bangunMatriksJadwal()` sesuai sumber paket atau jenis ujian.
     */
    private function bangunDataCetakJadwal(Request $request, ?PaketUjian $paket, ?string $jenisKode = null): array
    {
        $kelasId = $request->filled('kelas_id') ? (int) $request->input('kelas_id') : null;
        $tanggalInput = (string) $request->input('tanggal_surat', '');
        $tanggalSurat = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalInput) ? $tanggalInput : now()->toDateString();

        $istirahatMulai = preg_match('/^\d{2}:\d{2}$/', (string) $request->input('istirahat_mulai', ''))
            ? (string) $request->input('istirahat_mulai')
            : '';
        $istirahatSelesai = preg_match('/^\d{2}:\d{2}$/', (string) $request->input('istirahat_selesai', ''))
            ? (string) $request->input('istirahat_selesai')
            : '';

        $istirahat = $paket ? (array) $paket->istirahat : [];
        if ($istirahatMulai !== '' && $istirahatSelesai !== '' && $istirahatSelesai > $istirahatMulai) {
            $istirahat = [[
                'label' => 'Istirahat',
                'mulai' => $istirahatMulai,
                'selesai' => $istirahatSelesai,
            ]];
        }

        $cfg = PengaturanSekolah::semua();
        $jenisAktif = $paket ? $paket->jenis : $jenisKode;
        $jabatanPanitiaDefault = PengaturanSekolah::labelPanitiaUjian(
            $jenisAktif,
            $cfg['semester'],
            $cfg['tahun_ajaran'],
            $paket?->nama
        );
        $jabatanPanitia = $request->filled('jabatan_panitia')
            ? trim((string) $request->input('jabatan_panitia'))
            : $jabatanPanitiaDefault;
        $namaPanitia = $request->exists('nama_panitia')
            ? trim((string) $request->input('nama_panitia'))
            : trim((string) ($cfg['nama_panitia'] ?? ''));

        $withJadwal = ['mapel', 'kelas.jurusan'];
        if (Ujian::punyaTabelEskul()) {
            $withJadwal[] = 'eskul.siswa.kelas.jurusan';
        }
        if (Ujian::punyaTabelUjianSiswa()) {
            $withJadwal[] = 'siswaPeserta.kelas.jurusan';
        }

        if ($paket) {
            $matriks = PaketUjian::bangunMatriksJadwal(
                $paket->ujian()->with($withJadwal)->get(),
                $istirahat,
                $kelasId
            );
        } elseif ($jenisAktif) {
            $ujianJenis = Ujian::with($withJadwal)
                ->where('jenis', $jenisAktif)
                ->orderBy('waktu_mulai')
                ->get();
            $matriks = PaketUjian::bangunMatriksJadwal($ujianJenis, $istirahat, $kelasId);
        } else {
            $matriks = PaketUjian::bangunMatriksJadwal(collect(), $istirahat, $kelasId);
        }

        return [
            'paket' => $paket,
            'jenisKode' => $jenisAktif,
            'matriks' => $matriks,
            'kelas' => $kelasId ? Kelas::with('jurusan')->find($kelasId) : null,
            'paketList' => PaketUjian::withCount('ujian')->orderByDesc('id')->get(),
            'kelasList' => Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get(),
            'jenisList' => Ujian::JENIS,
            'tanggalSurat' => $tanggalSurat,
            'istirahatMulai' => $istirahatMulai,
            'istirahatSelesai' => $istirahatSelesai,
            'jabatanPanitia' => $jabatanPanitia,
            'namaPanitia' => $namaPanitia,
            'tampilkanToolbarFilter' => true,
        ];
    }
}
