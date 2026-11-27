<?php

namespace App\Http\Controllers;

use App\Models\Mapel;
use App\Models\Passage;
use App\Models\Soal;
use App\Services\ExcelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SoalController extends Controller
{
    public static function rules(): array
    {
        return [
            'mapel_id' => 'required|exists:mapel,id',
            'tipe' => 'required|in:pg,essay',
            'pertanyaan' => 'required|string|max:10000',
            'opsi_a' => 'required_if:tipe,pg|nullable|string|max:2000',
            'opsi_b' => 'required_if:tipe,pg|nullable|string|max:2000',
            'opsi_c' => 'required_if:tipe,pg|nullable|string|max:2000',
            'opsi_d' => 'required_if:tipe,pg|nullable|string|max:2000',
            'opsi_e' => 'nullable|string|max:2000',
            'kunci' => 'required_if:tipe,pg|nullable|in:A,B,C,D,E',
            'kata_kunci' => 'nullable|string|max:2000',
            'bobot' => 'required|integer|min:1|max:100',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:4096',
            'hapus_gambar' => 'nullable|boolean',
            'video_url' => 'nullable|url|max:255',
            'passage_id' => 'nullable|exists:passages,id',
            'wacana_baru' => 'nullable|string|max:15000',
        ];
    }

    public static function attributes(): array
    {
        return [
            'mapel_id' => 'Mata pelajaran', 'pertanyaan' => 'Pertanyaan',
            'opsi_a' => 'Opsi A', 'opsi_b' => 'Opsi B', 'opsi_c' => 'Opsi C',
            'opsi_d' => 'Opsi D', 'opsi_e' => 'Opsi E', 'kunci' => 'Kunci jawaban',
            'kata_kunci' => 'Kata kunci', 'bobot' => 'Bobot',
            'image' => 'Gambar soal', 'video_url' => 'Link video YouTube',
            'passage_id' => 'Bacaan / wacana', 'wacana_baru' => 'Bacaan baru',
        ];
    }

    /** Bersihkan isian yang tidak relevan dengan tipe soal & validasi kunci terhadap opsi. */
    public static function normalisasi(array $data): array
    {
        unset($data['image'], $data['hapus_gambar'], $data['wacana_baru']);

        if ($data['tipe'] === 'essay') {
            return array_merge($data, [
                'opsi_a' => null, 'opsi_b' => null, 'opsi_c' => null, 'opsi_d' => null, 'opsi_e' => null, 'kunci' => null,
            ]);
        }
        $data['kata_kunci'] = null;
        $data['kunci'] = strtoupper((string) $data['kunci']);

        return $data;
    }

    /** Simpan gambar & wacana (passage) dari form soal. */
    public static function prosesMediaDanWacana(Request $request, array $attrs, ?Soal $existing = null): array
    {
        $mapelId = (int) $attrs['mapel_id'];

        $wacanaBaru = trim((string) $request->input('wacana_baru', ''));
        if ($wacanaBaru !== '') {
            $passage = Passage::firstOrCreate([
                'mapel_id' => $mapelId,
                'content' => $wacanaBaru,
            ]);
            $attrs['passage_id'] = $passage->id;
        } elseif (! empty($attrs['passage_id'])) {
            $validPassage = Passage::where('id', $attrs['passage_id'])->where('mapel_id', $mapelId)->exists();
            if (! $validPassage) {
                $attrs['passage_id'] = null;
            }
        } else {
            $attrs['passage_id'] = null;
        }

        if ($request->boolean('hapus_gambar') && $existing?->image_path) {
            Storage::disk('public')->delete($existing->image_path);
            $attrs['image_path'] = null;
        }

        if ($request->hasFile('image')) {
            if ($existing?->image_path) {
                Storage::disk('public')->delete($existing->image_path);
            }
            $attrs['image_path'] = $request->file('image')->store('soal', 'public');
        }

        $attrs['video_url'] = trim((string) ($attrs['video_url'] ?? '')) ?: null;

        return $attrs;
    }

    private function filtered(Request $request)
    {
        return Soal::with(['mapel', 'pembuat', 'passage'])
            ->dapatDikelola(auth()->user())
            ->when($request->mapel, fn ($q, $v) => $q->where('mapel_id', $v))
            ->when($request->tipe, fn ($q, $v) => $q->where('tipe', $v))
            ->when($request->q, fn ($q, $v) => $q->where('pertanyaan', 'like', "%$v%"));
    }

    private function mapelList()
    {
        return Mapel::dapatDikelola(auth()->user())->orderBy('nama')->get();
    }

    private function passageList()
    {
        $mapelIds = $this->mapelList()->pluck('id');

        return Passage::whereIn('mapel_id', $mapelIds)->latest()->get();
    }

    public function index(Request $request)
    {
        return view('soal.index', [
            'soal' => $this->filtered($request)->latest()->paginate(15)->withQueryString(),
            'mapelList' => $this->mapelList(),
        ]);
    }

    public function create(Request $request)
    {
        $mapelList = $this->mapelList();
        $defaultMapelId = $request->mapel && $mapelList->contains('id', (int) $request->mapel)
            ? (int) $request->mapel
            : ($mapelList->count() === 1 ? $mapelList->first()->id : null);

        $soal = new Soal([
            'tipe' => $request->get('tipe', 'pg'),
            'mapel_id' => $defaultMapelId,
            'passage_id' => $request->passage_id,
            'bobot' => 1,
        ]);

        return view('soal.form', [
            'soal' => $soal,
            'mapelList' => $mapelList,
            'passageList' => $this->passageList(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(self::rules(), [], self::attributes());
        $this->authorizeMapel((int) $data['mapel_id']);
        $this->cekKunci($data);

        $attrs = self::normalisasi($data) + ['created_by' => auth()->id()];
        $attrs = self::prosesMediaDanWacana($request, $attrs);

        $soal = Soal::create($attrs);

        if ($request->boolean('tambah_lagi')) {
            return redirect()->route('soal.create', [
                'mapel' => $soal->mapel_id,
                'tipe' => $soal->tipe,
                'passage_id' => $soal->passage_id,
            ])->with('success', 'Soal disimpan. Silakan tambah soal berikutnya.');
        }

        return redirect()->route('soal.index', ['mapel' => $soal->mapel_id])->with('success', 'Soal disimpan ke bank soal.');
    }

    public function edit(Soal $soal)
    {
        $this->authorizeMapel($soal->mapel_id);

        return view('soal.form', [
            'soal' => $soal,
            'mapelList' => $this->mapelList(),
            'passageList' => $this->passageList(),
        ]);
    }

    public function update(Request $request, Soal $soal)
    {
        $this->authorizeMapel($soal->mapel_id);
        $data = $request->validate(self::rules(), [], self::attributes());
        $this->authorizeMapel((int) $data['mapel_id']);
        $this->cekKunci($data);

        $attrs = self::normalisasi($data);
        $attrs = self::prosesMediaDanWacana($request, $attrs, $soal);

        $soal->update($attrs);

        return redirect()->route('soal.index', ['mapel' => $soal->mapel_id])->with('success', 'Soal diperbarui.');
    }

    public function destroy(Soal $soal)
    {
        $this->authorizeMapel($soal->mapel_id);
        if ($soal->image_path) {
            Storage::disk('public')->delete($soal->image_path);
        }
        $soal->delete();

        return back()->with('success', 'Soal dihapus dari bank soal.');
    }

    /**
     * Nama Fungsi: bulkDestroy
     * Algoritma:
     * 1. Ambil daftar soal yang tercentang dan boleh dikelola pengguna.
     * 2. Jika tidak ada yang dipilih, kembalikan pesan error agar pengguna memilih minimal 1 soal.
     * 3. Hapus file gambar terkait di disk public (jika ada), lalu hapus soal dari database.
     */
    public function bulkDestroy(Request $request)
    {
        $items = $this->filtered($request)->whereIn('soal.id', (array) $request->input('ids', []))->get();
        if ($items->isEmpty()) {
            return back()->with('error', 'Pilih minimal 1 soal yang ingin dihapus.');
        }

        foreach ($items as $s) {
            if ($s->image_path) {
                Storage::disk('public')->delete($s->image_path);
            }
            $s->delete();
        }
        $n = $items->count();

        return back()->with('success', "$n soal dihapus dari bank soal.");
    }

    private function cekKunci(array $data): void
    {
        if ($data['tipe'] === 'pg' && empty($data['opsi_' . strtolower((string) $data['kunci'])])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'kunci' => 'Kunci jawaban menunjuk ke opsi yang kosong.',
            ]);
        }
    }

    // ---------------------------------------------------------------- Excel

    public function template(string $tipe, ExcelService $excel)
    {
        abort_unless(in_array($tipe, ['pg', 'essay']), 404);

        if ($tipe === 'pg') {
            return $excel->download('template_soal_pg.xlsx',
                ['pertanyaan', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci', 'bobot', 'wacana'],
                [['Ibukota Indonesia adalah ...', 'Bandung', 'Jakarta', 'Surabaya', 'Medan', '', 'B', 1, '']],
                'Soal PG',
                [
                    'Template soal Pilihan Ganda HilalSmart. opsi_e dan wacana boleh kosong. Kunci: A/B/C/D/E.',
                    'Catatan: Untuk soal yang membutuhkan Gambar atau Video YouTube, silakan unggah/tambahkan secara manual melalui tombol Edit setelah soal berhasil diimpor ke sistem.',
                ]
            );
        }

        return $excel->download('template_soal_essay.xlsx',
            ['pertanyaan', 'kata_kunci', 'bobot', 'wacana'],
            [['Jelaskan pengertian jaringan komputer!', 'komputer, terhubung, berbagi data', 5, '']],
            'Soal Essay',
            [
                'Template soal Essay HilalSmart. Kata kunci dipisah koma; skor otomatis = persentase kata kunci yang muncul (dapat dikoreksi manual guru).',
                'Catatan: Untuk soal yang membutuhkan Gambar atau Video YouTube, silakan unggah/tambahkan secara manual melalui tombol Edit setelah soal berhasil diimpor ke sistem.',
            ]
        );
    }

    public function import(Request $request, ExcelService $excel)
    {
        $request->validate([
            'mapel_id' => 'required|exists:mapel,id',
            'tipe' => 'required|in:pg,essay',
            'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120',
        ], [], ['mapel_id' => 'Mata pelajaran', 'file' => 'File']);
        $this->authorizeMapel((int) $request->mapel_id);

        try {
            $hasil = self::imporDariFile($request, $excel, (int) $request->mapel_id, (string) $request->tipe);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file: ' . $e->getMessage());
        }

        $ok = count($hasil['ids']);
        $gagal = $hasil['gagal'];
        $resp = back()->with($ok ? 'success' : 'error', "Impor selesai: $ok soal masuk bank soal" . ($gagal ? ', ' . count($gagal) . ' baris dilewati.' : '. Gambar/video dapat diunggah manual melalui menu Edit pada masing-masing soal.'));

        return $gagal ? $resp->with('import_errors', array_slice($gagal, 0, 30)) : $resp;
    }

    /**
     * Nama Fungsi: imporDariFile
     * Algoritma:
     * 1. Baca baris Excel/CSV dari file upload dengan kolom wajib `pertanyaan`/`soal`.
     * 2. Dalam transaksi database, validasi tipe (`pg`/`essay`), bobot, wacana bersama, serta opsi/kunci PG tiap baris.
     * 3. Simpan setiap soal valid ke Bank Soal pada `$mapelId` dan kembalikan daftar ID soal baru serta daftar baris yang dilewati.
     */
    public static function imporDariFile(Request $request, ExcelService $excel, int $mapelId, string $tipeDefault): array
    {
        $rows = $excel->read($request->file('file'), [['pertanyaan', 'soal']]);

        $createdIds = [];
        $gagal = [];

        DB::transaction(function () use ($rows, $tipeDefault, $mapelId, &$createdIds, &$gagal) {
            foreach ($rows as $i => $r) {
                $baris = $r['_row'] ?? ($i + 2);
                $pertanyaan = ExcelService::pick($r, ['pertanyaan', 'soal']);
                if ($pertanyaan === '') {
                    $gagal[] = "Baris $baris: pertanyaan kosong";

                    continue;
                }

                $tipeRow = mb_strtolower(ExcelService::pick($r, ['tipe', 'jenis_soal']));
                if (in_array($tipeRow, ['pg', 'pilihan ganda', 'pilihan_ganda'], true)) {
                    $tipe = 'pg';
                } elseif (in_array($tipeRow, ['essay', 'esai', 'uraian'], true)) {
                    $tipe = 'essay';
                } else {
                    $tipe = $tipeDefault;
                }

                $bobotRaw = (int) ExcelService::pick($r, ['bobot', 'poin'], '1');
                $bobot = max(1, min(100, $bobotRaw ?: 1));

                $wacanaText = ExcelService::pick($r, ['wacana', 'bacaan', 'paragraf']);
                $passageId = null;
                if ($wacanaText !== '') {
                    $passage = Passage::firstOrCreate([
                        'mapel_id' => $mapelId,
                        'content' => $wacanaText,
                    ]);
                    $passageId = $passage->id;
                }

                $attrs = [
                    'mapel_id' => $mapelId,
                    'created_by' => auth()->id(),
                    'tipe' => $tipe,
                    'pertanyaan' => $pertanyaan,
                    'bobot' => $bobot,
                    'passage_id' => $passageId,
                ];

                if ($tipe === 'pg') {
                    $kunci = strtoupper(ExcelService::pick($r, ['kunci', 'kunci_jawaban']));
                    foreach (['a', 'b', 'c', 'd', 'e'] as $h) {
                        $val = ExcelService::pick($r, ['opsi_' . $h, 'pilihan_' . $h, $h]);
                        $attrs['opsi_' . $h] = $val !== '' ? $val : null;
                    }
                    if (! in_array($kunci, Soal::HURUF, true) || empty($attrs['opsi_' . strtolower($kunci)])
                        || ! $attrs['opsi_a'] || ! $attrs['opsi_b'] || ! $attrs['opsi_c'] || ! $attrs['opsi_d']) {
                        $gagal[] = "Baris $baris: opsi A-D wajib terisi dan kunci harus A-E yang valid";

                        continue;
                    }
                    $attrs['kunci'] = $kunci;
                } else {
                    $kw = ExcelService::pick($r, ['kata_kunci', 'kunci_essay']);
                    $attrs['kata_kunci'] = $kw !== '' ? $kw : null;
                }

                $soal = Soal::create($attrs);
                $createdIds[] = $soal->id;
            }
        });

        return ['ids' => $createdIds, 'gagal' => $gagal];
    }

    public function export(Request $request, ExcelService $excel)
    {
        return self::eksporKoleksi(
            $this->filtered($request)->latest()->get()->values(),
            $excel,
            'bank_soal.xlsx',
            'Bank Soal',
            'Bank soal HilalSmart - SMK Plus Al Hilal (dapat diedit & diimpor kembali; gambar/video diunggah manual di aplikasi)'
        );
    }

    /**
     * Nama Fungsi: eksporKoleksi
     * Algoritma:
     * 1. Ubah setiap item `Soal` pada `$soalList` menjadi baris Excel dengan kolom mapel, tipe, pertanyaan, opsi, kunci, kata kunci, bobot, wacana, status gambar, dan link video.
     * 2. Kirim file `.xlsx` ke pengguna lewat `ExcelService::download()`.
     */
    public static function eksporKoleksi(\Illuminate\Support\Collection $soalList, ExcelService $excel, string $namaFile, string $judulSheet, string $catatan)
    {
        $rows = $soalList->values()->map(fn (Soal $s, int $i) => [
            $i + 1,
            $s->mapel?->nama ?? '-',
            $s->tipe,
            $s->pertanyaan,
            $s->opsi_a ?? '',
            $s->opsi_b ?? '',
            $s->opsi_c ?? '',
            $s->opsi_d ?? '',
            $s->opsi_e ?? '',
            $s->kunci ?? '',
            $s->kata_kunci ?? '',
            $s->bobot,
            $s->passage?->content ?? '',
            $s->image_path ? 'Ada gambar' : '',
            $s->video_url ?? '',
        ])->all();

        return $excel->download(
            $namaFile,
            ['No', 'mapel', 'tipe', 'pertanyaan', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci', 'kata_kunci', 'bobot', 'wacana', 'gambar', 'video_url'],
            $rows,
            $judulSheet,
            [$catatan]
        );
    }
}
