<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Eskul;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EskulController extends Controller
{
    /**
     * Nama Fungsi: pastikanMigrasi
     * Algoritma: Periksa ketersediaan tabel eskul; kembalikan redirect dengan pesan jelas bila migrasi belum dijalankan.
     */
    private function pastikanMigrasi()
    {
        if (Eskul::punyaTabel()) {
            return null;
        }

        return redirect()->route('dashboard')
            ->with('error', 'Tabel Kelola Eskul belum tersedia. Jalankan "php artisan migrate --force" di server.');
    }

    /**
     * Nama Fungsi: index
     * Algoritma:
     * 1. Pastikan tabel eskul tersedia.
     * 2. Muat seluruh data eskul beserta pembina dan jumlah siswa anggota.
     * 3. Muat daftar guru/tendik aktif untuk pilihan pembina di modal tambah/edit.
     */
    public function index()
    {
        if ($redirect = $this->pastikanMigrasi()) {
            return $redirect;
        }

        $eskulList = Eskul::with('pembina')->withCount(['siswa', 'ujian'])->orderBy('nama')->get();
        $pembinaList = User::whereIn('role', [User::ROLE_GURU, User::ROLE_TENDIK])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'username']);

        return view('admin.eskul.index', compact('eskulList', 'pembinaList'));
    }

    /**
     * Nama Fungsi: store
     * Algoritma: Validasi data eskul baru, ubah `kode` menjadi huruf besar, simpan ke tabel `eskul`, lalu kembali dengan pesan sukses.
     */
    public function store(Request $request)
    {
        if ($redirect = $this->pastikanMigrasi()) {
            return $redirect;
        }

        $data = $this->validated($request);
        $eskul = Eskul::create($data);

        return redirect()->route('admin.eskul.show', $eskul)
            ->with('success', "Eskul {$eskul->nama} berhasil ditambahkan. Silakan pilih siswa anggota dari berbagai kelas.");
    }

    /**
     * Nama Fungsi: update
     * Algoritma: Validasi pembaruan data eskul (kode unik kecuali milik sendiri) dan simpan ke database.
     */
    public function update(Request $request, Eskul $eskul)
    {
        if ($redirect = $this->pastikanMigrasi()) {
            return $redirect;
        }

        $eskul->update($this->validated($request, $eskul->id));

        return back()->with('success', "Data eskul {$eskul->nama} diperbarui.");
    }

    /**
     * Nama Fungsi: destroy
     * Algoritma: Hapus eskul yang dipilih beserta keanggotaan siswa di dalamnya.
     */
    public function destroy(Eskul $eskul)
    {
        if ($redirect = $this->pastikanMigrasi()) {
            return $redirect;
        }

        $nama = $eskul->nama;
        $eskul->delete();

        return redirect()->route('admin.eskul.index')->with('success', "Eskul {$nama} dihapus.");
    }

    /**
     * Nama Fungsi: show
     * Algoritma:
     * 1. Muat anggota siswa eskul saat ini beserta kelas dan jurusannya.
     * 2. Query daftar siswa aktif yang belum bergabung ke eskul ini, dukung filter `kelas_id` dan pencarian `q` (nama/username/NISN).
     */
    public function show(Request $request, Eskul $eskul)
    {
        if ($redirect = $this->pastikanMigrasi()) {
            return $redirect;
        }

        $eskul->load(['pembina', 'siswa.kelas.jurusan']);
        $anggotaIds = $eskul->siswa->pluck('id')->all();

        $calonSiswa = User::siswa()
            ->with('kelas.jurusan')
            ->where('is_active', true)
            ->when(! empty($anggotaIds), fn ($q) => $q->whereNotIn('id', $anggotaIds))
            ->when($request->filled('kelas_id'), fn ($q) => $q->where('kelas_id', (int) $request->input('kelas_id')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $v = trim((string) $request->input('q'));
                $q->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('username', 'like', "%$v%"));
            })
            ->orderBy('kelas_id')
            ->orderBy('name')
            ->get();

        $kelasList = Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get();

        return view('admin.eskul.show', compact('eskul', 'calonSiswa', 'kelasList'));
    }

    /**
     * Nama Fungsi: attachSiswa
     * Algoritma: Validasi daftar ID siswa (`user_ids[]`), pastikan semuanya ber-role siswa, lalu tambahkan ke `eskul_siswa`.
     */
    public function attachSiswa(Request $request, Eskul $eskul)
    {
        if ($redirect = $this->pastikanMigrasi()) {
            return $redirect;
        }

        $data = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ], [], ['user_ids' => 'Siswa']);

        $validIds = User::siswa()->whereIn('id', $data['user_ids'])->pluck('id')->all();
        if (! empty($validIds)) {
            $eskul->siswa()->syncWithoutDetaching($validIds);
        }

        return back()->with('success', count($validIds) . " siswa ditambahkan ke eskul {$eskul->nama}.");
    }

    /**
     * Nama Fungsi: detachSiswa
     * Algoritma: Hapus satu siswa (`user_id`) atau banyak siswa (`user_ids[]`) dari keanggotaan eskul ini.
     */
    public function detachSiswa(Request $request, Eskul $eskul)
    {
        if ($redirect = $this->pastikanMigrasi()) {
            return $redirect;
        }

        $ids = array_values(array_filter(array_map('intval', array_merge(
            (array) $request->input('user_ids', []),
            $request->filled('user_id') ? [$request->input('user_id')] : []
        ))));

        if (empty($ids)) {
            return back()->with('error', 'Pilih minimal 1 siswa yang ingin dikeluarkan.');
        }

        $eskul->siswa()->detach($ids);

        return back()->with('success', count($ids) . " siswa dikeluarkan dari eskul {$eskul->nama}.");
    }

    /**
     * Nama Fungsi: validated
     * Algoritma: Validasi input form tambah/edit eskul dan rapikan format `kode` & `is_active`.
     */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('eskul', 'kode')->ignore($ignoreId)],
            'nama' => ['required', 'string', 'max:150'],
            'pembina_id' => ['nullable', 'exists:users,id'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'kode' => 'Kode eskul',
            'nama' => 'Nama eskul',
            'pembina_id' => 'Pembina',
            'keterangan' => 'Keterangan',
        ]);

        $data['kode'] = strtoupper(trim($data['kode']));
        $data['nama'] = trim($data['nama']);
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
