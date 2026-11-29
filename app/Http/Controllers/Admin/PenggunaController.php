<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Eskul;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\User;
use App\Services\ExcelService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class PenggunaController extends Controller
{
    /** Query dasar: admin biasa tidak dapat melihat/mengelola akun superadmin. */
    private function baseQuery(): Builder
    {
        return User::query()->when(! auth()->user()->isSuperadmin(), fn ($q) => $q->where('role', '!=', User::ROLE_SUPERADMIN));
    }

    private function filtered(Request $request): Builder
    {
        return $this->baseQuery()->with('kelas')
            ->when($request->role === 'admin', fn ($q) => $q->where(fn ($w) => $w->where('role', User::ROLE_SUPERADMIN)->orWhere('is_admin', true)))
            ->when(in_array($request->role, ['guru', 'tendik', 'siswa']), fn ($q) => $q->where('role', $request->role))
            ->when($request->kelas, fn ($q, $v) => $q->where('kelas_id', $v))
            ->when($request->status !== null && $request->status !== '', fn ($q) => $q->where('is_active', (bool) $request->status))
            ->when($request->q, function ($q, $v) {
                $punyaNisn = Schema::hasColumn('users', 'nisn');
                $q->where(function ($w) use ($v, $punyaNisn) {
                    $w->where('name', 'like', "%$v%")->orWhere('username', 'like', "%$v%");
                    if ($punyaNisn) {
                        $w->orWhere('nisn', 'like', "%$v%");
                    }
                });
            })
            ->orderByRaw("CASE role WHEN 'superadmin' THEN 0 WHEN 'guru' THEN 1 WHEN 'tendik' THEN 2 ELSE 3 END")
            ->orderBy('kelas_id')->orderBy('name');
    }

    public function index(Request $request)
    {
        $base = $this->baseQuery();
        $counts = [
            'semua' => (clone $base)->count(),
            'admin' => (clone $base)->where(fn ($w) => $w->where('role', User::ROLE_SUPERADMIN)->orWhere('is_admin', true))->count(),
            'guru' => (clone $base)->where('role', 'guru')->count(),
            'tendik' => (clone $base)->where('role', 'tendik')->count(),
            'siswa' => (clone $base)->where('role', 'siswa')->count(),
        ];

        return view('admin.pengguna.index', [
            'users' => $this->filtered($request)->paginate(15)->withQueryString(),
            'kelasList' => Kelas::orderBy('nama')->get(),
            'eskulList' => Eskul::punyaTabel() ? Eskul::where('is_active', true)->orderBy('nama')->get(['id', 'nama']) : collect(),
            'counts' => $counts,
        ]);
    }

    public function create(Request $request)
    {
        $role = in_array($request->role, ['guru', 'tendik', 'siswa']) ? $request->role : 'siswa';

        return view('admin.pengguna.form', $this->formData(new User(['role' => $role, 'is_active' => true])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $mapelIds = $data['mapel_ids'];
        unset($data['mapel_ids']);

        $plainPwd = ! empty($data['password'])
            ? $data['password']
            : ($data['role'] === User::ROLE_SISWA ? User::generatePasswordSiswa() : $data['username']);

        $data['password'] = $plainPwd;
        $data['password_plain'] = $plainPwd;
        $data['must_change_password'] = $data['role'] !== User::ROLE_SISWA;

        $user = User::create($data);
        if ($user->isGuru()) {
            $user->mapelDiampu()->sync($mapelIds);
        }

        return redirect()->route('admin.pengguna.index', ['role' => $user->role])
            ->with('success', "Pengguna {$user->name} berhasil ditambahkan. Username: {$user->username} | Password: {$user->password_plain}");
    }

    public function edit(User $pengguna)
    {
        $this->authorizeTarget($pengguna);
        $pengguna->load('mapelDiampu');

        return view('admin.pengguna.form', $this->formData($pengguna));
    }

    public function update(Request $request, User $pengguna)
    {
        $this->authorizeTarget($pengguna);
        $data = $this->validated($request, $pengguna);
        $mapelIds = $data['mapel_ids'];
        unset($data['mapel_ids']);

        // Cegah admin mengunci/menurunkan akunnya sendiri
        if ($pengguna->id === auth()->id()) {
            unset($data['role'], $data['is_admin'], $data['is_active']);
        }

        if (! empty($data['password'])) {
            $data['password_plain'] = $data['password'];
            $data['must_change_password'] = false;
        } else {
            unset($data['password']);
        }

        $pengguna->update($data);
        $pengguna->mapelDiampu()->sync($pengguna->isGuru() ? $mapelIds : []);

        $msgUpdate = "Data pengguna {$pengguna->name} (Username: {$pengguna->username}) diperbarui.";
        if (! empty($data['password'])) {
            $msgUpdate = "Data pengguna {$pengguna->name} diperbarui. Username: {$pengguna->username} | Password baru: {$pengguna->password_plain}";
        }

        return redirect()->route('admin.pengguna.index', ['role' => $pengguna->role])
            ->with('success', $msgUpdate);
    }

    public function destroy(User $pengguna)
    {
        $this->authorizeTarget($pengguna);
        if ($err = $this->cekHapus($pengguna)) {
            return back()->with('error', $err);
        }
        $pengguna->delete();

        return back()->with('success', 'Pengguna dihapus beserta riwayat ujiannya.');
    }

    public function bulkDestroy(Request $request)
    {
        $ids = array_map('intval', (array) $request->input('ids', []));
        $n = 0;
        foreach ($this->baseQuery()->whereIn('id', $ids)->get() as $u) {
            if (! $this->cekHapus($u)) {
                $u->delete();
                $n++;
            }
        }

        return back()->with('success', "$n pengguna dihapus." . (count($ids) > $n ? ' Sebagian dilewati (akun sendiri / superadmin terakhir).' : ''));
    }

    /**
     * Nama Fungsi: resetPassword
     * Algoritma:
     * 1. Otorisasi target pengguna (`authorizeTarget`).
     * 2. Untuk role siswa, selalu buat kata sandi acak 6 digit angka (`generatePasswordSiswa`).
     * 3. Untuk non-siswa, ikuti mode (`unik` atau `username`) dan perbarui `password` serta `password_plain`.
     */
    public function resetPassword(Request $request, User $pengguna)
    {
        $this->authorizeTarget($pengguna);
        if ($pengguna->isSiswa()) {
            $newPlain = User::generatePasswordSiswa();
        } else {
            $mode = $request->input('mode', 'username');
            $newPlain = $mode === 'unik'
                ? User::generateUniquePassword((string) $request->input('prefix', ''))
                : $pengguna->username;
        }

        $pengguna->forceFill([
            'password' => $newPlain,
            'password_plain' => $newPlain,
            'must_change_password' => $pengguna->id !== auth()->id() && $pengguna->canChangeOwnCredentials(),
        ])->save();

        return back()->with('success', "Kata sandi {$pengguna->name} ({$pengguna->username}) berhasil diatur menjadi: {$newPlain}");
    }

    /**
     * Nama Fungsi: resetPasswordTerpilih
     * Algoritma:
     * 1. Validasi daftar `ids[]` yang dicentang pada tabel Data Pengguna.
     * 2. Saring hanya pengguna ber-role `siswa`, lalu dalam transaksi database buat kata sandi acak 6 digit angka yang berbeda tiap siswa (`generatePasswordSiswa`).
     * 3. Perbarui `password` dan `password_plain` lalu kembalikan pesan sukses berisi jumlah siswa yang direset.
     */
    public function resetPasswordTerpilih(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], [], ['ids' => 'Siswa terpilih']);

        $siswaList = User::siswa()->whereIn('id', array_map('intval', $data['ids']))->get(['id']);
        if ($siswaList->isEmpty()) {
            return back()->with('error', 'Pilih minimal 1 akun siswa yang ingin direset kata sandinya.');
        }

        $count = $this->terapkanResetPasswordSiswa($siswaList);

        return back()->with('success', "Kata sandi acak 6 digit angka berhasil dibuat untuk {$count} siswa terpilih.");
    }

    /**
     * Nama Fungsi: generatePasswordMassal
     * Algoritma:
     * 1. Validasi filter opsional `kelas_id` dan `eskul_id`.
     * 2. Ambil daftar siswa sesuai filter (semua siswa bila keduanya kosong).
     * 3. Terapkan reset kata sandi acak 6 digit angka melalui `terapkanResetPasswordSiswa()` agar cepat dan bebas timeout saat siswa berjumlah ratusan.
     */
    public function generatePasswordMassal(Request $request)
    {
        $rules = [
            'kelas_id' => 'nullable|exists:kelas,id',
        ];
        if (Eskul::punyaTabel()) {
            $rules['eskul_id'] = 'nullable|exists:eskul,id';
        }
        $data = $request->validate($rules);

        $query = User::siswa()
            ->when($data['kelas_id'] ?? null, fn ($q, $k) => $q->where('kelas_id', $k))
            ->when(($data['eskul_id'] ?? null) && Eskul::punyaTabel(), fn ($q) => $q->whereHas('eskul', fn ($w) => $w->where('eskul.id', (int) $data['eskul_id'])));
        $siswaList = $query->get(['id']);

        if ($siswaList->isEmpty()) {
            return back()->with('error', 'Tidak ada data siswa pada filter yang dipilih.');
        }

        $count = $this->terapkanResetPasswordSiswa($siswaList);

        return back()->with('success', "Berhasil mereset kata sandi acak 6 digit angka untuk {$count} siswa. Password terbaru siap dilihat & dicetak pada Kartu Ujian.");
    }

    /**
     * Nama Fungsi: terapkanResetPasswordSiswa
     * Algoritma:
     * 1. Perpanjang batas waktu eksekusi PHP (`set_time_limit`) untuk mengantisipasi ratusan akun sekaligus.
     * 2. Hasilkan kode 6 digit angka unik tiap siswa lalu hash menggunakan `PASSWORD_BCRYPT` cost 8 agar pembaruan massal selesai cepat tanpa memicu error 500 timeout (tetap valid untuk `Hash::check()` saat login).
     * 3. Perbarui kolom `password`, `password_plain` (jika tersedia), dan `must_change_password` dalam satu transaksi database.
     */
    private function terapkanResetPasswordSiswa(Collection $siswaList): int
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

        $punyaPasswordPlain = Schema::hasColumn('users', 'password_plain');
        $dipakai = [];
        $count = 0;
        $waktuSekarang = now();

        DB::transaction(function () use ($siswaList, $punyaPasswordPlain, $waktuSekarang, &$count, &$dipakai) {
            foreach ($siswaList as $s) {
                $plain = User::generatePasswordSiswa(6, $dipakai);
                $dipakai[] = $plain;

                $update = [
                    'password' => password_hash($plain, PASSWORD_BCRYPT, ['cost' => 8]),
                    'must_change_password' => false,
                    'updated_at' => $waktuSekarang,
                ];
                if ($punyaPasswordPlain) {
                    $update['password_plain'] = $plain;
                }

                DB::table('users')->where('id', $s->id)->update($update);
                $count++;
            }
        });

        return $count;
    }

    public function toggleAktif(User $pengguna)
    {
        $this->authorizeTarget($pengguna);
        if ($pengguna->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }
        $pengguna->update(['is_active' => ! $pengguna->is_active]);

        return back()->with('success', "Akun {$pengguna->name} " . ($pengguna->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function toggleIzinUjian(Request $request, User $pengguna)
    {
        $this->authorizeTarget($pengguna);
        abort_unless($pengguna->isSiswa(), 422, 'Pengaturan izin ujian hanya untuk siswa.');

        $next = ! ($pengguna->izin_ujian ?? true);
        $alasan = $request->filled('alasan') ? trim($request->input('alasan')) : 'Belum menyelesaikan administrasi ujian.';

        $pengguna->update([
            'izin_ujian' => $next,
            'alasan_blokir_ujian' => $next ? null : $alasan,
        ]);

        $statusText = $next ? 'diizinkan mengikuti ujian kembali.' : "dibatasi dari ujian ({$alasan}).";

        return back()->with('success', "Siswa {$pengguna->name} berhasil {$statusText}");
    }

    // ---------------------------------------------------------------- Excel

    public function template(string $jenis, ExcelService $excel)
    {
        abort_unless(in_array($jenis, ['siswa', 'guru', 'tendik']), 404);

        if ($jenis === 'siswa') {
            $contohKelas = Kelas::orderBy('nama')->value('nama') ?: 'X TKJ 1';

            return $excel->download('template_siswa.xlsx',
                ['username', 'nisn', 'nama', 'kelas', 'jenis_kelamin', 'email', 'no_hp', 'password'],
                [['ahmadfauzi', '0081234567', 'Ahmad Fauzi', $contohKelas, 'L', 'ahmad@smkalhilal.sch.id', '08123456789', '']],
                'Siswa',
                ['Template impor siswa. username = akun login; nisn = NISN/NIS (tampil di kartu ujian). Kelas harus sudah terdaftar (nama persis). Password maksimal 6 digit angka (dikosongkan = dibuatkan 6 digit acak otomatis).']
            );
        }

        if ($jenis === 'guru') {
            return $excel->download('template_guru.xlsx',
                ['username', 'nama', 'jenis_kelamin', 'email', 'no_hp', 'admin', 'mapel', 'password'],
                [['198501012010011001', 'Siti Aminah, S.Pd', 'P', 'siti@smkalhilal.sch.id', '08123456789', 'tidak', '', '']],
                'Guru',
                ['Template impor guru. username = NIP/NUPTK. Kolom admin: ya/tidak. Kolom mapel (opsional): kode/nama mapel dipisah koma. Password dikosongkan = sama dengan username.']
            );
        }

        return $excel->download('template_tendik.xlsx',
            ['username', 'nama', 'jenis_kelamin', 'email', 'no_hp', 'admin', 'password'],
            [['198702022012011002', 'Budi Santoso', 'L', 'budi@smkalhilal.sch.id', '08123456789', 'tidak', '']],
            'Tendik',
            ['Template impor tendik. username = NIP/NUPTK. Kolom admin: ya/tidak. Password dikosongkan = sama dengan username.']
        );
    }

    public function import(Request $request, ExcelService $excel)
    {
        $request->validate([
            'jenis' => 'required|in:siswa,guru,tendik',
            'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120',
        ], [], ['file' => 'File', 'jenis' => 'Jenis pengguna']);

        $jenis = $request->jenis;
        set_time_limit(300);

        try {
            $rows = $excel->read($request->file('file'), [['username', 'nis', 'nip', 'nuptk'], ['nama', 'name', 'nama_lengkap']]);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file: ' . $e->getMessage());
        }

        $kelasMap = Kelas::all()->keyBy(fn ($k) => mb_strtolower(trim($k->nama)));
        $mapelByKode = Mapel::all()->keyBy(fn ($m) => mb_strtolower(trim($m->kode)));
        $mapelByNama = Mapel::all()->keyBy(fn ($m) => mb_strtolower(trim($m->nama)));
        $punyaKolomNisn = Schema::hasColumn('users', 'nisn');
        $baru = $update = 0;
        $gagal = [];

        DB::transaction(function () use ($rows, $jenis, $kelasMap, $mapelByKode, $mapelByNama, $punyaKolomNisn, &$baru, &$update, &$gagal) {
            foreach ($rows as $i => $r) {
                $baris = $r['_row'] ?? ($i + 2);
                $username = ExcelService::pick($r, ['username', 'nis', 'nip', 'nuptk']);
                $nama = ExcelService::pick($r, ['nama', 'name', 'nama_lengkap']);
                if ($username === '' || $nama === '') {
                    $gagal[] = "Baris $baris: username/nama kosong";

                    continue;
                }
                if (mb_strlen($username) > 50) {
                    $gagal[] = "Baris $baris: username terlalu panjang";

                    continue;
                }

                $jkRaw = strtoupper(ExcelService::pick($r, ['jenis_kelamin', 'l_p', 'lp', 'jk']));
                $email = ExcelService::pick($r, ['email']);
                $noHp = ExcelService::pick($r, ['no_hp', 'hp', 'telepon']);
                $statusRaw = mb_strtolower(ExcelService::pick($r, ['status', 'aktif']));

                $attrs = [
                    'name' => $nama,
                    'jenis_kelamin' => in_array($jkRaw, ['L', 'P']) ? $jkRaw : null,
                    'email' => $email ?: null,
                    'no_hp' => $noHp ?: null,
                ];
                if ($statusRaw !== '') {
                    $attrs['is_active'] = ! in_array($statusRaw, ['nonaktif', '0', 'tidak', 'false', 'non-aktif']);
                }

                if ($jenis === 'siswa') {
                    $kelasNama = ExcelService::pick($r, ['kelas', 'nama_kelas']);
                    $kelas = $kelasMap->get(mb_strtolower($kelasNama));
                    if (! $kelas) {
                        $gagal[] = "Baris $baris ($username): kelas '$kelasNama' tidak ditemukan";

                        continue;
                    }
                    $attrs['kelas_id'] = $kelas->id;
                    if ($punyaKolomNisn) {
                        $nisn = ExcelService::pick($r, ['nisn', 'nisn_nis', 'no_induk']);
                        if ($nisn === '' && ExcelService::pick($r, ['username']) !== '' && ExcelService::pick($r, ['nis']) !== '') {
                            $nisn = ExcelService::pick($r, ['nis']);
                        }
                        if ($nisn !== '') {
                            $attrs['nisn'] = mb_substr($nisn, 0, 50);
                        }
                    }
                } else {
                    $adminVal = mb_strtolower(ExcelService::pick($r, ['admin', 'is_admin']));
                    if ($adminVal !== '') {
                        $attrs['is_admin'] = in_array($adminVal, ['ya', 'y', '1', 'true', 'admin']);
                    }
                }

                $pwd = ExcelService::pick($r, ['password', 'kata_sandi']);
                if ($jenis === 'siswa' && $pwd !== '' && ! preg_match('/^[0-9]{1,6}$/', $pwd)) {
                    $gagal[] = "Baris $baris ($username): password siswa harus berupa angka maksimal 6 digit";

                    continue;
                }
                $user = User::where('username', $username)->first();
                if ($user) {
                    if ($user->role !== $jenis) {
                        $gagal[] = "Baris $baris ($username): username sudah dipakai akun dengan peran {$user->role}";

                        continue;
                    }
                    if ($pwd !== '') {
                        $attrs['password'] = $pwd;
                        $attrs['password_plain'] = $pwd;
                        $attrs['must_change_password'] = $jenis !== User::ROLE_SISWA;
                    }
                    $user->update($attrs);
                    $update++;
                } else {
                    $plainInit = $pwd !== ''
                        ? $pwd
                        : ($jenis === User::ROLE_SISWA ? User::generatePasswordSiswa() : $username);
                    $user = User::create($attrs + [
                        'username' => $username,
                        'role' => $jenis,
                        'password' => $plainInit,
                        'password_plain' => $plainInit,
                        'must_change_password' => $jenis !== User::ROLE_SISWA,
                    ]);
                    $baru++;
                }

                if ($jenis === 'guru') {
                    $mapelRaw = ExcelService::pick($r, ['mapel', 'mapel_diampu', 'mata_pelajaran']);
                    if ($mapelRaw !== '') {
                        $tokens = array_filter(array_map('trim', preg_split('/[,;]+/', $mapelRaw)));
                        $mIds = [];
                        foreach ($tokens as $tok) {
                            $cleanTok = trim(preg_replace('/\s*\(.*?\)\s*$/', '', $tok));
                            $key = mb_strtolower($cleanTok);
                            $m = $mapelByKode->get($key) ?? $mapelByNama->get($key);
                            if ($m) {
                                $mIds[] = $m->id;
                            }
                        }
                        if (! empty($mIds)) {
                            $user->mapelDiampu()->sync(array_values(array_unique($mIds)));
                        }
                    }
                }
            }
        });

        $msg = "Impor selesai: $baru baru, $update diperbarui" . ($gagal ? ', ' . count($gagal) . ' dilewati.' : '.');
        $resp = back()->with($gagal && ! ($baru + $update) ? 'error' : 'success', $msg);

        return $gagal ? $resp->with('import_errors', array_slice($gagal, 0, 30)) : $resp;
    }

    public function export(Request $request, ExcelService $excel)
    {
        $rows = $this->filtered($request)->with('mapelDiampu')->get()->values()->map(fn ($u, $i) => [
            $i + 1, $u->username, $u->isSiswa() ? ($u->nisn ?? '') : '', $u->password_plain ?: '', $u->name, $u->role_label, $u->kelas?->nama ?? '',
            $u->jenis_kelamin ?? '', $u->email ?? '', $u->no_hp ?? '',
            $u->is_admin || $u->isSuperadmin() ? 'Ya' : 'Tidak',
            $u->isGuru() ? $u->mapelDiampu->pluck('kode')->join(', ') : '',
            $u->is_active ? 'Aktif' : 'Nonaktif',
        ])->all();

        return $excel->download('data_pengguna.xlsx',
            ['No', 'username', 'nisn', 'password', 'nama', 'peran', 'kelas', 'jenis_kelamin', 'email', 'no_hp', 'admin', 'mapel', 'status'],
            $rows, 'Pengguna', ['Data pengguna HilalSmart - SMK Plus Al Hilal (dapat diedit & diimpor kembali)']
        );
    }

    // -------------------------------------------------------------- Helper

    private function formData(User $user): array
    {
        return [
            'user' => $user,
            'kelasList' => Kelas::with('jurusan')->orderBy('nama')->get(),
            'mapelList' => Mapel::with('jurusan')->orderBy('nama')->get(),
            'roleOptions' => auth()->user()->isSuperadmin()
                ? ['superadmin' => 'Superadmin', 'guru' => 'Guru', 'tendik' => 'Tendik', 'siswa' => 'Siswa']
                : ['guru' => 'Guru', 'tendik' => 'Tendik', 'siswa' => 'Siswa'],
        ];
    }

    private function authorizeTarget(User $target): void
    {
        abort_if($target->isSuperadmin() && ! auth()->user()->isSuperadmin(), 403, 'Hanya superadmin yang dapat mengelola akun superadmin.');
    }

    private function cekHapus(User $u): ?string
    {
        if ($u->id === auth()->id()) {
            return 'Anda tidak dapat menghapus akun sendiri.';
        }
        if ($u->isSuperadmin() && User::where('role', User::ROLE_SUPERADMIN)->count() <= 1) {
            return 'Superadmin terakhir tidak dapat dihapus.';
        }

        return null;
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $allowedRoles = auth()->user()->isSuperadmin()
            ? ['superadmin', 'guru', 'tendik', 'siswa'] : ['guru', 'tendik', 'siswa'];
        $role = $request->input('role');

        $passwordRule = $role === User::ROLE_SISWA
            ? ['nullable', 'string', 'regex:/^[0-9]{1,6}$/']
            : ['nullable', 'string', 'max:100', Password::min(6)];

        $data = $request->validate([
            'role' => ['required', Rule::in($allowedRoles)],
            'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._\-]+$/', Rule::unique('users', 'username')->ignore($user?->id)],
            'nisn' => 'nullable|string|max:50',
            'name' => 'required|string|max:150',
            'email' => 'nullable|email|max:150',
            'no_hp' => 'nullable|string|max:25',
            'jenis_kelamin' => 'nullable|in:L,P',
            'kelas_id' => [Rule::requiredIf($role === 'siswa'), 'nullable', 'exists:kelas,id'],
            'password' => $passwordRule,
            'mapel_ids' => 'nullable|array',
            'mapel_ids.*' => 'exists:mapel,id',
        ], [
            'username.regex' => 'Username hanya boleh huruf, angka, titik, strip, dan garis bawah.',
            'password.regex' => 'Kata sandi siswa hanya boleh kombinasi angka maksimal 6 digit (contoh: 482915).',
        ], [
            'role' => 'Peran', 'username' => 'Username', 'nisn' => 'NISN / NIS', 'name' => 'Nama',
            'kelas_id' => 'Kelas', 'jenis_kelamin' => 'Jenis kelamin', 'no_hp' => 'No. HP', 'password' => 'Kata sandi',
        ]);

        if ($user && $user->isSuperadmin() && ! auth()->user()->isSuperadmin()) {
            abort(403);
        }

        $data['is_admin'] = in_array($data['role'], ['guru', 'tendik']) && $request->boolean('is_admin');
        $data['is_active'] = $request->boolean('is_active', true);
        $data['kelas_id'] = $data['role'] === 'siswa' ? $data['kelas_id'] : null;
        if (Schema::hasColumn('users', 'nisn')) {
            $data['nisn'] = ($data['role'] === 'siswa' && filled($data['nisn'] ?? null)) ? trim((string) $data['nisn']) : null;
        } else {
            unset($data['nisn']);
        }
        $data['mapel_ids'] = $data['role'] === 'guru' ? ($data['mapel_ids'] ?? []) : [];

        return $data;
    }
}
