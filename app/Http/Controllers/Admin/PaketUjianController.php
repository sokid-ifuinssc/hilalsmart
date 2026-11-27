<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Ujian;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PaketUjianController extends Controller
{
    public function index()
    {
        $paketList = PaketUjian::withCount(['ujian', 'ruang'])->orderByDesc('id')->get();

        return view('admin.paket-ujian.index', [
            'paketList' => $paketList,
            'jenisList' => Ujian::JENIS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', 'in:' . implode(',', array_keys(Ujian::JENIS))],
            'tahun_ajaran' => ['nullable', 'string', 'max:20'],
        ]);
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
        ]);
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
            'jadwal' => $paket->jadwalPerHari($kelasId),
            'kelas' => $kelasId ? Kelas::with('jurusan')->find($kelasId) : null,
        ]);
    }
}
