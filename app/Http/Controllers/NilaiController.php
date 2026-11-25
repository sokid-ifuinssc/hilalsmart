<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Services\ExcelService;
use Illuminate\Http\Request;

/** Histori nilai seluruh ujian (admin: semua, guru: ujian pada mapel yang diampu). */
class NilaiController extends Controller
{
    private function query(Request $request)
    {
        $user = auth()->user();

        return UjianPeserta::with(['ujian.mapel', 'user.kelas'])
            ->whereHas('ujian', fn ($q) => $q->dapatDikelola($user))
            ->when($request->ujian, fn ($q, $v) => $q->where('ujian_id', $v))
            ->when($request->mapel, fn ($q, $v) => $q->whereHas('ujian', fn ($u) => $u->where('mapel_id', $v)))
            ->when($request->jenis, fn ($q, $v) => $q->whereHas('ujian', fn ($u) => $u->where('jenis', $v)))
            ->when($request->kelas, fn ($q, $v) => $q->whereHas('user', fn ($u) => $u->where('kelas_id', $v)))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->dari, fn ($q, $v) => $q->whereDate('mulai_at', '>=', $v))
            ->when($request->sampai, fn ($q, $v) => $q->whereDate('mulai_at', '<=', $v))
            ->when($request->q, fn ($q, $v) => $q->whereHas('user', fn ($u) => $u->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('username', 'like', "%$v%"))));
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $selesai = $this->query($request)->where('status', 'selesai');
        $rata = (clone $selesai)->avg('nilai');
        $jumlah = (clone $selesai)->count();
        $tuntas = (clone $selesai)->get()->filter(fn ($p) => $p->isTuntas())->count();

        return view('nilai.index', [
            'hasil' => $this->query($request)->latest('mulai_at')->paginate(20)->withQueryString(),
            'mapelList' => Mapel::dapatDikelola($user)->orderBy('nama')->get(),
            'ujianList' => Ujian::dapatDikelola($user)->orderByDesc('waktu_mulai')->get(['id', 'judul', 'kode']),
            'kelasList' => Kelas::orderBy('nama')->get(),
            'ringkas' => [
                'jumlah' => $jumlah,
                'rata' => $rata !== null ? round((float) $rata, 1) : null,
                'tuntas' => $tuntas,
            ],
        ]);
    }

    public function export(Request $request, ExcelService $excel)
    {
        $rows = $this->query($request)->latest('mulai_at')->get()->values()->map(fn ($p, $i) => [
            $i + 1, $p->user->username, $p->user->name, $p->user->kelas?->nama,
            $p->ujian->mapel->nama, $p->ujian->judul, $p->ujian->jenis,
            $p->isSelesai() ? 'Selesai' : 'Berlangsung', $p->nilai ?? '',
            $p->isSelesai() ? ($p->isTuntas() ? 'Tuntas' : 'Belum tuntas') : '',
            $p->pelanggaran, $p->mulai_at->format('d/m/Y H:i'),
        ])->all();

        return $excel->download('histori_nilai.xlsx',
            ['No', 'NIS', 'Nama', 'Kelas', 'Mapel', 'Ujian', 'Jenis', 'Status', 'Nilai', 'Ketuntasan', 'Pelanggaran', 'Mulai'],
            $rows, 'Histori Nilai', ['Histori nilai ujian - HilalSmart SMK Plus Al Hilal']
        );
    }
}

