<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Services\ExcelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KelasController extends Controller
{
    private function filtered(Request $request)
    {
        return Kelas::with('jurusan')->withCount('siswa')
            ->when($request->jurusan, fn ($q, $v) => $q->where('jurusan_id', $v))
            ->when($request->tingkat, fn ($q, $v) => $q->where('tingkat', $v))
            ->when($request->q, fn ($q, $v) => $q->where('nama', 'like', "%$v%"))
            ->orderBy('tingkat')->orderBy('nama');
    }

    public function index(Request $request)
    {
        return view('admin.kelas.index', [
            'kelas' => $this->filtered($request)->paginate(20)->withQueryString(),
            'jurusanList' => Jurusan::orderBy('kode')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Kelas::create($this->validated($request));

        return back()->with('success', 'Kelas ditambahkan.');
    }

    public function update(Request $request, Kelas $kelas)
    {
        $kelas->update($this->validated($request, $kelas->id));

        return back()->with('success', 'Kelas diperbarui.');
    }

    public function destroy(Kelas $kelas)
    {
        if ($kelas->siswa()->exists()) {
            return back()->with('error', "Kelas {$kelas->nama} masih memiliki siswa. Pindahkan siswanya terlebih dahulu.");
        }
        $kelas->delete();

        return back()->with('success', 'Kelas dihapus.');
    }

    public function bulkDestroy(Request $request)
    {
        $n = 0;
        foreach (Kelas::whereIn('id', (array) $request->input('ids', []))->withCount('siswa')->get() as $k) {
            if ($k->siswa_count === 0) {
                $k->delete();
                $n++;
            }
        }

        return back()->with('success', "$n kelas dihapus (kelas berisi siswa dilewati).");
    }

    public function template(ExcelService $excel)
    {
        $contohJurusan = Jurusan::orderBy('kode')->value('kode') ?: 'TKJ';

        return $excel->download(
            'template_kelas.xlsx',
            ['nama', 'tingkat', 'jurusan', 'tahun_ajaran', 'keterangan'],
            [
                ["X {$contohJurusan} 1", 'X', $contohJurusan, '2026/2027', ''],
                ["XI {$contohJurusan} 1", 'XI', $contohJurusan, '2026/2027', ''],
                ["XII {$contohJurusan} 1", 'XII', $contohJurusan, '2026/2027', ''],
            ],
            'Kelas',
            ['Template impor Kelas HilalSmart. Kolom wajib: nama, tingkat (X/XI/XII). Kolom jurusan diisi kode jurusan (opsional).']
        );
    }

    public function import(Request $request, ExcelService $excel)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120',
        ], [], ['file' => 'File Excel/CSV']);

        try {
            $rows = $excel->read($request->file('file'), [['nama', 'nama_kelas'], ['tingkat']]);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file: ' . $e->getMessage());
        }

        $jurusanByKode = Jurusan::all()->keyBy(fn ($j) => mb_strtolower(trim($j->kode)));
        $jurusanByNama = Jurusan::all()->keyBy(fn ($j) => mb_strtolower(trim($j->nama)));
        $baru = $update = 0;
        $gagal = [];

        DB::transaction(function () use ($rows, $jurusanByKode, $jurusanByNama, &$baru, &$update, &$gagal) {
            foreach ($rows as $i => $r) {
                $baris = $r['_row'] ?? ($i + 2);
                $nama = ExcelService::pick($r, ['nama', 'nama_kelas']);
                $tingkat = strtoupper(ExcelService::pick($r, ['tingkat']));
                if ($nama === '' || ! in_array($tingkat, Kelas::TINGKAT, true)) {
                    $gagal[] = "Baris $baris: nama kelas wajib dan tingkat harus X, XI, atau XII";

                    continue;
                }

                $jurRaw = mb_strtolower(ExcelService::pick($r, ['jurusan', 'kode_jurusan']));
                $jurId = null;
                if ($jurRaw !== '' && $jurRaw !== '-') {
                    $j = $jurusanByKode->get($jurRaw) ?? $jurusanByNama->get($jurRaw);
                    if (! $j) {
                        $gagal[] = "Baris $baris ($nama): jurusan '$jurRaw' tidak ditemukan";

                        continue;
                    }
                    $jurId = $j->id;
                }

                $ta = ExcelService::pick($r, ['tahun_ajaran'], '2026/2027');
                $ket = ExcelService::pick($r, ['keterangan']);
                $attrs = [
                    'tingkat' => $tingkat,
                    'jurusan_id' => $jurId,
                    'tahun_ajaran' => $ta ?: null,
                    'keterangan' => $ket ?: null,
                ];

                $existing = Kelas::where('nama', $nama)->first();
                if ($existing) {
                    $existing->update($attrs);
                    $update++;
                } else {
                    Kelas::create($attrs + ['nama' => $nama]);
                    $baru++;
                }
            }
        });

        $msg = "Impor kelas selesai: $baru baru, $update diperbarui" . ($gagal ? ', ' . count($gagal) . ' dilewati.' : '.');
        $resp = back()->with($gagal && ! ($baru + $update) ? 'error' : 'success', $msg);

        return $gagal ? $resp->with('import_errors', array_slice($gagal, 0, 30)) : $resp;
    }

    public function export(Request $request, ExcelService $excel)
    {
        $rows = $this->filtered($request)->get()->values()->map(fn (Kelas $k, int $i) => [
            $i + 1, $k->nama, $k->tingkat, $k->jurusan?->kode ?? '', $k->tahun_ajaran ?? '', $k->keterangan ?? '', $k->siswa_count,
        ])->all();

        return $excel->download(
            'data_kelas.xlsx',
            ['No', 'nama', 'tingkat', 'jurusan', 'tahun_ajaran', 'keterangan', 'jumlah_siswa'],
            $rows,
            'Kelas',
            ['Data Kelas HilalSmart - SMK Plus Al Hilal (dapat diedit & diimpor kembali)']
        );
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:60', Rule::unique('kelas', 'nama')->ignore($ignoreId)],
            'tingkat' => ['required', Rule::in(Kelas::TINGKAT)],
            'jurusan_id' => 'nullable|exists:jurusan,id',
            'tahun_ajaran' => 'nullable|string|max:20',
            'keterangan' => 'nullable|string|max:255',
        ], [], ['nama' => 'Nama kelas', 'jurusan_id' => 'Jurusan', 'tahun_ajaran' => 'Tahun ajaran']);
    }
}
