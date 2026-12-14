<?php

namespace App\Http\Controllers;

use App\Models\Eskul;
use App\Models\Jawaban;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Models\User;
use App\Services\ExcelService;
use App\Services\PenilaianService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UjianController extends Controller
{
    private function authorizeUjian(Ujian $ujian): void
    {
        $this->authorizeMapel($ujian->mapel_id);
    }

    /**
     * Nama Fungsi: authorizeKelolaJadwal
     * Algoritma:
     * 1. Pastikan pengguna berhak mengakses mapel ujian via `authorizeUjian()`.
     * 2. Periksa `bolehDiaturOleh()`: tolak dengan HTTP 403 apabila Guru non-admin mencoba mengubah/menghapus/mengatur ujian panitia atau buatan Admin.
     */
    private function authorizeKelolaJadwal(Ujian $ujian): void
    {
        $this->authorizeUjian($ujian);
        abort_unless(
            $ujian->bolehDiaturOleh(auth()->user()),
            403,
            'Ujian ' . $ujian->jenis . ' diatur oleh Admin/Panitia. Guru hanya dapat mengelola soal, melihat preview, dan menilai hasil.'
        );
    }

    private function mapelList()
    {
        return Mapel::dapatDikelola(auth()->user())->with(['jurusan', 'jurusanList'])->orderBy('nama')->get();
    }

    /**
     * Nama Fungsi: index (Kelola Ujian Terpadu: Daftar Lengkap & Pengaturan Jadwal)
     * Algoritma:
     * 1. Tentukan mode tampilan (`daftar` atau `jadwal`) dan cek ketersediaan tabel `paket_ujian`.
     * 2. Hitung jumlah ujian per jenis yang dapat dikelola pengguna untuk tab filter atas (`jenisCounts`).
     * 3. Bangun query terfilter berdasarkan `q`, `mapel`, `kelas`, `jenis`, `paket`, dan `status`.
     * 4. Pada mode `jadwal`, muat seluruh ujian terfilter berurut `waktu_mulai` agar dapat diedit serempak; pada mode `daftar`, gunakan paginasi 15 baris terbaru.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $mode = $request->input('mode') === 'jadwal' ? 'jadwal' : 'daftar';
        $punyaPaket = Schema::hasTable('paket_ujian') && Schema::hasColumn('ujian', 'paket_ujian_id');

        $jenisCounts = Ujian::dapatDikelola($user)
            ->selectRaw('jenis, COUNT(*) as total')
            ->groupBy('jenis')
            ->pluck('total', 'jenis')
            ->all();
        $totalSemua = array_sum($jenisCounts);

        $relasi = $punyaPaket ? ['mapel', 'kelas', 'pembuat', 'paket'] : ['mapel', 'kelas', 'pembuat'];
        $punyaEskul = Ujian::punyaTabelEskul();
        $punyaUjianSiswa = Ujian::punyaTabelUjianSiswa();
        if ($punyaEskul) {
            $relasi[] = 'eskul';
        }
        $counts = ['soal', 'peserta'];
        if ($punyaUjianSiswa) {
            $counts[] = 'siswaPeserta';
        }

        $query = Ujian::with($relasi)
            ->withCount($counts)
            ->dapatDikelola($user)
            ->when($request->mapel, fn ($q, $v) => $q->where('mapel_id', (int) $v))
            ->when($request->kelas, function ($q, $v) use ($punyaEskul, $punyaUjianSiswa) {
                $kid = (int) $v;
                $q->where(function ($w) use ($kid, $punyaEskul, $punyaUjianSiswa) {
                    $w->whereHas('kelas', fn ($k) => $k->where('kelas.id', $kid));
                    if ($punyaUjianSiswa) {
                        $w->orWhereHas('siswaPeserta', fn ($s) => $s->where('users.kelas_id', $kid));
                    }
                    if ($punyaEskul) {
                        $w->orWhereHas('eskul.siswa', fn ($s) => $s->where('users.kelas_id', $kid));
                    }
                });
            })
            ->when($request->jenis, fn ($q, $v) => $q->where('jenis', $v))
            ->when($punyaPaket && $request->filled('paket'), fn ($q) => $q->where('paket_ujian_id', (int) $request->input('paket')))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('judul', 'like', "%$v%")->orWhere('kode', 'like', "%$v%")))
            ->when($request->status, function ($q, $v) {
                $now = now();

                return match ($v) {
                    'nonaktif' => $q->where('is_active', false),
                    'belum' => $q->where('is_active', true)->where('waktu_mulai', '>', $now),
                    'berlangsung' => $q->where('is_active', true)->where('waktu_mulai', '<=', $now)->where('waktu_selesai', '>=', $now),
                    'selesai' => $q->where('is_active', true)->where('waktu_selesai', '<', $now),
                    default => $q,
                };
            });

        $ujian = $mode === 'jadwal'
            ? $query->orderBy('waktu_mulai')->orderBy('id')->get()
            : $query->latest('waktu_mulai')->paginate(15)->withQueryString();

        return view('ujian.index', [
            'ujian' => $ujian,
            'mode' => $mode,
            'jenisCounts' => $jenisCounts,
            'totalSemua' => $totalSemua,
            'mapelList' => $this->mapelList(),
            'kelasList' => Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get(),
            'paketList' => $punyaPaket ? PaketUjian::orderByDesc('id')->get(['id', 'nama']) : collect(),
        ]);
    }

    public function create(Request $request)
    {
        $user = auth()->user();
        $mapelList = $this->mapelList();
        $defaultMapelId = $request->mapel && $mapelList->contains('id', (int) $request->mapel)
            ? (int) $request->mapel
            : ($mapelList->count() === 1 ? $mapelList->first()->id : null);

        $punyaPaket = Schema::hasTable('paket_ujian') && Schema::hasColumn('ujian', 'paket_ujian_id');
        $paketList = $punyaPaket && $user->isAdmin()
            ? PaketUjian::orderByDesc('id')->get(['id', 'nama', 'jenis'])
            : collect();
        $paketDipilih = ($punyaPaket && $user->isAdmin() && $request->filled('paket'))
            ? $paketList->firstWhere('id', (int) $request->input('paket'))
            : null;

        $jenisOptions = Ujian::jenisTersediaUntuk($user);
        $allowedJenis = array_keys($jenisOptions);
        $defaultJenis = $paketDipilih && in_array($paketDipilih->jenis, $allowedJenis, true)
            ? $paketDipilih->jenis
            : (in_array($request->get('jenis'), $allowedJenis, true)
                ? $request->get('jenis')
                : ($user->isAdmin() ? 'PTS' : ($allowedJenis[0] ?? 'UH')));

        // Jenis terkunci bila dipilih dari tab (mis. PAS): form fokus ke jenis itu saja.
        $jenisKunci = null;
        if (! $paketDipilih && $request->filled('jenis') && in_array($request->get('jenis'), $allowedJenis, true)) {
            $jenisKunci = $request->get('jenis');
        } elseif ($paketDipilih && in_array($paketDipilih->jenis, $allowedJenis, true)) {
            $jenisKunci = $paketDipilih->jenis;
        }
        if ($jenisKunci) {
            $jenisOptions = [$jenisKunci => $jenisOptions[$jenisKunci]];
            $paketList = $paketList->where('jenis', $jenisKunci)->values();
        }

        // Mapel yang sudah dijadwalkan (jenis sama dalam 6 bulan terakhir / paket yang sama) disembunyikan dari pilihan.
        $terjadwalJenis = [];
        $terjadwalPaket = [];
        Ujian::where('waktu_mulai', '>=', now()->subMonths(6))
            ->get(['mapel_id', 'jenis', 'paket_ujian_id'])
            ->each(function ($u) use (&$terjadwalJenis, &$terjadwalPaket) {
                $terjadwalJenis[$u->mapel_id][$u->jenis] = $u->jenis;
                if ($u->paket_ujian_id) {
                    $terjadwalPaket[$u->mapel_id][$u->paket_ujian_id] = (int) $u->paket_ujian_id;
                }
            });

        $ujian = new Ujian([
            'paket_ujian_id' => $paketDipilih?->id,
            'judul' => $paketDipilih?->nama,
            'mapel_id' => $defaultMapelId, 'jenis' => $defaultJenis, 'durasi' => 60, 'kkm' => 75,
            'max_pelanggaran' => 3, 'acak_soal' => true, 'acak_opsi' => false, 'tampilkan_nilai' => true,
            'waktu_mulai' => now()->addDay()->setTime(7, 30), 'waktu_selesai' => now()->addDay()->setTime(9, 30),
        ]);

        return view('ujian.form', [
            'ujian' => $ujian, 'mapelList' => $mapelList,
            'jenisOptions' => $jenisOptions,
            'paketList' => $paketList,
            'jurusanList' => \App\Models\Jurusan::orderBy('kode')->get(),
            'kelasList' => Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get(),
            'eskulList' => Eskul::punyaTabel() ? Eskul::where('is_active', true)->withCount('siswa')->orderBy('nama')->get() : collect(),
            'siswaList' => User::siswa()->with('kelas')->where('is_active', true)->orderBy('kelas_id')->orderBy('name')->get(['id', 'name', 'username', 'kelas_id']),
            'kelasTerpilih' => [],
            'eskulTerpilih' => [],
            'siswaTerpilih' => [],
            'mapelTerpilih' => $defaultMapelId ? [$defaultMapelId] : [],
            'jenisKunci' => $jenisKunci,
            'terjadwalJenis' => array_map('array_values', $terjadwalJenis),
            'terjadwalPaket' => array_map('array_values', $terjadwalPaket),
        ]);
    }

    public function store(Request $request)
    {
        // Dukung input mapel_ids[] (banyak mapel serempak) maupun mapel_id (1 mapel)
        $rawMapelIds = $request->input('mapel_ids', []);
        if (empty($rawMapelIds) && $request->filled('mapel_id')) {
            $rawMapelIds = [$request->input('mapel_id')];
        }
        $mapelIds = array_values(array_unique(array_filter(array_map('intval', (array) $rawMapelIds))));
        $request->merge(['mapel_ids' => $mapelIds]);

        $user = auth()->user();
        $allowedJenis = array_keys(Ujian::jenisTersediaUntuk($user));
        $punyaPaket = Schema::hasTable('paket_ujian') && Schema::hasColumn('ujian', 'paket_ujian_id');

        $baseRules = [
            'kode' => ['nullable', 'string', 'max:30', Rule::unique('ujian', 'kode')],
            'judul' => 'required|string|max:255',
            'mapel_ids' => 'required|array|min:1',
            'mapel_ids.*' => 'exists:mapel,id',
            'jenis' => ['required', Rule::in($allowedJenis)],
            'durasi' => 'required|integer|min:1|max:600',
            'waktu_mulai' => 'required|date',
            'waktu_selesai' => 'required|date|after:waktu_mulai',
            'kkm' => 'required|integer|min:0|max:100',
            'max_pelanggaran' => 'required|integer|min:1|max:10',
            'kelas_ids' => 'nullable|array',
            'kelas_ids.*' => 'exists:kelas,id',
            'eskul_ids' => Ujian::punyaTabelEskul() ? 'nullable|array' : 'nullable',
            'eskul_ids.*' => 'exists:eskul,id',
            'siswa_ids' => Ujian::punyaTabelUjianSiswa() ? 'nullable|array' : 'nullable',
            'siswa_ids.*' => 'exists:users,id',
            'keterangan' => 'nullable|string|max:2000',
        ];
        if ($user->isAdmin() && $punyaPaket) {
            $baseRules['paket_ujian_id'] = ['nullable', 'integer', 'exists:paket_ujian,id'];
        }

        $data = $request->validate($baseRules, [], [
            'kode' => 'Kode ujian', 'mapel_ids' => 'Mata pelajaran', 'paket_ujian_id' => 'Paket ujian',
            'waktu_mulai' => 'Waktu mulai', 'waktu_selesai' => 'Waktu selesai',
            'kelas_ids' => 'Kelas tujuan', 'eskul_ids' => 'Eskul tujuan', 'siswa_ids' => 'Siswa peserta',
            'max_pelanggaran' => 'Batas pelanggaran', 'kkm' => 'KKM',
        ]);

        foreach ($mapelIds as $mId) {
            $this->authorizeMapel((int) $mId);
        }

        $paketId = ($user->isAdmin() && $punyaPaket && ! empty($data['paket_ujian_id']))
            ? (int) $data['paket_ujian_id']
            : null;
        $kelasIds = array_values(array_unique(array_filter(array_map('intval', $data['kelas_ids'] ?? []))));
        $eskulIds = array_values(array_unique(array_filter(array_map('intval', $data['eskul_ids'] ?? []))));
        $siswaIds = array_values(array_unique(array_filter(array_map('intval', $data['siswa_ids'] ?? []))));

        $mapels = Mapel::with(['jurusanList', 'kelas'])->whereIn('id', $mapelIds)->orderBy('nama')->get();
        $punyaEskulMapel = Mapel::punyaKolomEskul() && Ujian::punyaTabelEskul();

        $adaMapelTanpaTarget = $mapels->contains(function (Mapel $m) use ($kelasIds, $eskulIds, $siswaIds, $punyaEskulMapel) {
            return empty($kelasIds) && empty($eskulIds) && empty($siswaIds) && (! $punyaEskulMapel || empty($m->eskul_id));
        });
        if ($adaMapelTanpaTarget) {
            return back()->withInput()->withErrors([
                'kelas_ids' => 'Pilih minimal 1 target peserta (Kelas, Eskul, atau Siswa Perorangan).',
            ]);
        }

        $acakSoal = $request->boolean('acak_soal');
        $acakOpsi = $request->boolean('acak_opsi');
        $tampilkanNilai = $request->boolean('tampilkan_nilai');

        // Jika hanya 1 mapel dipilih, alur langsung ke pemilihan soal ujian tersebut
        if (count($mapelIds) === 1) {
            $singleMapel = $mapels->first();
            $targetEskul = $eskulIds;
            if ($punyaEskulMapel && $singleMapel && $singleMapel->eskul_id && empty($targetEskul) && empty($kelasIds) && empty($siswaIds)) {
                $targetEskul[] = (int) $singleMapel->eskul_id;
            }
            $kode = filled($data['kode'] ?? null)
                ? strtoupper(trim($data['kode']))
                : $this->kodeBaru($data['jenis']);

            $ujian = Ujian::create([
                'kode' => $kode,
                'judul' => $data['judul'],
                'mapel_id' => $mapelIds[0],
                'paket_ujian_id' => $paketId,
                'created_by' => auth()->id(),
                'jenis' => $data['jenis'],
                'durasi' => $data['durasi'],
                'waktu_mulai' => $data['waktu_mulai'],
                'waktu_selesai' => $data['waktu_selesai'],
                'kkm' => $data['kkm'],
                'max_pelanggaran' => $data['max_pelanggaran'],
                'keterangan' => $data['keterangan'] ?? null,
                'acak_soal' => $acakSoal,
                'acak_opsi' => $acakOpsi,
                'tampilkan_nilai' => $tampilkanNilai,
            ]);
            $this->sinkronPesertaUjian($ujian, $kelasIds, $targetEskul, $siswaIds);

            return redirect()->route('ujian.soal', $ujian)
                ->with('success', 'Ujian dibuat. Silakan pilih / generate soal dari bank soal.');
        }

        // Jika banyak mapel dipilih (serempak, misal PTS / PAS untuk banyak pelajaran sekaligus)
        $kelasModels = Kelas::whereIn('id', $kelasIds)->get();
        $sesuaikanKelas = $request->boolean('sesuaikan_kelas_mapel', true);
        $createdCount = 0;

        DB::transaction(function () use ($mapels, $data, $paketId, $kelasIds, $eskulIds, $siswaIds, $kelasModels, $sesuaikanKelas, $punyaEskulMapel, $acakSoal, $acakOpsi, $tampilkanNilai, &$createdCount) {
            foreach ($mapels as $m) {
                $judulDasar = trim($data['judul']);
                $judulUjian = Str::contains(mb_strtolower($judulDasar), mb_strtolower($m->nama))
                    ? $judulDasar
                    : "{$judulDasar} — {$m->nama}";

                $targetEskul = $eskulIds;
                if ($punyaEskulMapel && $m->eskul_id && ! in_array((int) $m->eskul_id, $targetEskul, true)) {
                    $targetEskul[] = (int) $m->eskul_id;
                }

                // Tentukan kelas tujuan untuk mapel ini
                $targetKelasIds = $kelasIds;
                if ($sesuaikanKelas && ! empty($kelasIds)) {
                    $mapelKelasIds = $m->kelas->pluck('id')->all();
                    $mapelJurusanIds = array_values(array_unique(array_filter(array_merge(
                        $m->jurusan_id ? [(int) $m->jurusan_id] : [],
                        $m->jurusanList->pluck('id')->map(fn ($v) => (int) $v)->all()
                    ))));

                    if (! empty($mapelKelasIds)) {
                        $matched = array_values(array_intersect($kelasIds, $mapelKelasIds));
                        if (! empty($matched)) {
                            $targetKelasIds = $matched;
                        }
                    } elseif (! empty($mapelJurusanIds)) {
                        $matched = $kelasModels->whereIn('jurusan_id', $mapelJurusanIds)->pluck('id')->all();
                        if (! empty($matched)) {
                            $targetKelasIds = array_values($matched);
                        }
                    }
                }

                $u = Ujian::create([
                    'kode' => $this->kodeBaru($data['jenis']),
                    'judul' => $judulUjian,
                    'mapel_id' => $m->id,
                    'paket_ujian_id' => $paketId,
                    'created_by' => auth()->id(),
                    'jenis' => $data['jenis'],
                    'durasi' => $data['durasi'],
                    'waktu_mulai' => $data['waktu_mulai'],
                    'waktu_selesai' => $data['waktu_selesai'],
                    'kkm' => $data['kkm'],
                    'max_pelanggaran' => $data['max_pelanggaran'],
                    'keterangan' => $data['keterangan'] ?? null,
                    'acak_soal' => $acakSoal,
                    'acak_opsi' => $acakOpsi,
                    'tampilkan_nilai' => $tampilkanNilai,
                ]);
                $this->sinkronPesertaUjian($u, $targetKelasIds, $targetEskul, $siswaIds);
                $createdCount++;
            }
        });

        return redirect()->route('ujian.index', array_filter([
            'paket' => $paketId,
            'jenis' => $paketId ? null : $data['jenis'],
            'mode' => 'jadwal',
        ]))->with('success', "Berhasil membuat {$createdCount} ujian {$data['jenis']} secara serempak. Silakan sesuaikan jadwal masing-masing mata pelajaran di bawah lalu klik Simpan Semua Jadwal.");
    }

    public function edit(Ujian $ujian)
    {
        $this->authorizeKelolaJadwal($ujian);
        $user = auth()->user();
        $punyaPaket = Schema::hasTable('paket_ujian') && Schema::hasColumn('ujian', 'paket_ujian_id');

        return view('ujian.form', [
            'ujian' => $ujian, 'mapelList' => $this->mapelList(),
            'jenisOptions' => Ujian::jenisTersediaUntuk($user),
            'paketList' => $punyaPaket && $user->isAdmin() ? PaketUjian::orderByDesc('id')->get(['id', 'nama', 'jenis']) : collect(),
            'jurusanList' => \App\Models\Jurusan::orderBy('kode')->get(),
            'kelasList' => Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get(),
            'eskulList' => Eskul::punyaTabel() ? Eskul::where('is_active', true)->withCount('siswa')->orderBy('nama')->get() : collect(),
            'siswaList' => User::siswa()->with('kelas')->where('is_active', true)->orderBy('kelas_id')->orderBy('name')->get(['id', 'name', 'username', 'kelas_id']),
            'kelasTerpilih' => $ujian->kelas()->pluck('kelas.id')->all(),
            'eskulTerpilih' => Ujian::punyaTabelEskul() ? $ujian->eskul()->pluck('eskul.id')->all() : [],
            'siswaTerpilih' => Ujian::punyaTabelUjianSiswa() ? $ujian->siswaPeserta()->pluck('users.id')->all() : [],
            'mapelTerpilih' => [$ujian->mapel_id],
        ]);
    }

    public function update(Request $request, Ujian $ujian)
    {
        $this->authorizeKelolaJadwal($ujian);
        $data = $this->validated($request, $ujian->id);
        $this->authorizeMapel((int) $data['mapel_id']);
        $kelasIds = $data['kelas_ids'];
        $eskulIds = $data['eskul_ids'];
        $siswaIds = $data['siswa_ids'];
        unset($data['kelas_ids'], $data['eskul_ids'], $data['siswa_ids']);

        $ujian->update($data);
        $this->sinkronPesertaUjian($ujian, $kelasIds, $eskulIds, $siswaIds);

        return redirect()->route('ujian.index', array_filter(['paket' => $ujian->paket_ujian_id]))->with('success', 'Ujian diperbarui.');
    }

    public function destroy(Ujian $ujian)
    {
        $this->authorizeKelolaJadwal($ujian);
        $ujian->delete();

        return back()->with('success', 'Ujian dihapus beserta hasilnya.');
    }

    /**
     * Nama Fungsi: bulkDestroy
     * Algoritma:
     * 1. Validasi daftar ID ujian yang dicentang pada halaman Kelola Ujian.
     * 2. Muat ujian dalam cakupan kelola pengguna beserta relasi `pembuat`, lalu saring hanya ujian yang memenuhi `bolehDiaturOleh()`.
     * 3. Hapus seluruh ujian yang valid dalam transaksi database (soal di Bank Soal tetap aman) dan kembalikan pesan hasil.
     */
    public function bulkDestroy(Request $request)
    {
        $user = auth()->user();
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $targets = Ujian::with('pembuat')
            ->dapatDikelola($user)
            ->whereIn('id', $data['ids'])
            ->get()
            ->filter(fn (Ujian $u) => $u->bolehDiaturOleh($user));

        if ($targets->isEmpty()) {
            return back()->with('error', 'Tidak ada ujian yang dapat dihapus (ujian panitia/Admin hanya dapat dihapus oleh Admin).');
        }

        $deleted = 0;
        DB::transaction(function () use ($targets, &$deleted) {
            foreach ($targets as $u) {
                $u->delete();
                $deleted++;
            }
        });

        return back()->with('success', "{$deleted} ujian berhasil dihapus beserta hasilnya (soal di Bank Soal tetap aman).");
    }

    /**
     * Nama Fungsi: toggle
     * Algoritma:
     * 1. Pastikan pengguna berhak mengatur ujian (`authorizeKelolaJadwal`).
     * 2. Saat mengaktifkan, pastikan ujian memiliki target peserta (`punyaTargetPeserta`).
     * 3. Ubah status `is_active` dan sertakan catatan pengingat bila soal masih kosong.
     */
    public function toggle(Ujian $ujian)
    {
        $this->authorizeKelolaJadwal($ujian);
        if (! $ujian->is_active && ! $ujian->punyaTargetPeserta()) {
            return back()->with('error', 'Ujian belum memiliki target peserta (kelas, eskul, atau siswa perorangan).');
        }

        $ujian->update(['is_active' => ! $ujian->is_active]);
        $catatan = $ujian->is_active && $ujian->soal()->count() === 0
            ? ' (Catatan: soal masih 0 — siswa baru dapat mengerjakan setelah soal dipasang).'
            : '';

        return back()->with('success', 'Ujian ' . ($ujian->is_active ? 'diaktifkan' : 'dinonaktifkan') . '.' . $catatan);
    }

    /**
     * Nama Fungsi: bulkStatus
     * Algoritma:
     * 1. Validasi `aksi` (`aktifkan_terpilih`, `nonaktifkan_terpilih`, `aktifkan_semua`, `nonaktifkan_semua`) serta filter/IDs.
     * 2. Untuk aksi `*_terpilih`, ambil ujian tercentang sesuai `ids[]`; untuk aksi `*_semua`, ambil seluruh ujian yang cocok dengan filter aktif pada Kelola Ujian.
     * 3. Saring berdasarkan `bolehDiaturOleh()`, lewati ujian tanpa target peserta saat aktivasi, lalu perbarui status `is_active` dalam transaksi database.
     */
    public function bulkStatus(Request $request)
    {
        $user = auth()->user();
        $data = $request->validate([
            'aksi' => ['required', Rule::in(['aktifkan_terpilih', 'nonaktifkan_terpilih', 'aktifkan_semua', 'nonaktifkan_semua'])],
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer'],
        ]);

        $aktifkan = str_starts_with($data['aksi'], 'aktifkan');
        $semua = str_ends_with($data['aksi'], '_semua');
        $punyaPaket = Schema::hasTable('paket_ujian') && Schema::hasColumn('ujian', 'paket_ujian_id');

        if ($semua) {
            $punyaEskul = Ujian::punyaTabelEskul();
            $punyaUjianSiswa = Ujian::punyaTabelUjianSiswa();
            $candidates = Ujian::with('pembuat')
                ->withCount('soal')
                ->dapatDikelola($user)
                ->when($request->mapel, fn ($q, $v) => $q->where('mapel_id', (int) $v))
                ->when($request->kelas, function ($q, $v) use ($punyaEskul, $punyaUjianSiswa) {
                    $kid = (int) $v;
                    $q->where(function ($w) use ($kid, $punyaEskul, $punyaUjianSiswa) {
                        $w->whereHas('kelas', fn ($k) => $k->where('kelas.id', $kid));
                        if ($punyaUjianSiswa) {
                            $w->orWhereHas('siswaPeserta', fn ($s) => $s->where('users.kelas_id', $kid));
                        }
                        if ($punyaEskul) {
                            $w->orWhereHas('eskul.siswa', fn ($s) => $s->where('users.kelas_id', $kid));
                        }
                    });
                })
                ->when($request->jenis, fn ($q, $v) => $q->where('jenis', $v))
                ->when($punyaPaket && $request->filled('paket'), fn ($q) => $q->where('paket_ujian_id', (int) $request->input('paket')))
                ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('judul', 'like', "%$v%")->orWhere('kode', 'like', "%$v%")))
                ->get();
        } else {
            $ids = array_values(array_unique(array_filter(array_map('intval', $data['ids'] ?? []))));
            if (empty($ids)) {
                return back()->with('error', 'Pilih minimal 1 mata pelajaran / ujian terlebih dahulu.');
            }
            $candidates = Ujian::with('pembuat')
                ->withCount('soal')
                ->dapatDikelola($user)
                ->whereIn('id', $ids)
                ->get();
        }

        $targets = $candidates->filter(fn (Ujian $u) => $u->bolehDiaturOleh($user));
        if ($targets->isEmpty()) {
            return back()->with('error', 'Tidak ada ujian yang dapat diubah statusnya pada pilihan tersebut.');
        }

        $updated = 0;
        $tanpaPeserta = 0;
        $tanpaSoal = 0;

        DB::transaction(function () use ($targets, $aktifkan, &$updated, &$tanpaPeserta, &$tanpaSoal) {
            foreach ($targets as $u) {
                if ($aktifkan && ! $u->punyaTargetPeserta()) {
                    $tanpaPeserta++;

                    continue;
                }
                if ($u->is_active !== $aktifkan) {
                    $u->update(['is_active' => $aktifkan]);
                }
                $updated++;
                if ($aktifkan && (int) ($u->soal_count ?? 0) === 0) {
                    $tanpaSoal++;
                }
            }
        });

        if ($updated === 0 && $tanpaPeserta > 0) {
            return back()->with('error', 'Ujian tidak dapat diaktifkan karena belum memiliki target peserta (kelas/eskul/siswa).');
        }

        $pesan = $updated . ' ujian berhasil ' . ($aktifkan ? 'diaktifkan' : 'dinonaktifkan') . '.';
        if ($tanpaPeserta > 0) {
            $pesan .= " {$tanpaPeserta} dilewati karena belum ada target peserta.";
        }
        if ($tanpaSoal > 0) {
            $pesan .= " ({$tanpaSoal} ujian masih 0 soal — segera pasang soal sebelum dimulai.)";
        }

        return back()->with('success', $pesan);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $user = auth()->user();
        $allowedJenis = array_keys(Ujian::jenisTersediaUntuk($user));
        $punyaPaket = Schema::hasTable('paket_ujian') && Schema::hasColumn('ujian', 'paket_ujian_id');

        $rules = [
            'kode' => ['nullable', 'string', 'max:30', Rule::unique('ujian', 'kode')->ignore($ignoreId)],
            'judul' => 'required|string|max:255',
            'mapel_id' => 'required|exists:mapel,id',
            'jenis' => ['required', Rule::in($allowedJenis)],
            'durasi' => 'required|integer|min:1|max:600',
            'waktu_mulai' => 'required|date',
            'waktu_selesai' => 'required|date|after:waktu_mulai',
            'kkm' => 'required|integer|min:0|max:100',
            'max_pelanggaran' => 'required|integer|min:1|max:10',
            'kelas_ids' => 'nullable|array',
            'kelas_ids.*' => 'exists:kelas,id',
            'eskul_ids' => Ujian::punyaTabelEskul() ? 'nullable|array' : 'nullable',
            'eskul_ids.*' => 'exists:eskul,id',
            'siswa_ids' => Ujian::punyaTabelUjianSiswa() ? 'nullable|array' : 'nullable',
            'siswa_ids.*' => 'exists:users,id',
            'keterangan' => 'nullable|string|max:2000',
        ];
        if ($user->isAdmin() && $punyaPaket) {
            $rules['paket_ujian_id'] = ['nullable', 'integer', 'exists:paket_ujian,id'];
        }

        $data = $request->validate($rules, [], [
            'kode' => 'Kode ujian', 'mapel_id' => 'Mata pelajaran', 'paket_ujian_id' => 'Paket ujian',
            'waktu_mulai' => 'Waktu mulai', 'waktu_selesai' => 'Waktu selesai',
            'kelas_ids' => 'Kelas tujuan', 'eskul_ids' => 'Eskul tujuan', 'siswa_ids' => 'Siswa peserta',
            'max_pelanggaran' => 'Batas pelanggaran', 'kkm' => 'KKM',
        ]);

        if ($user->isAdmin() && $punyaPaket) {
            $data['paket_ujian_id'] = ! empty($data['paket_ujian_id']) ? (int) $data['paket_ujian_id'] : null;
        } else {
            unset($data['paket_ujian_id']);
        }

        $kelasIds = array_values(array_unique(array_filter(array_map('intval', $data['kelas_ids'] ?? []))));
        $eskulIds = array_values(array_unique(array_filter(array_map('intval', $data['eskul_ids'] ?? []))));
        $siswaIds = array_values(array_unique(array_filter(array_map('intval', $data['siswa_ids'] ?? []))));

        if (empty($kelasIds) && empty($eskulIds) && empty($siswaIds)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'kelas_ids' => 'Pilih minimal 1 target peserta (Kelas, Eskul, atau Siswa Perorangan).',
            ]);
        }

        $data['kelas_ids'] = $kelasIds;
        $data['eskul_ids'] = $eskulIds;
        $data['siswa_ids'] = $siswaIds;
        $data['kode'] = filled($data['kode'] ?? null)
            ? strtoupper(trim($data['kode']))
            : $this->kodeBaru($data['jenis']);
        $data['acak_soal'] = $request->boolean('acak_soal');
        $data['acak_opsi'] = $request->boolean('acak_opsi');
        $data['tampilkan_nilai'] = $request->boolean('tampilkan_nilai');

        return $data;
    }

    /**
     * Nama Fungsi: sinkronPesertaUjian
     * Algoritma: Menyinkronkan relasi target peserta ujian ke tabel `ujian_kelas`, `ujian_eskul` (jika tersedia), dan `ujian_siswa` (jika tersedia).
     */
    private function sinkronPesertaUjian(Ujian $ujian, array $kelasIds, array $eskulIds, array $siswaIds): void
    {
        $ujian->kelas()->sync($kelasIds);

        if (Ujian::punyaTabelEskul()) {
            $ujian->eskul()->sync($eskulIds);
        }

        if (Ujian::punyaTabelUjianSiswa()) {
            $validSiswa = empty($siswaIds) ? [] : User::siswa()->whereIn('id', $siswaIds)->pluck('id')->all();
            $ujian->siswaPeserta()->sync($validSiswa);
        }
    }

    private function kodeBaru(string $jenis): string
    {
        do {
            $kode = strtoupper($jenis) . '-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));
        } while (Ujian::where('kode', $kode)->exists());

        return $kode;
    }

    // ================= Soal ujian =================

    public function preview(Request $request, Ujian $ujian)
    {
        $this->authorizeUjian($ujian);
        $ujian->load(['mapel', 'kelas', 'soal.passage']);
        $soalList = $ujian->soal->values();
        $mode = $request->get('mode') === 'all' ? 'all' : 'interaktif';
        $tampilkanKunci = $request->boolean('kunci', true);

        $halamanData = Ujian::kelompokkanHalaman($soalList);
        $halamanList = $halamanData['halaman'];
        $soalKeHalaman = $halamanData['soal_ke_halaman'];

        return view('ujian.preview', compact('ujian', 'soalList', 'mode', 'tampilkanKunci', 'halamanList', 'soalKeHalaman'));
    }

    public function soal(Request $request, Ujian $ujian)
    {
        $this->authorizeUjian($ujian);
        $ujian->load(['mapel', 'kelas', 'soal.mapel', 'soal.passage', 'pembuat']);
        $terpasang = $ujian->soal->pluck('id');

        $mapelList = Mapel::dapatDikelola(auth()->user())->withCount('soal')->orderBy('nama')->get();
        $selectedMapel = $request->get('mapel', (string) $ujian->mapel_id);
        if ($selectedMapel !== 'all' && ! $mapelList->contains('id', (int) $selectedMapel)) {
            $selectedMapel = (string) $ujian->mapel_id;
        }

        $bank = Soal::with('mapel')->dapatDikelola(auth()->user())
            ->whereNotIn('soal.id', $terpasang)
            ->when($selectedMapel !== 'all', fn ($q) => $q->where('mapel_id', $selectedMapel))
            ->when($request->tipe, fn ($q, $v) => $q->where('tipe', $v))
            ->when($request->q, fn ($q, $v) => $q->where('pertanyaan', 'like', "%$v%"))
            ->latest()->get();

        $targetMapelId = $selectedMapel !== 'all' ? (int) $selectedMapel : $ujian->mapel_id;
        $sisaPg = Soal::where('mapel_id', $targetMapelId)->where('tipe', 'pg')->whereNotIn('id', $terpasang)->count();
        $sisaEssay = Soal::where('mapel_id', $targetMapelId)->where('tipe', 'essay')->whereNotIn('id', $terpasang)->count();
        $punyaKolomHalaman = Ujian::punyaKolomHalaman();

        return view('ujian.soal', compact('ujian', 'bank', 'mapelList', 'selectedMapel', 'targetMapelId', 'sisaPg', 'sisaEssay', 'punyaKolomHalaman'));
    }

    private function attach(Ujian $ujian, array $ids): int
    {
        $existing = $ujian->soal()->pluck('soal.id')->all();
        $ids = array_values(array_diff(array_map('intval', $ids), $existing));
        $start = (int) DB::table('ujian_soal')->where('ujian_id', $ujian->id)->max('urutan');
        $attach = [];
        foreach ($ids as $i => $id) {
            $attach[$id] = ['urutan' => $start + $i + 1];
        }
        $ujian->soal()->attach($attach);

        return count($attach);
    }

    public function attachSoal(Request $request, Ujian $ujian)
    {
        $this->authorizeUjian($ujian);
        $ids = Soal::dapatDikelola(auth()->user())->whereIn('soal.id', (array) $request->input('ids', []))->pluck('soal.id')->all();
        $n = $this->attach($ujian, $ids);

        return back()->with('success', "$n soal dari bank soal berhasil dipasang ke ujian.");
    }

    public function generateSoal(Request $request, Ujian $ujian)
    {
        $this->authorizeUjian($ujian);
        $data = $request->validate([
            'mapel_id' => 'nullable|exists:mapel,id',
            'jumlah_pg' => 'nullable|integer|min:0|max:500',
            'jumlah_essay' => 'nullable|integer|min:0|max:100',
        ]);
        $targetMapelId = (int) ($data['mapel_id'] ?? $ujian->mapel_id);
        $this->authorizeMapel($targetMapelId);
        $terpasang = $ujian->soal()->pluck('soal.id');

        $pick = function ($tipe, $n) use ($targetMapelId, $terpasang) {
            if ($n <= 0) {
                return [];
            }

            return Soal::where('mapel_id', $targetMapelId)->where('tipe', $tipe)
                ->whereNotIn('id', $terpasang)->inRandomOrder()->limit($n)->pluck('id')->all();
        };

        $ids = array_merge($pick('pg', (int) ($data['jumlah_pg'] ?? 0)), $pick('essay', (int) ($data['jumlah_essay'] ?? 0)));
        $n = $this->attach($ujian, $ids);

        return back()->with('success', "Generate selesai: $n soal diambil acak dari bank soal.");
    }

    public function storeSoalBaru(Request $request, Ujian $ujian)
    {
        $this->authorizeUjian($ujian);
        $request->merge(['mapel_id' => $ujian->mapel_id]);
        $data = $request->validate(SoalController::rules(), [], SoalController::attributes());
        if ($data['tipe'] === 'pg' && empty($data['opsi_' . strtolower((string) $data['kunci'])])) {
            return back()->withInput()->withErrors(['kunci' => 'Kunci jawaban menunjuk ke opsi yang kosong.']);
        }

        $attrs = SoalController::normalisasi($data) + ['created_by' => auth()->id()];
        $attrs = SoalController::prosesMediaDanWacana($request, $attrs);

        $soal = Soal::create($attrs);
        $this->attach($ujian, [$soal->id]);

        return back()->with('success', 'Soal baru disimpan ke bank soal dan ditambahkan ke ujian.');
    }

    /**
     * Nama Fungsi: importSoal
     * Algoritma:
     * 1. Validasi tipe soal dan file Excel/CSV serta pastikan pengguna berhak mengelola ujian/mapel terkait.
     * 2. Jalankan `SoalController::imporDariFile()` untuk menyimpan soal ke Bank Soal pada mapel ujian ini.
     * 3. Pasang otomatis soal baru tersebut ke ujian (kecuali opsi `pasang_ke_ujian` dimatikan) dan tampilkan ringkasan hasil impor.
     */
    public function importSoal(Request $request, Ujian $ujian, ExcelService $excel)
    {
        $this->authorizeUjian($ujian);
        $request->validate([
            'tipe' => 'required|in:pg,essay',
            'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120',
        ], [], ['file' => 'File soal']);

        try {
            $hasil = SoalController::imporDariFile($request, $excel, (int) $ujian->mapel_id, (string) $request->tipe);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file: ' . $e->getMessage());
        }

        $ok = count($hasil['ids']);
        $dipasang = 0;
        if ($ok > 0 && $request->boolean('pasang_ke_ujian', true)) {
            $dipasang = $this->attach($ujian, $hasil['ids']);
        }

        $gagal = $hasil['gagal'];
        $pesan = $ok > 0
            ? "Impor selesai: {$ok} soal masuk Bank Soal" . ($dipasang > 0 ? " dan {$dipasang} soal langsung dipasang ke ujian." : '.')
            : 'Tidak ada soal valid yang dapat diimpor.';

        if ($gagal) {
            $pesan .= ' ' . count($gagal) . ' baris dilewati.';
        }

        $resp = back()->with($ok > 0 ? 'success' : 'error', $pesan);

        return $gagal ? $resp->with('import_errors', array_slice($gagal, 0, 30)) : $resp;
    }

    /**
     * Nama Fungsi: exportSoal
     * Algoritma: Muat seluruh soal yang terpasang pada ujian beserta mapel & wacananya, lalu unduh sebagai file Excel siap pakai ulang.
     */
    public function exportSoal(Ujian $ujian, ExcelService $excel)
    {
        $this->authorizeUjian($ujian);
        $ujian->load(['mapel', 'soal.mapel', 'soal.passage']);

        return SoalController::eksporKoleksi(
            $ujian->soal->values(),
            $excel,
            'soal_' . Str::slug($ujian->kode) . '.xlsx',
            'Soal Ujian',
            "{$ujian->judul} ({$ujian->mapel?->nama}) - Ekspor Soal HilalSmart"
        );
    }

    /**
     * Nama Fungsi: updateUrutanSoal
     * Algoritma:
     * 1. Validasi array ID soal (`order`) dari drag-and-drop atau tombol panah Naik/Turun.
     * 2. Perbarui nilai kolom `urutan` (`1..N`) pada tabel `ujian_soal` dalam satu transaksi database.
     * 3. Kembalikan respons JSON sukses agar perubahan tersimpan tanpa reload halaman.
     */
    public function updateUrutanSoal(Request $request, Ujian $ujian)
    {
        $this->authorizeUjian($ujian);
        $data = $request->validate([
            'order' => 'required|array|min:1',
            'order.*' => 'integer',
        ]);

        DB::transaction(function () use ($ujian, $data) {
            foreach (array_values($data['order']) as $idx => $soalId) {
                DB::table('ujian_soal')
                    ->where('ujian_id', $ujian->id)
                    ->where('soal_id', (int) $soalId)
                    ->update(['urutan' => $idx + 1]);
            }
        });

        return response()->json(['ok' => true, 'message' => 'Urutan soal tersimpan.']);
    }

    /**
     * Nama Fungsi: gabungHalaman
     * Algoritma:
     * 1. Pastikan kolom `ujian_soal.halaman` tersedia; jika belum, beri pesan instruksi migrasi.
     * 2. Tangani aksi `gabung_rentang` (No. dari s.d. sampai), `gabung_pilih` (rapatkan urutan soal tercentang lalu beri grup halaman baru), `pisah_pilih`, atau `pisah_semua`.
     * 3. Simpan perubahan grup halaman pada `ujian_soal` di dalam transaksi database.
     */
    public function gabungHalaman(Request $request, Ujian $ujian)
    {
        $this->authorizeUjian($ujian);

        if (! Ujian::punyaKolomHalaman()) {
            return back()->with('error', 'Fitur Gabung Soal 1 Halaman membutuhkan migrasi database. Jalankan "php artisan migrate --force" di server.');
        }

        $data = $request->validate([
            'aksi' => ['required', Rule::in(['gabung_rentang', 'gabung_pilih', 'pisah_pilih', 'pisah_semua'])],
            'dari' => 'nullable|integer|min:1',
            'sampai' => 'nullable|integer|min:1',
            'soal_ids' => 'nullable|array',
            'soal_ids.*' => 'integer',
        ]);

        $aksi = $data['aksi'];

        if ($aksi === 'pisah_semua') {
            DB::table('ujian_soal')->where('ujian_id', $ujian->id)->update(['halaman' => null]);

            return back()->with('success', 'Semua grup halaman dipisahkan. Tiap soal kini tampil 1 nomor per halaman.');
        }

        if ($aksi === 'pisah_pilih') {
            $ids = array_values(array_unique(array_map('intval', $data['soal_ids'] ?? [])));
            if (empty($ids)) {
                return back()->with('error', 'Pilih minimal 1 soal yang ingin dipisah dari grup halaman.');
            }
            DB::table('ujian_soal')
                ->where('ujian_id', $ujian->id)
                ->whereIn('soal_id', $ids)
                ->update(['halaman' => null]);

            return back()->with('success', count($ids) . ' soal dilepas dari grup halaman.');
        }

        $semuaIds = $ujian->soal()->pluck('soal.id')->map(fn ($id) => (int) $id)->values()->all();
        $nextGrup = ((int) DB::table('ujian_soal')->where('ujian_id', $ujian->id)->max('halaman')) + 1;

        if ($aksi === 'gabung_rentang') {
            $dari = (int) ($data['dari'] ?? 1);
            $sampai = (int) ($data['sampai'] ?? $dari);
            if ($dari > $sampai) {
                [$dari, $sampai] = [$sampai, $dari];
            }

            $awalIdx = max(0, $dari - 1);
            $akhirIdx = min(count($semuaIds) - 1, $sampai - 1);
            $targetIds = $akhirIdx >= $awalIdx
                ? array_slice($semuaIds, $awalIdx, ($akhirIdx - $awalIdx) + 1)
                : [];

            if (count($targetIds) < 2) {
                return back()->with('error', 'Rentang penggabungan minimal harus mencakup 2 nomor soal.');
            }

            DB::table('ujian_soal')
                ->where('ujian_id', $ujian->id)
                ->whereIn('soal_id', $targetIds)
                ->update(['halaman' => $nextGrup]);

            return back()->with('success', "Soal No. {$dari} s.d. {$sampai} (" . count($targetIds) . ' soal) berhasil digabung tampil dalam 1 halaman.');
        }

        // gabung_pilih: satukan soal tercentang agar berurutan berdampingan mulai dari posisi teratasnya
        $dipilih = array_values(array_unique(array_map('intval', $data['soal_ids'] ?? [])));
        $selectedOrdered = array_values(array_filter($semuaIds, fn ($id) => in_array($id, $dipilih, true)));

        if (count($selectedOrdered) < 2) {
            return back()->with('error', 'Centang minimal 2 soal yang ingin digabung dalam 1 halaman.');
        }

        $firstPos = null;
        foreach ($semuaIds as $pos => $id) {
            if (in_array($id, $selectedOrdered, true)) {
                $firstPos = $pos;
                break;
            }
        }

        $sebelum = [];
        $sesudah = [];
        foreach ($semuaIds as $pos => $id) {
            if (in_array($id, $selectedOrdered, true)) {
                continue;
            }
            if ($pos < $firstPos) {
                $sebelum[] = $id;
            } else {
                $sesudah[] = $id;
            }
        }

        $urutanBaru = array_merge($sebelum, $selectedOrdered, $sesudah);

        DB::transaction(function () use ($ujian, $urutanBaru, $selectedOrdered, $nextGrup) {
            foreach ($urutanBaru as $idx => $sId) {
                DB::table('ujian_soal')
                    ->where('ujian_id', $ujian->id)
                    ->where('soal_id', $sId)
                    ->update(['urutan' => $idx + 1]);
            }

            DB::table('ujian_soal')
                ->where('ujian_id', $ujian->id)
                ->whereIn('soal_id', $selectedOrdered)
                ->update(['halaman' => $nextGrup]);
        });

        return back()->with('success', count($selectedOrdered) . ' soal terpilih berhasil dirapatkan dan digabung dalam 1 halaman.');
    }

    public function detachSoal(Ujian $ujian, Soal $soal)
    {
        $this->authorizeUjian($ujian);
        $ujian->soal()->detach($soal->id);

        return back()->with('success', 'Soal dilepas dari ujian (tetap ada di bank soal).');
    }

    public function detachAll(Ujian $ujian)
    {
        $this->authorizeUjian($ujian);
        $ujian->soal()->detach();

        return back()->with('success', 'Semua soal dilepas dari ujian.');
    }

    // ================= Hasil =================

    private function daftarSiswa(Ujian $ujian, ?int $kelasId = null)
    {
        $kelasIds = $kelasId ? [$kelasId] : $ujian->kelas->pluck('id')->all();

        return User::siswa()->with('kelas')->whereIn('kelas_id', $kelasIds)
            ->orderBy('kelas_id')->orderBy('name')->get();
    }

    public function hasil(Request $request, Ujian $ujian)
    {
        $this->authorizeUjian($ujian);
        $ujian->load(['mapel', 'kelas', 'pembuat'])->loadCount('soal');

        $siswa = $this->daftarSiswa($ujian, $request->kelas ? (int) $request->kelas : null);
        $peserta = UjianPeserta::where('ujian_id', $ujian->id)->get()->keyBy('user_id');
        $ids = $siswa->pluck('id');
        $selesai = $peserta->where('status', 'selesai')->whereIn('user_id', $ids);

        $ringkas = [
            'total' => $siswa->count(),
            'selesai' => $selesai->count(),
            'berlangsung' => $peserta->where('status', 'berlangsung')->whereIn('user_id', $ids)->count(),
            'rata' => $selesai->count() ? round((float) $selesai->avg('nilai'), 2) : 0,
            'tuntas' => $selesai->filter(fn ($p) => (float) $p->nilai >= $ujian->kkm)->count(),
        ];

        return view('ujian.hasil', compact('ujian', 'siswa', 'peserta', 'ringkas'));
    }

    public function exportHasil(Ujian $ujian, ExcelService $excel)
    {
        $this->authorizeUjian($ujian);
        $ujian->load(['mapel', 'kelas']);
        $siswa = $this->daftarSiswa($ujian);
        $peserta = UjianPeserta::where('ujian_id', $ujian->id)->get()->keyBy('user_id');

        $rows = $siswa->values()->map(function ($m, $i) use ($peserta, $ujian) {
            $p = $peserta->get($m->id);

            return [
                $i + 1, $m->username, $m->name, $m->kelas?->nama,
                $p ? ($p->isSelesai() ? 'Selesai' : 'Berlangsung') : 'Belum ikut',
                $p?->nilai ?? '',
                $p && $p->isSelesai() ? ((float) $p->nilai >= $ujian->kkm ? 'Tuntas' : 'Belum tuntas') : '',
                $p?->pelanggaran ?? '', $p?->selesai_at?->format('d/m/Y H:i') ?? '', $p?->catatan ?? '',
            ];
        })->all();

        return $excel->download(
            'hasil_' . Str::slug($ujian->kode) . '.xlsx',
            ['No', 'NIS', 'Nama', 'Kelas', 'Status', 'Nilai', 'Ketuntasan', 'Pelanggaran', 'Selesai', 'Catatan'],
            $rows, 'Hasil',
            [$ujian->judul . ' - ' . $ujian->mapel->nama . ' (' . $ujian->jenis_label . ') | KKM ' . $ujian->kkm]
        );
    }

    public function detailPeserta(Ujian $ujian, UjianPeserta $peserta, PenilaianService $penilaian)
    {
        $this->authorizeUjian($ujian);
        abort_unless($peserta->ujian_id === $ujian->id, 404);
        $peserta->load(['user.kelas', 'jawaban']);
        $ujian->load('soal.passage', 'mapel');
        $jawaban = $peserta->jawaban->keyBy('soal_id');
        $urutan = $peserta->urutan_soal ?: $ujian->soal->pluck('id')->all();
        $soalList = $ujian->soal->sortBy(fn ($s) => array_search($s->id, $urutan))->values();

        return view('ujian.peserta', compact('ujian', 'peserta', 'jawaban', 'soalList', 'penilaian'));
    }

    public function updateSkor(Request $request, Ujian $ujian, UjianPeserta $peserta, PenilaianService $penilaian)
    {
        $this->authorizeUjian($ujian);
        abort_unless($peserta->ujian_id === $ujian->id, 404);
        abort_unless($peserta->isSelesai(), 422, 'Ujian peserta belum selesai.');
        $skor = (array) $request->input('skor', []);
        $soalMap = $ujian->soal->keyBy('id');

        foreach ($skor as $soalId => $nilai) {
            $soal = $soalMap->get((int) $soalId);
            if (! $soal || $soal->isPg() || $nilai === null || $nilai === '' || ! is_numeric($nilai)) {
                continue;
            }
            $nilai = max(0, min((float) $nilai, (float) $soal->bobot));
            Jawaban::updateOrCreate(
                ['ujian_peserta_id' => $peserta->id, 'soal_id' => $soal->id],
                ['skor' => $nilai, 'skor_manual' => true]
            );
        }
        $penilaian->hitungNilai($peserta);

        return back()->with('success', 'Skor essay diperbarui. Nilai akhir: ' . $peserta->nilai);
    }

    public function resetPesertaMassal(Request $request, Ujian $ujian)
    {
        $this->authorizeKelolaJadwal($ujian);
        $data = $request->validate([
            'peserta_ids' => 'required|array|min:1',
            'peserta_ids.*' => 'integer',
        ], ['peserta_ids.required' => 'Pilih minimal satu siswa yang akan direset.']);

        $jumlah = UjianPeserta::where('ujian_id', $ujian->id)
            ->whereIn('id', $data['peserta_ids'])
            ->get()
            ->each->delete()
            ->count();

        return back()->with('success', "{$jumlah} peserta direset. Siswa dapat mengulang ujian.");
    }

    public function resetPeserta(Ujian $ujian, UjianPeserta $peserta)
    {
        $this->authorizeKelolaJadwal($ujian);
        abort_unless($peserta->ujian_id === $ujian->id, 404);
        $peserta->delete();

        return back()->with('success', 'Data ujian peserta direset. Siswa dapat mengulang ujian.');
    }

    /**
     * Nama Fungsi: updateJadwalSatu
     * Algoritma: Simpan jadwal (mulai, selesai, durasi, aktif) untuk satu ujian saja tanpa membuka Edit Lengkap.
     * Mengembalikan JSON agar tombol simpan per baris tidak memuat ulang halaman.
     */
    public function updateJadwalSatu(Request $request, Ujian $ujian)
    {
        $user = auth()->user();
        $ujian->loadMissing('pembuat');
        if (! Ujian::dapatDikelola($user)->whereKey($ujian->id)->exists() || ! $ujian->bolehDiaturOleh($user)) {
            return response()->json(['ok' => false, 'message' => 'Ujian ini diatur oleh Admin/Panitia.'], 403);
        }

        $data = $request->validate([
            'waktu_mulai' => 'required|date',
            'waktu_selesai' => 'required|date|after:waktu_mulai',
            'durasi' => 'required|integer|min:1|max:600',
            'is_active' => 'nullable|boolean',
        ], [], ['waktu_mulai' => 'Waktu mulai', 'waktu_selesai' => 'Waktu selesai', 'durasi' => 'Durasi']);

        $ujian->update([
            'waktu_mulai' => $data['waktu_mulai'],
            'waktu_selesai' => $data['waktu_selesai'],
            'durasi' => (int) $data['durasi'],
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        return response()->json(['ok' => true, 'message' => 'Jadwal ' . $ujian->judul . ' disimpan.']);
    }

    // ================= Update Jadwal & Aktivasi Serempak =================

    /**
     * Nama Fungsi: updateJadwalSerempak
     * Algoritma:
     * 1. Validasi daftar jadwal tiap ujian (`waktu_mulai`, `waktu_selesai` > mulai, `durasi`, `is_active`).
     * 2. Dalam transaksi database, periksa hak kelola mapel dan `bolehDiaturOleh()`: lewati ujian resmi panitia/Admin bila dijalankan oleh Guru non-admin.
     * 3. Kembalikan pesan sukses dengan jumlah ujian yang berhasil diperbarui, atau pesan peringatan jika tidak ada yang boleh diubah.
     */
    public function updateJadwalSerempak(Request $request)
    {
        $user = auth()->user();
        $data = $request->validate([
            'jadwal' => 'required|array',
            'jadwal.*.waktu_mulai' => 'required|date',
            'jadwal.*.waktu_selesai' => 'required|date|after:jadwal.*.waktu_mulai',
            'jadwal.*.durasi' => 'required|integer|min:1|max:600',
            'jadwal.*.is_active' => 'nullable|boolean',
        ], [], [
            'jadwal.*.waktu_mulai' => 'Waktu mulai',
            'jadwal.*.waktu_selesai' => 'Waktu selesai',
            'jadwal.*.durasi' => 'Durasi',
        ]);

        $count = 0;
        DB::transaction(function () use ($data, $user, &$count) {
            foreach ($data['jadwal'] as $ujianId => $row) {
                $ujian = Ujian::with('pembuat')->dapatDikelola($user)->find((int) $ujianId);
                if (! $ujian || ! $ujian->bolehDiaturOleh($user)) {
                    continue;
                }
                $ujian->update([
                    'waktu_mulai' => $row['waktu_mulai'],
                    'waktu_selesai' => $row['waktu_selesai'],
                    'durasi' => (int) $row['durasi'],
                    'is_active' => ! empty($row['is_active']),
                ]);
                $count++;
            }
        });

        if ($count === 0) {
            return back()->with('error', 'Tidak ada jadwal yang diperbarui karena ujian tersebut diatur oleh Admin/Panitia.');
        }

        return back()->with('success', "Jadwal untuk {$count} mata pelajaran berhasil diperbarui.");
    }
}
