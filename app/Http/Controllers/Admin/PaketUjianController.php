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

    public function update(Request $request, PaketUjian $paket)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', 'in:' . implode(',', array_keys(Ujian::JENIS))],
            'tahun_ajaran' => ['nullable', 'string', 'max:20'],
            'istirahat' => ['nullable', 'array'],
            'istirahat.*.label' => ['nullable', 'string', 'max:40'],
            'istirahat.*.mulai' => ['nullable', 'date_format:H:i'],
            'istirahat.*.selesai' => ['nullable', 'date_format:H:i'],
        ]);

        $istirahat = collect($data['istirahat'] ?? [])
            ->filter(fn ($r) => ! empty($r['mulai']) && ! empty($r['selesai']) && $r['selesai'] > $r['mulai'])
            ->map(fn ($r) => ['label' => $r['label'] ?: 'Istirahat', 'mulai' => $r['mulai'], 'selesai' => $r['selesai']])
            ->values()->all();

        $paket->update([
            'nama' => $data['nama'],
            'jenis' => $data['jenis'],
            'tahun_ajaran' => $data['tahun_ajaran'] ?? null,
            'istirahat' => $istirahat,
        ]);

        return back()->with('success', 'Pengaturan paket & jam istirahat disimpan.');
    }

    /** Tambahkan ujian (mapel) yang sudah dibuat ke paket ini. */
    public function attach(Request $request, PaketUjian $paket)
    {
        $data = $request->validate(['ujian_ids' => ['required', 'array'], 'ujian_ids.*' => ['integer', 'exists:ujian,id']]);
        $n = Ujian::whereIn('id', $data['ujian_ids'])->update(['paket_ujian_id' => $paket->id]);

        return back()->with('success', "$n mapel ditambahkan ke paket {$paket->nama}.");
    }

    public function detach(PaketUjian $paket, Ujian $ujian)
    {
        if ($ujian->paket_ujian_id === $paket->id) {
            $ujian->update(['paket_ujian_id' => null]);
        }

        return back()->with('success', 'Mapel dikeluarkan dari paket.');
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

    public function destroy(PaketUjian $paket)
    {
        $paket->delete(); // ujian tetap ada (paket_ujian_id di-set null)

        return redirect()->route('admin.paket-ujian.index')->with('success', 'Paket ujian dihapus.');
    }

    /** Cetak jadwal ujian paket (admin/superadmin). */
    public function cetakJadwal(Request $request, PaketUjian $paket)
    {
        $kelasId = $request->filled('kelas_id') ? (int) $request->input('kelas_id') : null;

        return view('paket-ujian.cetak-jadwal', [
            'paket' => $paket,
            'matriks' => $paket->jadwalMatriksPerHari($kelasId),
            'kelas' => $kelasId ? Kelas::with('jurusan')->find($kelasId) : null,
        ]);
    }
}
