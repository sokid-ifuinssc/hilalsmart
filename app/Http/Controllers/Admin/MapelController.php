<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Eskul;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\User;
use App\Services\ExcelService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MapelController extends Controller
{
    private function filtered(Request $request): Builder
    {
        $with = ['jurusan', 'jurusanList', 'kelas', 'guru'];
        if (Mapel::punyaKolomEskul() && Eskul::punyaTabel()) {
            $with[] = 'eskul';
        }

        return Mapel::with($with)->withCount(['soal', 'ujian'])
            ->when($request->kelas, function (Builder $q, $kelasId) {
                $kelas = Kelas::find($kelasId);

                return $kelas ? $q->untukKelas($kelas) : $q;
            })
            ->when($request->jurusan === 'umum', function (Builder $q) {
                return $q->whereNull('jurusan_id')->whereDoesntHave('jurusanList')->whereDoesntHave('kelas');
            })
            ->when($request->jurusan && $request->jurusan !== 'umum', function (Builder $q) use ($request) {
                return $q->untukJurusan((int) $request->jurusan, true);
            })
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('nama', 'like', "%$v%")->orWhere('kode', 'like', "%$v%")))
            ->orderBy('nama');
    }

    public function index(Request $request)
    {
        return view('admin.mapel.index', [
            'mapel' => $this->filtered($request)->paginate(20)->withQueryString(),
            'jurusanList' => Jurusan::orderBy('kode')->get(),
            'kelasList' => Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get(),
            'guruList' => User::guru()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'username']),
            'eskulList' => Eskul::punyaTabel() ? Eskul::where('is_active', true)->orderBy('nama')->get(['id', 'kode', 'nama']) : collect(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $guruIds = $data['guru_ids'];
        $jurusanIds = $data['jurusan_ids'];
        $kelasIds = $data['kelas_ids'];
        unset($data['guru_ids'], $data['jurusan_ids'], $data['kelas_ids']);

        $mapel = Mapel::create($data);
        $mapel->jurusanList()->sync($jurusanIds);
        $mapel->kelas()->sync($kelasIds);
        $mapel->guru()->sync($guruIds);

        return back()->with('success', 'Mata pelajaran ditambahkan.');
    }

    public function update(Request $request, Mapel $mapel)
    {
        $data = $this->validated($request, $mapel->id);
        $guruIds = $data['guru_ids'];
        $jurusanIds = $data['jurusan_ids'];
        $kelasIds = $data['kelas_ids'];
        unset($data['guru_ids'], $data['jurusan_ids'], $data['kelas_ids']);

        $mapel->update($data);
        $mapel->jurusanList()->sync($jurusanIds);
        $mapel->kelas()->sync($kelasIds);
        $mapel->guru()->sync($guruIds);

        return back()->with('success', 'Mata pelajaran diperbarui.');
    }

    public function destroy(Mapel $mapel)
    {
        $mapel->delete();

        return back()->with('success', 'Mata pelajaran dihapus beserta bank soal dan ujiannya.');
    }

    public function bulkDestroy(Request $request)
    {
        $ids = array_map('intval', (array) $request->input('ids', []));
        $n = Mapel::whereIn('id', $ids)->delete();

        return back()->with('success', "$n mata pelajaran dihapus beserta bank soal dan ujiannya.");
    }

    // ---------------------------------------------------------------- Excel

    public function template(ExcelService $excel)
    {
        $contohJurusan = Jurusan::orderBy('kode')->pluck('kode')->take(2)->join(', ') ?: '';
        $contohKelas = Kelas::orderBy('nama')->pluck('nama')->take(2)->join(', ') ?: '';
        $contohGuru = User::guru()->orderBy('name')->value('username') ?: '';

        return $excel->download(
            'template_mapel.xlsx',
            ['kode', 'nama', 'jurusan', 'kelas', 'guru_pengampu', 'deskripsi'],
            [
                ['MTK-X', 'Matematika X', $contohJurusan, $contohKelas, $contohGuru, 'Aljabar, fungsi, matriks, peluang, dan statistika terapan untuk SMK.'],
                ['ASJ-TKJ', 'Administrasi Sistem Jaringan', Jurusan::orderBy('kode')->value('kode') ?: '', '', $contohGuru, 'Konfigurasi sistem operasi jaringan dan layanan server.'],
            ],
            'Mapel',
            [
                'Template impor Mata Pelajaran HilalSmart.',
                'Kolom wajib: kode, nama. Kolom jurusan: isi Kode Jurusan (bisa lebih dari satu dipisah koma, misal: TKJ, AKL, TO) atau kosongkan untuk Muatan Umum.',
                'Kolom kelas (opsional): isi nama kelas (dipisah koma jika beberapa kelas, misal: X TKJ 1, X AKL 1). Kolom guru_pengampu (opsional): isi NIP/Username guru.',
            ]
        );
    }

    public function import(Request $request, ExcelService $excel)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120',
        ], [], ['file' => 'File Excel/CSV']);

        set_time_limit(300);

        try {
            $rows = $excel->read($request->file('file'), [['kode', 'kode_mapel'], ['nama', 'nama_mata_pelajaran', 'nama_mapel']]);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file: ' . $e->getMessage());
        }

        $jurusanByKode = Jurusan::all()->keyBy(fn ($j) => mb_strtolower(trim($j->kode)));
        $jurusanByNama = Jurusan::all()->keyBy(fn ($j) => mb_strtolower(trim($j->nama)));
        $kelasByNama = Kelas::all()->keyBy(fn ($k) => mb_strtolower(trim($k->nama)));
        $guruByUsername = User::guru()->get()->keyBy(fn ($g) => mb_strtolower(trim($g->username)));
        $guruByNama = User::guru()->get()->keyBy(fn ($g) => mb_strtolower(trim($g->name)));

        $baru = $update = 0;
        $gagal = [];

        DB::transaction(function () use ($rows, $jurusanByKode, $jurusanByNama, $kelasByNama, $guruByUsername, $guruByNama, &$baru, &$update, &$gagal) {
            foreach ($rows as $i => $r) {
                $baris = $r['_row'] ?? ($i + 2);
                $kode = strtoupper(ExcelService::pick($r, ['kode', 'kode_mapel']));
                $nama = ExcelService::pick($r, ['nama', 'nama_mata_pelajaran', 'nama_mapel']);

                if ($kode === '' || $nama === '') {
                    $gagal[] = "Baris $baris: kode/nama mapel kosong";

                    continue;
                }
                if (mb_strlen($kode) > 30) {
                    $gagal[] = "Baris $baris ($kode): kode mapel maksimal 30 karakter";

                    continue;
                }

                // Multi-jurusan (dipisah koma/titik koma)
                $jurusanInput = ExcelService::pick($r, ['jurusan', 'kode_jurusan']);
                $jurusanIds = [];
                $invalidJurusan = null;
                if ($jurusanInput !== '' && ! in_array(mb_strtolower($jurusanInput), ['umum', '-', 'semua'], true)) {
                    $jTokens = array_filter(array_map('trim', preg_split('/[,;]+/', $jurusanInput)));
                    foreach ($jTokens as $jt) {
                        $jKey = mb_strtolower($jt);
                        if (in_array($jKey, ['umum', '-', 'semua'], true)) {
                            continue;
                        }
                        $j = $jurusanByKode->get($jKey) ?? $jurusanByNama->get($jKey);
                        if (! $j) {
                            $invalidJurusan = $jt;
                            break;
                        }
                        $jurusanIds[] = $j->id;
                    }
                }
                if ($invalidJurusan !== null) {
                    $gagal[] = "Baris $baris ($kode): jurusan '$invalidJurusan' tidak ditemukan";

                    continue;
                }
                $jurusanIds = array_values(array_unique($jurusanIds));

                // Multi-kelas (opsional, dipisah koma)
                $kelasInput = ExcelService::pick($r, ['kelas', 'nama_kelas', 'kelas_diajarkan']);
                $kelasIds = [];
                if ($kelasInput !== '' && ! in_array(mb_strtolower($kelasInput), ['semua', 'semua kelas', '-'], true)) {
                    $kTokens = array_filter(array_map('trim', preg_split('/[,;]+/', $kelasInput)));
                    foreach ($kTokens as $kt) {
                        $k = $kelasByNama->get(mb_strtolower($kt));
                        if ($k) {
                            $kelasIds[] = $k->id;
                            if ($k->jurusan_id && ! in_array($k->jurusan_id, $jurusanIds, true)) {
                                $jurusanIds[] = $k->jurusan_id;
                            }
                        }
                    }
                }
                $kelasIds = array_values(array_unique($kelasIds));

                $deskripsi = ExcelService::pick($r, ['deskripsi', 'keterangan']);
                $attrs = [
                    'nama' => $nama,
                    'jurusan_id' => $jurusanIds[0] ?? null,
                    'deskripsi' => $deskripsi !== '' ? $deskripsi : null,
                ];

                $existing = Mapel::where('kode', $kode)->first();
                if ($existing) {
                    $existing->update($attrs);
                    $mapel = $existing;
                    $update++;
                } else {
                    $mapel = Mapel::create($attrs + ['kode' => $kode]);
                    $baru++;
                }

                $mapel->jurusanList()->sync($jurusanIds);
                if (! empty($kelasIds) || array_key_exists('kelas', $r)) {
                    $mapel->kelas()->sync($kelasIds);
                }

                $guruRaw = ExcelService::pick($r, ['guru_pengampu', 'guru', 'nip_guru', 'pengampu']);
                if ($guruRaw !== '') {
                    $tokens = array_filter(array_map('trim', preg_split('/[,;]+/', $guruRaw)));
                    $guruIds = [];
                    foreach ($tokens as $tok) {
                        $g = null;
                        if (preg_match('/\(([^()]+)\)\s*$/', $tok, $m)) {
                            $inner = mb_strtolower(trim($m[1]));
                            $g = $guruByUsername->get($inner) ?? $guruByNama->get($inner);
                        }
                        if (! $g) {
                            $clean = mb_strtolower(trim(preg_replace('/\s*\(.*?\)\s*$/', '', $tok)));
                            $g = $guruByUsername->get($clean) ?? $guruByNama->get($clean);
                        }
                        if ($g) {
                            $guruIds[] = $g->id;
                        }
                    }
                    if (! empty($guruIds)) {
                        $mapel->guru()->sync(array_values(array_unique($guruIds)));
                    }
                }
            }
        });

        $msg = "Impor mapel selesai: $baru baru, $update diperbarui" . ($gagal ? ', ' . count($gagal) . ' dilewati.' : '.');
        $resp = back()->with($gagal && ! ($baru + $update) ? 'error' : 'success', $msg);

        return $gagal ? $resp->with('import_errors', array_slice($gagal, 0, 30)) : $resp;
    }

    public function export(Request $request, ExcelService $excel)
    {
        $rows = $this->filtered($request)->get()->values()->map(fn (Mapel $m, int $i) => [
            $i + 1,
            $m->kode,
            $m->nama,
            $m->jurusan_label,
            $m->kelas->pluck('nama')->join(', '),
            $m->guru->map(fn ($g) => "{$g->name} ({$g->username})")->join(', '),
            $m->deskripsi ?? '',
            $m->soal_count,
            $m->ujian_count,
        ])->all();

        return $excel->download(
            'data_mapel.xlsx',
            ['No', 'kode', 'nama', 'jurusan', 'kelas', 'guru_pengampu', 'deskripsi', 'jumlah_soal', 'jumlah_ujian'],
            $rows,
            'Mapel',
            ['Data Mata Pelajaran HilalSmart - SMK Plus Al Hilal (dapat diedit & diimpor kembali)']
        );
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('mapel', 'kode')->ignore($ignoreId)],
            'nama' => 'required|string|max:255',
            'jurusan_id' => 'nullable|exists:jurusan,id',
            'eskul_id' => Mapel::punyaKolomEskul() && Eskul::punyaTabel() ? 'nullable|exists:eskul,id' : 'nullable',
            'jurusan_ids' => 'nullable|array',
            'jurusan_ids.*' => 'exists:jurusan,id',
            'kelas_ids' => 'nullable|array',
            'kelas_ids.*' => 'exists:kelas,id',
            'deskripsi' => 'nullable|string|max:2000',
            'guru_ids' => 'nullable|array',
            'guru_ids.*' => [Rule::exists('users', 'id')->where('role', User::ROLE_GURU)],
        ], [], [
            'kode' => 'Kode mapel', 'nama' => 'Nama mapel',
            'jurusan_id' => 'Jurusan', 'eskul_id' => 'Eskul terkait', 'jurusan_ids' => 'Jurusan',
            'kelas_ids' => 'Kelas', 'guru_ids' => 'Guru pengampu',
        ]);

        if (! Mapel::punyaKolomEskul()) {
            unset($data['eskul_id']);
        } else {
            $data['eskul_id'] = ! empty($data['eskul_id']) ? (int) $data['eskul_id'] : null;
        }

        $jurusanIds = array_map('intval', $data['jurusan_ids'] ?? []);
        if (! empty($data['jurusan_id']) && ! in_array((int) $data['jurusan_id'], $jurusanIds, true)) {
            array_unshift($jurusanIds, (int) $data['jurusan_id']);
        }
        $kelasIds = array_map('intval', $data['kelas_ids'] ?? []);
        if (! empty($kelasIds)) {
            $kJurIds = Kelas::whereIn('id', $kelasIds)->whereNotNull('jurusan_id')->pluck('jurusan_id')->map(fn ($v) => (int) $v)->all();
            $jurusanIds = array_values(array_unique(array_merge($jurusanIds, $kJurIds)));
        }

        $data['kode'] = strtoupper(trim($data['kode']));
        $data['jurusan_ids'] = array_values(array_unique($jurusanIds));
        $data['jurusan_id'] = $data['jurusan_ids'][0] ?? null;
        $data['kelas_ids'] = array_values(array_unique($kelasIds));
        $data['guru_ids'] = $data['guru_ids'] ?? [];

        return $data;
    }
}
