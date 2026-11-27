<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Ujian;
use App\Models\UjianPembatasan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PembatasanUjianController extends Controller
{
    /**
     * Nama Fungsi: index
     * Algoritma:
     * 1. Muat daftar kelas, mapel, dan jenis ujian untuk opsi filter & modal aturan khusus.
     * 2. Bangun query dasar seluruh siswa aktif beserta relasi kelas & pembatasan khusus aktif,
     *    terapkan filter kelas serta kata kunci nama/NIS (`q`).
     * 3. Hitung statistik jumlah (`total`, `diizinkan`, `dibatasi`) pada cakupan kelas & pencarian aktif.
     * 4. Terapkan filter tab `status` (`semua`, `diizinkan`, `dibatasi`) lalu paginate (50 per halaman jika memilih kelas, 25 jika semua kelas).
     */
    public function index(Request $request)
    {
        $kelasList = Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get();
        $mapelList = Mapel::orderBy('nama')->get();
        $jenisList = Ujian::JENIS;
        $statusTerpilih = in_array($request->input('status'), ['diizinkan', 'dibatasi'], true)
            ? $request->input('status')
            : 'semua';

        $baseQuery = User::siswa()
            ->with([
                'kelas.jurusan',
                'pembatasanUjian' => fn ($p) => $p->where('is_active', true)->with('mapel'),
            ])
            ->where('is_active', true)
            ->when($request->filled('kelas'), fn (Builder $q) => $q->where('kelas_id', (int) $request->input('kelas')))
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $v = trim((string) $request->input('q'));
                $q->where(fn (Builder $w) => $w->where('name', 'like', "%{$v}%")->orWhere('username', 'like', "%{$v}%"));
            });

        $total = (clone $baseQuery)->count();
        $dibatasiCount = (clone $baseQuery)->where(function (Builder $q) {
            $q->where('izin_ujian', false)
                ->orWhereHas('pembatasanUjian', fn ($p) => $p->where('is_active', true));
        })->count();

        $stat = [
            'total' => $total,
            'dibatasi' => $dibatasiCount,
            'diizinkan' => max(0, $total - $dibatasiCount),
        ];

        $siswaList = (clone $baseQuery)
            ->when($statusTerpilih === 'dibatasi', function (Builder $q) {
                $q->where(fn (Builder $w) => $w->where('izin_ujian', false)
                    ->orWhereHas('pembatasanUjian', fn ($p) => $p->where('is_active', true)));
            })
            ->when($statusTerpilih === 'diizinkan', function (Builder $q) {
                $q->where('izin_ujian', true)
                    ->whereDoesntHave('pembatasanUjian', fn ($p) => $p->where('is_active', true));
            })
            ->orderBy('kelas_id')
            ->orderBy('name')
            ->paginate($request->filled('kelas') ? 50 : 25)
            ->withQueryString();

        return view('admin.pembatasan-ujian.index', compact(
            'siswaList',
            'kelasList',
            'mapelList',
            'jenisList',
            'stat',
            'statusTerpilih'
        ));
    }

    /**
     * Nama Fungsi: setStatus (Aksi 1-Klik Batasi / Izinkan per Siswa)
     * Algoritma:
     * 1. Validasi target adalah pengguna dengan peran siswa.
     * 2. Jika `izin = 1`: aktifkan `izin_ujian`, kosongkan alasan blokir, dan hapus semua aturan khusus aktif milik siswa.
     * 3. Jika `izin = 0`: matikan `izin_ujian` dan simpan alasan pembatasan (default administrasi bila kosong).
     */
    public function setStatus(Request $request, User $siswa)
    {
        abort_unless($siswa->isSiswa(), 422, 'Pengaturan pembatasan hanya berlaku untuk siswa.');

        $izin = $request->boolean('izin');
        $alasanDefault = 'Belum menyelesaikan administrasi ujian. Silakan hubungi bagian Keuangan / TU.';
        $alasan = $request->filled('alasan') ? trim((string) $request->input('alasan')) : $alasanDefault;

        DB::transaction(function () use ($siswa, $izin, $alasan) {
            if ($izin) {
                $siswa->update([
                    'izin_ujian' => true,
                    'alasan_blokir_ujian' => null,
                ]);
                $siswa->pembatasanUjian()->where('is_active', true)->delete();
            } else {
                $siswa->update([
                    'izin_ujian' => false,
                    'alasan_blokir_ujian' => $alasan,
                ]);
            }
        });

        $pesan = $izin
            ? "Siswa {$siswa->name} berhasil diizinkan mengikuti ujian kembali."
            : "Siswa {$siswa->name} berhasil dibatasi dari ujian.";

        return back()->with('success', $pesan);
    }

    /**
     * Nama Fungsi: bulkStatus (Aksi Massal Batasi / Izinkan Siswa Terpilih)
     * Algoritma:
     * 1. Validasi daftar ID siswa (`user_ids`), aksi (`batasi` / `izinkan`), dan alasan opsional.
     * 2. Dalam transaksi DB, saring pengguna siswa yang valid sesuai `user_ids`.
     * 3. Jika `izinkan`: ubah `izin_ujian = true`, kosongkan alasan, dan hapus pembatasan khusus aktif mereka.
     * 4. Jika `batasi`: ubah `izin_ujian = false` beserta alasan untuk seluruh siswa terpilih.
     */
    public function bulkStatus(Request $request)
    {
        $data = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'aksi' => ['required', 'in:batasi,izinkan'],
            'alasan' => ['nullable', 'string', 'max:500'],
        ], [], [
            'user_ids' => 'Siswa terpilih',
            'aksi' => 'Aksi',
        ]);

        $alasan = filled($data['alasan'] ?? null)
            ? trim((string) $data['alasan'])
            : 'Belum menyelesaikan administrasi ujian. Silakan hubungi bagian Keuangan / TU.';

        $siswaIds = User::siswa()->whereIn('id', $data['user_ids'])->pluck('id')->all();
        $jumlah = count($siswaIds);

        if ($jumlah === 0) {
            return back()->with('error', 'Tidak ada siswa valid yang dipilih.');
        }

        DB::transaction(function () use ($siswaIds, $data, $alasan) {
            if ($data['aksi'] === 'izinkan') {
                User::whereIn('id', $siswaIds)->update([
                    'izin_ujian' => true,
                    'alasan_blokir_ujian' => null,
                ]);
                UjianPembatasan::whereIn('user_id', $siswaIds)->where('is_active', true)->delete();
            } else {
                User::whereIn('id', $siswaIds)->update([
                    'izin_ujian' => false,
                    'alasan_blokir_ujian' => $alasan,
                ]);
            }
        });

        $labelAksi = $data['aksi'] === 'izinkan' ? 'diizinkan mengikuti ujian' : 'dibatasi dari ujian';

        return back()->with('success', "{$jumlah} siswa terpilih berhasil {$labelAksi}.");
    }

    /**
     * Nama Fungsi: store (Simpan Aturan Pembatasan Khusus Jenis/Mapel/Tanggal)
     * Algoritma: Validasi ID siswa & cakupan pembatasan opsional (jenis ujian, mapel, rentang tanggal), lalu simpan baris `UjianPembatasan`.
     */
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

        return back()->with('success', "Aturan pembatasan khusus berhasil diterapkan untuk {$count} siswa.");
    }

    /**
     * Nama Fungsi: destroy
     * Algoritma: Hapus satu aturan pembatasan khusus (`UjianPembatasan`) yang dipilih.
     */
    public function destroy(UjianPembatasan $pembatasan)
    {
        $pembatasan->delete();

        return back()->with('success', 'Aturan pembatasan khusus berhasil dihapus.');
    }
}
