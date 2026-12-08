<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaketUjian;
use App\Models\PengawasJadwal;
use App\Models\RuangUjian;
use App\Models\User;
use App\Services\KeamananLogService;
use Illuminate\Http\Request;

class PengawasController extends Controller
{
    public function __construct(private KeamananLogService $logService) {}
    public function index(Request $request, PaketUjian $paket)
    {
        $tanggalList = $paket->tanggalPelaksanaan();
        $tanggal = $request->input('tanggal');
        if (! $tanggal || ! in_array($tanggal, $tanggalList, true)) {
            $tanggal = $tanggalList[0] ?? null;
        }

        $ruang = $paket->ruang()->withCount('siswa')->get();
        $jadwal = $tanggal
            ? PengawasJadwal::with(['pengawas', 'pengawasSemula'])
                ->where('paket_ujian_id', $paket->id)->whereDate('tanggal', $tanggal)->get()->keyBy('ruang_ujian_id')
            : collect();

        $pengawasList = User::where('is_active', true)
            ->whereIn('role', [User::ROLE_GURU, User::ROLE_TENDIK])
            ->orderBy('name')->get(['id', 'name', 'username']);

        return view('admin.paket-ujian.pengawas', compact('paket', 'tanggalList', 'tanggal', 'ruang', 'jadwal', 'pengawasList'));
    }

    /** Simpan / ganti pengawas semua ruang pada satu hari. */
    public function store(Request $request, PaketUjian $paket)
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'pengawas' => ['nullable', 'array'],
            'pengawas.*' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $pilihan = collect($data['pengawas'] ?? [])->filter();
        if ($pilihan->count() !== $pilihan->unique()->count()) {
            return back()->with('error', 'Satu pengawas hanya boleh mengawasi satu ruang/kelas dalam satu hari.')->withInput();
        }

        $ruangIds = $paket->ruang()->pluck('id');
        $tanggal = $data['tanggal'];

        $ditugaskanBaru = [];

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($ruangIds, $pilihan, $tanggal, $paket, &$ditugaskanBaru) {
                $semula = [];
                // Lepas dulu ruang yang berubah agar tukar-posisi pengawas tidak bentrok unique.
                foreach ($ruangIds as $rid) {
                    $ada = PengawasJadwal::where('ruang_ujian_id', $rid)->whereDate('tanggal', $tanggal)->first();
                    if ($ada && (int) $ada->pengawas_id !== (int) $pilihan->get($rid)) {
                        // Riwayat "mengganti" hanya dicatat bila hari pelaksanaan sudah berjalan/lewat
                        // atau pengawas sebelumnya menyatakan berhalangan. Sebelum itu, simpan langsung.
                        $dianggapGanti = ! \Carbon\Carbon::parse($tanggal)->isFuture()
                            || $ada->status === 'tidak_hadir';
                        $ada->pengawas_semula_id = $dianggapGanti
                            ? ($ada->pengawas_semula_id ?: $ada->pengawas_id)
                            : $ada->pengawas_semula_id;
                        $ada->save();
                        $ada->delete();
                        $semula[$rid] = $ada;
                    }
                }
                foreach ($ruangIds as $rid) {
                    $uid = $pilihan->get($rid);
                    if (! $uid || PengawasJadwal::where('ruang_ujian_id', $rid)->whereDate('tanggal', $tanggal)->exists()) {
                        continue;
                    }
                    PengawasJadwal::create([
                        'paket_ujian_id' => $paket->id, 'ruang_ujian_id' => $rid,
                        'tanggal' => $tanggal, 'pengawas_id' => $uid,
                        'pengawas_semula_id' => $semula[$rid]->pengawas_semula_id ?? null,
                    ]);
                    $ditugaskanBaru[] = ['ruang_id' => $rid, 'user_id' => (int) $uid, 'pengganti' => isset($semula[$rid]) && $semula[$rid]->pengawas_semula_id !== null];
                }
            });
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->with('error', 'Gagal menyimpan: pengawas ganda pada hari yang sama.');
        }

        // Kirim notifikasi personal kepada setiap pengawas yang baru ditugaskan/diganti
        if (! empty($ditugaskanBaru)) {
            $ruangNama = RuangUjian::whereIn('id', collect($ditugaskanBaru)->pluck('ruang_id'))->pluck('nama', 'id');
            $tglLabel = \Carbon\Carbon::parse($tanggal)->translatedFormat('d M Y');
            foreach ($ditugaskanBaru as $item) {
                $namaR = $ruangNama[$item['ruang_id']] ?? 'Ruang Ujian';
                $judul = $item['pengganti'] ? 'Penugasan Pengawas Pengganti' : 'Jadwal Pengawasan Baru';
                $this->logService->kirimNotifikasiPerubahan(
                    $judul,
                    "Anda ditugaskan mengawas {$paket->nama} di {$namaR} pada {$tglLabel}.",
                    'info',
                    'pengawasan',
                    route('guru.pengawasan.index'),
                    null,
                    $item['user_id'],
                    $request->user()
                );
            }
        }

        return back()->with('success', 'Jadwal pengawas disimpan.');
    }
}
