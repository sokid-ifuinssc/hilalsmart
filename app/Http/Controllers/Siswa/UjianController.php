<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Jawaban;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Services\KeamananLogService;
use App\Services\PenilaianService;
use Illuminate\Http\Request;

class UjianController extends Controller
{
    public function __construct(
        private PenilaianService $penilaian,
        private KeamananLogService $logService
    ) {}

    /** Pastikan ujian ditujukan untuk siswa (via kelas, eskul, atau perorangan) & sedang diaktifkan. */
    private function cekAkses(Ujian $ujian): void
    {
        $user = auth()->user();
        $boleh = $ujian->is_active && $ujian->bolehDiikutiOleh($user);
        abort_unless($boleh, 403, 'Ujian ini tidak tersedia untuk akun Anda.');

        if (! $user->isRealSuperadmin()) {
            $alasan = $user->alasanDibatasiUjian($ujian);
            abort_if($alasan !== null, 403, $alasan);
        }
    }

    /** Siswa hanya boleh mengakses data pengerjaan miliknya sendiri. */
    private function attempt(Ujian $ujian): ?UjianPeserta
    {
        return UjianPeserta::where('ujian_id', $ujian->id)->where('user_id', auth()->id())->first();
    }

    /** Selesaikan otomatis bila waktu habis. Mengembalikan true jika sudah selesai. */
    private function cekWaktu(UjianPeserta $p): bool
    {
        if ($p->isSelesai()) {
            return true;
        }
        if (now()->gt($p->batas_at->copy()->addSeconds(15))) {
            $this->penilaian->selesaikan($p, 'Waktu habis');

            return true;
        }

        return false;
    }

    public function index(Request $request)
    {
        $user = auth()->user()->load('kelas.jurusan');
        $attempts = UjianPeserta::where('user_id', $user->id)->get()->keyBy('ujian_id');

        $semua = Ujian::with('mapel')->withCount('soal')
            ->untukSiswa($user)
            ->when($request->mapel, fn ($q, $v) => $q->where('mapel_id', $v))
            ->orderByDesc('waktu_mulai')->get();

        $tab = $request->get('tab', 'tersedia');
        $daftar = $semua->filter(function ($u) use ($attempts, $tab) {
            $a = $attempts->get($u->id);
            $selesai = $a && $a->isSelesai();

            return match ($tab) {
                'selesai' => $selesai,
                'terlewat' => ! $a && $u->waktu_selesai->isPast(),
                default => ! $selesai && ! (! $a && $u->waktu_selesai->isPast()), // tersedia & mendatang
            };
        })->values();

        $count = [
            'tersedia' => $semua->filter(fn ($u) => ! ($attempts->get($u->id)?->isSelesai()) && ! (! $attempts->has($u->id) && $u->waktu_selesai->isPast()))->count(),
            'selesai' => $semua->filter(fn ($u) => $attempts->get($u->id)?->isSelesai())->count(),
            'terlewat' => $semua->filter(fn ($u) => ! $attempts->has($u->id) && $u->waktu_selesai->isPast())->count(),
        ];

        $mapelList = $semua->pluck('mapel')->unique('id')->sortBy('nama')->values();

        return view('siswa.ujian.index', compact('daftar', 'attempts', 'tab', 'count', 'mapelList', 'user'));
    }

    public function konfirmasi(Ujian $ujian)
    {
        $this->cekAkses($ujian);
        $ujian->load('mapel')->loadCount('soal');
        $attempt = $this->attempt($ujian);

        if ($attempt && $this->cekWaktu($attempt)) {
            return redirect()->route('siswa.ujian.hasil', $ujian);
        }

        return view('siswa.ujian.konfirmasi', compact('ujian', 'attempt'));
    }

    public function mulai(Request $request, Ujian $ujian)
    {
        $this->cekAkses($ujian);
        $attempt = $this->attempt($ujian);

        if ($attempt) {
            return $this->cekWaktu($attempt)
                ? redirect()->route('siswa.ujian.hasil', $ujian)
                : redirect()->route('siswa.ujian.kerjakan', $ujian);
        }

        if (! $ujian->bisaDikerjakan()) {
            return back()->with('error', 'Ujian belum dimulai atau sudah berakhir.');
        }

        $soalKoleksi = $ujian->soal()->get();
        if ($soalKoleksi->isEmpty()) {
            return back()->with('error', 'Ujian belum memiliki soal. Hubungi guru.');
        }
        $soalIds = $ujian->acak_soal
            ? Ujian::acakDenganGrupHalaman($soalKoleksi)
            : $soalKoleksi->pluck('id')->all();

        $batas = now()->addMinutes($ujian->durasi);
        if ($batas->gt($ujian->waktu_selesai)) {
            $batas = $ujian->waktu_selesai->copy();
        }

        UjianPeserta::create([
            'ujian_id' => $ujian->id,
            'user_id' => auth()->id(),
            'mulai_at' => now(),
            'batas_at' => $batas,
            'status' => 'berlangsung',
            'urutan_soal' => $soalIds,
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('siswa.ujian.kerjakan', $ujian);
    }

    public function kerjakan(Ujian $ujian)
    {
        $this->cekAkses($ujian);
        $attempt = $this->attempt($ujian);
        if (! $attempt) {
            return redirect()->route('siswa.ujian.konfirmasi', $ujian);
        }
        if ($this->cekWaktu($attempt)) {
            return redirect()->route('siswa.ujian.hasil', $ujian);
        }

        $ujian->load('mapel', 'soal.passage');
        $urutan = $this->sinkronkanUrutan($ujian, $attempt);
        $soalList = $ujian->soal->whereIn('id', $urutan)
            ->sortBy(fn ($s) => array_search($s->id, $urutan))->values();
        $jawaban = $attempt->jawaban()->pluck('jawaban', 'soal_id');

        $halamanData = Ujian::kelompokkanHalaman($soalList);
        $halamanList = $halamanData['halaman'];
        $soalKeHalaman = $halamanData['soal_ke_halaman'];

        return response()
            ->view('siswa.ujian.kerjakan', array_merge(compact('ujian', 'attempt', 'soalList', 'jawaban', 'halamanList', 'soalKeHalaman'), ['versiSoal' => $this->versiSoal($ujian)]))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * Samakan urutan soal peserta dengan soal terbaru pada ujian (soal dihapus dibuang,
     * soal baru ditambahkan di akhir) agar hasil edit guru langsung tampil tanpa menghambat ujian.
     */
    private function sinkronkanUrutan(Ujian $ujian, UjianPeserta $attempt): array
    {
        $idsTerkini = $ujian->soal()->pluck('soal.id')->map(fn ($v) => (int) $v)->all();
        $urutan = array_map('intval', $attempt->urutan_soal ?: []);
        if (empty($urutan)) {
            return $idsTerkini;
        }
        $baru = array_values(array_merge(
            array_values(array_filter($urutan, fn ($id) => in_array($id, $idsTerkini, true))),
            array_values(array_diff($idsTerkini, $urutan))
        ));
        if ($baru !== $urutan) {
            $attempt->urutan_soal = $baru;
            $attempt->save();
        }

        return $baru;
    }

    private function versiSoal(Ujian $ujian): string
    {
        return md5($ujian->soal()->get()->map(fn ($s) => [$s->id, (string) $s->updated_at, json_encode($s->pivot?->getAttributes())])->toJson());
    }

    /** Sidik jari soal ujian: berubah bila guru mengedit/menambah/menghapus soal. */
    public function versi(Ujian $ujian)
    {
        $this->cekAkses($ujian);
        $hash = md5($ujian->soal()->get()->map(fn ($s) => [$s->id, (string) $s->updated_at, json_encode($s->pivot?->getAttributes())])->toJson());

        return response()->json(['versi' => $hash])->header('Cache-Control', 'no-store');
    }

    public function jawab(Request $request, Ujian $ujian)
    {
        $attempt = $this->attempt($ujian);
        if (! $attempt || $this->cekWaktu($attempt)) {
            return response()->json(['ok' => false, 'selesai' => true, 'redirect' => route('siswa.ujian.hasil', $ujian)]);
        }

        $data = $request->validate([
            'soal_id' => 'required|integer',
            'jawaban' => 'nullable|string|max:20000',
        ]);
        abort_unless(in_array((int) $data['soal_id'], $this->sinkronkanUrutan($ujian, $attempt)), 422);

        Jawaban::updateOrCreate(
            ['ujian_peserta_id' => $attempt->id, 'soal_id' => $data['soal_id']],
            ['jawaban' => $data['jawaban']]
        );

        return response()->json(['ok' => true, 'sisa' => $attempt->sisaDetik()]);
    }

    public function pelanggaran(Request $request, Ujian $ujian)
    {
        $attempt = $this->attempt($ujian);
        if (! $attempt || $this->cekWaktu($attempt)) {
            return response()->json(['selesai' => true, 'redirect' => route('siswa.ujian.hasil', $ujian)]);
        }

        $attempt->increment('pelanggaran');
        $max = $ujian->max_pelanggaran;
        $dihentikan = $attempt->pelanggaran >= $max;
        $siswa = $request->user();

        $log = $this->logService->catatAktivitas(
            $request,
            'pelanggaran_ujian',
            'ujian',
            "{$siswa->name} melakukan pelanggaran ke-{$attempt->pelanggaran}/{$max} pada ujian {$ujian->judul}" . ($dihentikan ? ' (dihentikan otomatis)' : ''),
            $dihentikan ? 'bahaya' : 'peringatan',
            $siswa,
            ['ujian_id' => $ujian->id, 'pelanggaran' => $attempt->pelanggaran, 'max' => $max]
        );
        $this->logService->kirimNotifikasiPerubahan(
            $dihentikan ? 'Ujian Siswa Dihentikan Otomatis' : 'Peringatan Pelanggaran Ujian',
            "{$siswa->name} tercatat melanggar tata tertib ({$attempt->pelanggaran}/{$max}x) pada {$ujian->judul}.",
            $dihentikan ? 'danger' : 'warning',
            'ujian',
            route('ujian.hasil', $ujian),
            'admin',
            null,
            $siswa,
            $log?->id
        );

        if ($dihentikan) {
            $this->penilaian->selesaikan($attempt, "Dihentikan otomatis: {$attempt->pelanggaran}x keluar dari halaman ujian");

            return response()->json([
                'selesai' => true,
                'pelanggaran' => $attempt->pelanggaran,
                'max' => $max,
                'redirect' => route('siswa.ujian.hasil', $ujian),
            ]);
        }

        return response()->json(['selesai' => false, 'pelanggaran' => $attempt->pelanggaran, 'max' => $max]);
    }

    public function selesai(Request $request, Ujian $ujian)
    {
        $attempt = $this->attempt($ujian);
        if ($attempt && ! $attempt->isSelesai()) {
            // simpan jawaban terakhir yang ikut terkirim (fallback jika autosave gagal)
            foreach ((array) $request->input('jawaban', []) as $soalId => $isi) {
                if (in_array((int) $soalId, $this->sinkronkanUrutan($ujian, $attempt)) && is_string($isi) && $isi !== '') {
                    Jawaban::updateOrCreate(
                        ['ujian_peserta_id' => $attempt->id, 'soal_id' => (int) $soalId],
                        ['jawaban' => mb_substr($isi, 0, 20000)]
                    );
                }
            }
            $this->penilaian->selesaikan($attempt, $request->input('alasan') === 'waktu' ? 'Waktu habis' : null);
        }

        if ($request->expectsJson()) {
            return response()->json(['redirect' => route('siswa.ujian.hasil', $ujian)]);
        }

        return redirect()->route('siswa.ujian.hasil', $ujian)->with('success', 'Ujian selesai. Jawaban Anda telah tersimpan.');
    }

    public function hasil(Ujian $ujian)
    {
        $attempt = $this->attempt($ujian);
        if (! $attempt) {
            return redirect()->route('dashboard');
        }
        if (! $this->cekWaktu($attempt)) {
            return redirect()->route('siswa.ujian.kerjakan', $ujian);
        }
        $ujian->load('mapel', 'soal.passage');
        $attempt->setRelation('ujian', $ujian);
        $jawaban = $attempt->jawaban()->get();

        $ringkas = [
            'pg_total' => $ujian->soal->where('tipe', 'pg')->count(),
            'pg_benar' => $jawaban->where('is_benar', true)->count(),
            'essay_total' => $ujian->soal->where('tipe', 'essay')->count(),
            'terjawab' => $jawaban->filter(fn ($j) => trim((string) $j->jawaban) !== '')->count(),
        ];

        return view('siswa.ujian.hasil', compact('ujian', 'attempt', 'ringkas'));
    }

    public function jadwal(Request $request)
    {
        $user = auth()->user()->load('kelas.jurusan');
        $semuaUjian = Ujian::with('mapel')
            ->terjadwalUntukSiswa($user)
            ->orderBy('waktu_mulai')
            ->get();

        $jenisList = [];
        foreach (Ujian::JENIS as $k => $v) {
            $cnt = $semuaUjian->where('jenis', $k)->count();
            if ($cnt > 0) {
                $jenisList[$k] = ['kode' => $k, 'label' => $v, 'count' => $cnt];
            }
        }

        $jenisTerpilih = $request->get('jenis');
        if (! $jenisTerpilih || ! isset($jenisList[$jenisTerpilih])) {
            $jenisTerpilih = array_key_first($jenisList) ?: 'PTS';
        }

        $ujianList = $semuaUjian->where('jenis', $jenisTerpilih)->values();

        return view('siswa.ujian.jadwal', compact('user', 'semuaUjian', 'ujianList', 'jenisList', 'jenisTerpilih'));
    }
}


