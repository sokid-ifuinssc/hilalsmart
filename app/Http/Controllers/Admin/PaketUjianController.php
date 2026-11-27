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

        return redirect()->route('admin.paket-ujian.show', $paket)->with('success', 'Paket ujian dibuat. Silakan pilih mapel yang diujikan.');
    }

    public function show(PaketUjian $paket)
    {
        $paket->load(['ujian.mapel', 'ujian.kelas.jurusan']);

        $tersedia = Ujian::with(['mapel', 'kelas', 'paket'])
            ->where(fn ($q) => $q->whereNull('paket_ujian_id')->orWhere('paket_ujian_id', '!=', $paket->id))
            ->orderByDesc('waktu_mulai')
            ->get();

        return view('admin.paket-ujian.show', [
            'paket' => $paket,
            'tersedia' => $tersedia,
            'jenisList' => Ujian::JENIS,
            'mapelList' => \App\Models\Mapel::with('jurusan')->orderBy('nama')->get(),
            'kelasList' => Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get(),
            'mapelTerpakai' => $paket->ujian->pluck('mapel_id')->all(),
        ]);
    }

    /**
     * Tambah banyak mapel sekaligus ke paket: ujian per mapel dibuat otomatis
     * dengan tanggal/jam yang sama (jam bisa diubah satu per satu di tabel jadwal).
     */
    public function tambahMapel(Request $request, PaketUjian $paket)
    {
        $data = $request->validate([
            'mapel_ids' => ['required', 'array', 'min:1'],
            'mapel_ids.*' => ['integer', 'exists:mapel,id'],
            'kelas_ids' => ['required', 'array', 'min:1'],
            'kelas_ids.*' => ['integer', 'exists:kelas,id'],
            'tanggal' => ['required', 'date'],
            'mulai' => ['required', 'date_format:H:i'],
            'selesai' => ['required', 'date_format:H:i', 'after:mulai'],
            'durasi' => ['required', 'integer', 'min:1', 'max:600'],
        ], [], ['mapel_ids' => 'Mapel', 'kelas_ids' => 'Kelas', 'selesai' => 'Jam selesai']);

        $kelasIds = array_map('intval', $data['kelas_ids']);
        $kelasModels = Kelas::whereIn('id', $kelasIds)->get();
        $sudah = $paket->ujian()->pluck('mapel_id')->all();
        $mapels = \App\Models\Mapel::with(['kelas', 'jurusanList'])->whereIn('id', $data['mapel_ids'])->orderBy('nama')->get();
        $dibuat = 0;

        \Illuminate\Support\Facades\DB::transaction(function () use ($mapels, $sudah, $kelasIds, $kelasModels, $data, $paket, &$dibuat) {
            foreach ($mapels as $m) {
                if (in_array($m->id, $sudah, true)) {
                    continue;
                }
                // Sesuaikan kelas tujuan dengan penugasan mapel (kelas / jurusan), bila ada.
                $target = $kelasIds;
                $mapelKelas = $m->kelas->pluck('id')->all();
                if ($mapelKelas && array_intersect($kelasIds, $mapelKelas)) {
                    $target = array_values(array_intersect($kelasIds, $mapelKelas));
                } else {
                    $jurusanIds = array_filter(array_merge(
                        $m->jurusan_id ? [(int) $m->jurusan_id] : [],
                        $m->jurusanList->pluck('id')->map(fn ($v) => (int) $v)->all()
                    ));
                    $cocok = $jurusanIds ? $kelasModels->whereIn('jurusan_id', $jurusanIds)->pluck('id')->all() : [];
                    if ($cocok) {
                        $target = array_values($cocok);
                    }
                }

                do {
                    $kode = strtoupper($paket->jenis) . '-' . now()->format('ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(4));
                } while (Ujian::where('kode', $kode)->exists());

                $u = Ujian::create([
                    'kode' => $kode,
                    'judul' => $paket->nama . ' — ' . $m->nama,
                    'mapel_id' => $m->id,
                    'paket_ujian_id' => $paket->id,
                    'created_by' => auth()->id(),
                    'jenis' => $paket->jenis,
                    'durasi' => $data['durasi'],
                    'waktu_mulai' => Carbon::parse($data['tanggal'] . ' ' . $data['mulai']),
                    'waktu_selesai' => Carbon::parse($data['tanggal'] . ' ' . $data['selesai']),
                    'kkm' => 75,
                    'max_pelanggaran' => 3,
                    'acak_soal' => true,
                    'acak_opsi' => false,
                    'tampilkan_nilai' => true,
                    'is_active' => false,
                ]);
                $u->kelas()->sync($target);
                $dibuat++;
            }
        });

        return back()->with('success', "$dibuat mapel ditambahkan ke paket. Atur tanggal/jam tiap mapel di tabel jadwal, lalu aktifkan ujian & pasang soal di menu Kelola Ujian.");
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

    /** Tambahkan ujian (mapel) yang sudah dibuat ke paket ini. */
    public function attach(Request $request, PaketUjian $paket)
    {
        $data = $request->validate(['ujian_ids' => ['required', 'array'], 'ujian_ids.*' => ['integer', 'exists:ujian,id']]);
        $n = Ujian::whereIn('id', $data['ujian_ids'])->update(['paket_ujian_id' => $paket->id]);

        return back()->with('success', "$n mapel ditambahkan ke paket {$paket->nama}.");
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

        if ($paket) {
            $matriks = PaketUjian::bangunMatriksJadwal(
                $paket->ujian()->with(['mapel', 'kelas.jurusan'])->get(),
                $istirahat,
                $kelasId
            );
        } elseif ($jenisAktif) {
            $ujianJenis = Ujian::with(['mapel', 'kelas.jurusan'])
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
