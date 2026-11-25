<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Ujian;
use App\Models\UjianPembatasan;
use App\Models\User;
use Illuminate\Http\Request;

class PembatasanUjianController extends Controller
{
    public function index(Request $request)
    {
        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();
        $mapelList = Mapel::orderBy('nama')->get();
        $jenisList = Ujian::JENIS;

        $siswaDibatasi = User::siswa()
            ->with(['kelas.jurusan', 'pembatasanUjian.mapel'])
            ->where(function ($q) {
                $q->where('izin_ujian', false)
                  ->orWhereHas('pembatasanUjian', fn ($p) => $p->where('is_active', true));
            })
            ->when($request->kelas, fn ($q, $k) => $q->where('kelas_id', $k))
            ->when($request->q, function ($q, $v) {
                $q->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('username', 'like', "%$v%"));
            })
            ->orderBy('kelas_id')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $semuaSiswa = User::siswa()->with('kelas')->where('is_active', true)->orderBy('name')->get();

        return view('admin.pembatasan-ujian.index', compact(
            'siswaDibatasi',
            'kelasList',
            'mapelList',
            'jenisList',
            'semuaSiswa'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'exists:users,id',
            'jenis_ujian' => 'nullable|in:' . implode(',', array_keys(Ujian::JENIS)),
            'mapel_id' => 'nullable|exists:mapel,id',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'alasan' => 'required|string|max:500',
        ], [], [
            'user_ids' => 'Siswa',
            'jenis_ujian' => 'Jenis ujian',
            'mapel_id' => 'Mata pelajaran',
            'tanggal_mulai' => 'Tanggal mulai',
            'tanggal_selesai' => 'Tanggal selesai',
            'alasan' => 'Alasan pembatasan',
        ]);

        $count = 0;
        foreach ($data['user_ids'] as $userId) {
            UjianPembatasan::create([
                'user_id' => (int) $userId,
                'jenis_ujian' => $data['jenis_ujian'] ?? null,
                'mapel_id' => $data['mapel_id'] ?? null,
                'tanggal_mulai' => $data['tanggal_mulai'] ?? null,
                'tanggal_selesai' => $data['tanggal_selesai'] ?? null,
                'alasan' => $data['alasan'],
                'is_active' => true,
                'created_by' => auth()->id(),
            ]);
            $count++;
        }

        return back()->with('success', "Pembatasan ujian berhasil diterapkan untuk {$count} siswa.");
    }

    public function destroy(UjianPembatasan $pembatasan)
    {
        $pembatasan->delete();

        return back()->with('success', 'Pembatasan ujian siswa telah dihapus (siswa diizinkan ujian kembali).');
    }
}
