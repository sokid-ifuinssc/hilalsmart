<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Services\ExcelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JurusanController extends Controller
{
    public function index(Request $request)
    {
        $jurusan = Jurusan::withCount(['kelas', 'mapel'])
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('nama', 'like', "%$v%")->orWhere('kode', 'like', "%$v%")))
            ->orderBy('kode')->get();

        return view('admin.jurusan.index', compact('jurusan'));
    }

    public function store(Request $request)
    {
        Jurusan::create($this->validated($request));

        return back()->with('success', 'Jurusan ditambahkan.');
    }

    public function update(Request $request, Jurusan $jurusan)
    {
        $jurusan->update($this->validated($request, $jurusan->id));

        return back()->with('success', 'Jurusan diperbarui.');
    }

    public function destroy(Jurusan $jurusan)
    {
        if ($jurusan->kelas()->exists()) {
            return back()->with('error', 'Jurusan masih memiliki kelas. Pindahkan atau hapus kelasnya terlebih dahulu.');
        }
        $jurusan->delete();

        return back()->with('success', 'Jurusan dihapus.');
    }

    public function template(ExcelService $excel)
    {
        return $excel->download(
            'template_jurusan.xlsx',
            ['kode', 'nama', 'keterangan'],
            [
                ['TKJ', 'Teknik Komputer dan Jaringan', 'Kompetensi keahlian jaringan komputer & server'],
                ['TKRO', 'Teknik Kendaraan Ringan Otomotif', 'Kompetensi keahlian otomotif roda empat'],
                ['AKL', 'Akuntansi dan Keuangan Lembaga', 'Kompetensi keahlian akuntansi & keuangan'],
            ],
            'Jurusan',
            ['Template impor Jurusan HilalSmart. Kolom wajib: kode, nama.']
        );
    }

    public function import(Request $request, ExcelService $excel)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120',
        ], [], ['file' => 'File Excel/CSV']);

        try {
            $rows = $excel->read($request->file('file'), [['kode', 'kode_jurusan'], ['nama', 'nama_jurusan', 'nama_kompetensi_keahlian_jurusan']]);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file: ' . $e->getMessage());
        }

        $baru = $update = 0;
        $gagal = [];

        DB::transaction(function () use ($rows, &$baru, &$update, &$gagal) {
            foreach ($rows as $i => $r) {
                $baris = $r['_row'] ?? ($i + 2);
                $kode = strtoupper(ExcelService::pick($r, ['kode', 'kode_jurusan']));
                $nama = ExcelService::pick($r, ['nama', 'nama_jurusan', 'nama_kompetensi_keahlian_jurusan']);
                $ket = ExcelService::pick($r, ['keterangan', 'deskripsi']);

                if ($kode === '' || $nama === '') {
                    $gagal[] = "Baris $baris: kode/nama jurusan kosong";

                    continue;
                }
                if (mb_strlen($kode) > 20) {
                    $gagal[] = "Baris $baris ($kode): kode jurusan maksimal 20 karakter";

                    continue;
                }

                $attrs = ['nama' => $nama, 'keterangan' => $ket !== '' ? $ket : null];
                $existing = Jurusan::where('kode', $kode)->first();
                if ($existing) {
                    $existing->update($attrs);
                    $update++;
                } else {
                    Jurusan::create($attrs + ['kode' => $kode]);
                    $baru++;
                }
            }
        });

        $msg = "Impor jurusan selesai: $baru baru, $update diperbarui" . ($gagal ? ', ' . count($gagal) . ' dilewati.' : '.');
        $resp = back()->with($gagal && ! ($baru + $update) ? 'error' : 'success', $msg);

        return $gagal ? $resp->with('import_errors', array_slice($gagal, 0, 30)) : $resp;
    }

    public function export(Request $request, ExcelService $excel)
    {
        $rows = Jurusan::withCount(['kelas', 'mapel'])
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('nama', 'like', "%$v%")->orWhere('kode', 'like', "%$v%")))
            ->orderBy('kode')->get()->values()->map(fn (Jurusan $j, int $i) => [
                $i + 1, $j->kode, $j->nama, $j->keterangan ?? '', $j->kelas_count, $j->mapel_count,
            ])->all();

        return $excel->download(
            'data_jurusan.xlsx',
            ['No', 'kode', 'nama', 'keterangan', 'jumlah_kelas', 'jumlah_mapel'],
            $rows,
            'Jurusan',
            ['Data Jurusan HilalSmart - SMK Plus Al Hilal (dapat diedit & diimpor kembali)']
        );
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('jurusan', 'kode')->ignore($ignoreId)],
            'nama' => 'required|string|max:150',
            'keterangan' => 'nullable|string|max:1000',
        ], [], ['kode' => 'Kode jurusan', 'nama' => 'Nama jurusan']);

        $data['kode'] = strtoupper(trim($data['kode']));

        return $data;
    }
}
