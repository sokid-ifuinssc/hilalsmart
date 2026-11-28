<?php

namespace App\Http\Middleware;

use App\Services\KeamananLogService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CatatLogKeamanan
{
    public function __construct(private KeamananLogService $logService) {}

    /**
     * Nama Fungsi: handle (Middleware Pencatat Keamanan & Notifikasi Perubahan)
     * Algoritma:
     * 1. Tangkap objek pengguna sebelum request diproses controller.
     * 2. Teruskan request ke lapisan aplikasi berikutnya dan terima respons HTTP.
     * 3. Jalankan `prosesLogSetelahRespons()` di dalam `try/catch` agar error logging tidak pernah mengganggu pengguna.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $userSebelum = $request->user();
        $response = $next($request);

        try {
            $this->prosesLogSetelahRespons($request, $response, $userSebelum);
        } catch (\Throwable) {
            // Jangan biarkan pencatatan log memicu error pada respons utama
        }

        return $response;
    }

    /**
     * Nama Fungsi: prosesLogSetelahRespons
     * Algoritma:
     * 1. Abaikan route polling/autosave dan route yang sudah dicatat khusus oleh controller masing-masing.
     * 2. Jika status HTTP adalah 403, 419, atau 429, catat sebagai kejadian keamanan (`peringatan`/`bahaya`) dan kirim notifikasi admin.
     * 3. Jika method berupa mutasi (`POST`, `PUT`, `PATCH`, `DELETE`), catat detail perubahan lengkap dengan IP/ISP/perangkat,
     *    lalu kirim notifikasi perubahan kepada admin bila respons sukses tanpa error validasi.
     * 4. Jika method `GET` dari pengguna terautentikasi, catat akses halaman dengan throttling 5 menit per kombinasi user+route+IP.
     */
    private function prosesLogSetelahRespons(Request $request, Response $response, $userSebelum): void
    {
        if (! $this->logService->tabelSiap('log_keamanan')) {
            return;
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        $method = Str::upper($request->method());
        $status = $response->getStatusCode();
        $aktor = $request->user() ?? $userSebelum;

        $routeDilewati = [
            'notifikasi.ringkas',
            'admin.monitoring-ruangan.data',
            'siswa.ujian.jawab',
        ];
        if (in_array($routeName, $routeDilewati, true)) {
            return;
        }

        $routeDilogKhusus = [
            'login.attempt',
            'logout',
            'superadmin.simulasi-role',
            'siswa.ujian.pelanggaran',
        ];
        if (in_array($routeName, $routeDilogKhusus, true)) {
            return;
        }

        // 1. Kejadian keamanan HTTP (Forbidden, CSRF Expired, Too Many Requests)
        if (in_array($status, [403, 419, 429], true)) {
            $level = $status === 429 ? 'bahaya' : 'peringatan';
            $labelStatus = match ($status) {
                403 => 'Akses ditolak (403)',
                419 => 'Sesi / token kedaluwarsa (419)',
                429 => 'Batas permintaan terlampaui (429)',
            };
            $log = $this->logService->catatAktivitas(
                $request,
                'kejadian_http_' . $status,
                'keamanan',
                "{$labelStatus} saat mengakses " . ($routeName ?: $request->path()),
                $level,
                $aktor,
                ['route' => $routeName ?: $request->path()],
                $status
            );
            $this->logService->kirimNotifikasiPerubahan(
                $labelStatus,
                ($aktor?->name ?? 'Tamu') . ' memicu ' . $labelStatus . ' pada ' . ($routeName ?: $request->path()) . ' (IP: ' . $request->ip() . ').',
                $status === 429 ? 'danger' : 'warning',
                'keamanan',
                route('admin.log-keamanan.index'),
                'admin',
                null,
                $aktor,
                $log?->id
            );

            return;
        }

        // 2. Aktivitas mutasi / perubahan data
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $info = $this->bangunRingkasanAksiRoute($routeName, $method, $request->path());
            $adaErrorValidasi = $request->hasSession() && $request->session()->has('errors');
            $sukses = $status < 400 && ! $adaErrorValidasi;

            $log = $this->logService->catatAktivitas(
                $request,
                $info['aksi'],
                $info['kategori'],
                $info['deskripsi'] . ($sukses ? '' : ' (gagal/validasi)'),
                $sukses ? 'info' : 'peringatan',
                $aktor,
                $request->except(['_token', '_method']),
                $status
            );

            if ($sukses && $aktor && ! in_array($routeName, ['notifikasi.baca', 'notifikasi.baca-semua'], true)) {
                $urlNotif = $this->tentukanUrlNotifikasi($routeName);
                $this->logService->kirimNotifikasiPerubahan(
                    $info['judul'],
                    "{$aktor->name} ({$aktor->role_label}): {$info['deskripsi']}.",
                    $method === 'DELETE' ? 'warning' : 'info',
                    $info['kategori_notif'],
                    $urlNotif,
                    'admin',
                    null,
                    $aktor,
                    $log?->id
                );
            }

            return;
        }

        // 3. Akses halaman GET oleh pengguna terautentikasi (di-throttle 5 menit per route+IP)
        if ($method === 'GET' && $aktor && $status < 400) {
            $kunci = 'log_get_' . md5($aktor->id . '|' . ($routeName ?: $request->path()) . '|' . $request->ip());
            if (Cache::add($kunci, 1, now()->addMinutes(5))) {
                $this->logService->catatAktivitas(
                    $request,
                    'akses_halaman',
                    'navigasi',
                    'Mengakses halaman ' . ($routeName ?: '/' . $request->path()),
                    'info',
                    $aktor,
                    [],
                    $status
                );
            }
        }
    }

    /**
     * Nama Fungsi: bangunRingkasanAksiRoute
     * Algoritma:
     * 1. Petakan nama route ke aksi, judul notifikasi, kategori log, dan kategori notifikasi yang mudah dibaca.
     * 2. Jika route tidak terdaftar khusus, gunakan deskripsi generik berbasis method HTTP & path.
     */
    private function bangunRingkasanAksiRoute(string $routeName, string $method, string $path): array
    {
        $peta = [
            'admin.pengguna.store' => ['tambah_pengguna', 'perubahan_data', 'perubahan', 'Pengguna Baru Ditambahkan', 'Menambahkan akun pengguna baru'],
            'admin.pengguna.update' => ['ubah_pengguna', 'perubahan_data', 'perubahan', 'Data Pengguna Diperbarui', 'Memperbarui data pengguna'],
            'admin.pengguna.destroy' => ['hapus_pengguna', 'perubahan_data', 'perubahan', 'Pengguna Dihapus', 'Menghapus akun pengguna'],
            'admin.pengguna.bulk-destroy' => ['hapus_pengguna_massal', 'perubahan_data', 'perubahan', 'Pengguna Dihapus Massal', 'Menghapus beberapa akun pengguna sekaligus'],
            'admin.pengguna.generate-password' => ['generate_password', 'keamanan', 'keamanan', 'Password Siswa Digenerate', 'Membuat password acak 6 digit baru serempak untuk siswa'],
            'admin.pengguna.reset-password-bulk' => ['reset_password_bulk', 'keamanan', 'keamanan', 'Password Siswa Terpilih Direset', 'Mereset acak password 6 digit untuk beberapa siswa terpilih'],
            'admin.pengguna.reset-password' => ['reset_password', 'keamanan', 'keamanan', 'Password Pengguna Direset', 'Mereset password pengguna'],
            'admin.eskul.store' => ['tambah_eskul', 'perubahan_data', 'perubahan', 'Eskul Ditambahkan', 'Menambahkan data ekstrakurikuler baru'],
            'admin.eskul.update' => ['ubah_eskul', 'perubahan_data', 'perubahan', 'Eskul Diperbarui', 'Memperbarui data ekstrakurikuler'],
            'admin.eskul.destroy' => ['hapus_eskul', 'perubahan_data', 'perubahan', 'Eskul Dihapus', 'Menghapus data ekstrakurikuler'],
            'admin.eskul.siswa.attach' => ['tambah_anggota_eskul', 'perubahan_data', 'perubahan', 'Anggota Eskul Ditambahkan', 'Menambahkan siswa lintas kelas ke ekstrakurikuler'],
            'admin.eskul.siswa.detach' => ['keluar_anggota_eskul', 'perubahan_data', 'perubahan', 'Anggota Eskul Dikeluarkan', 'Mengeluarkan siswa dari ekstrakurikuler'],
            'admin.pengguna.toggle' => ['toggle_pengguna', 'perubahan_data', 'perubahan', 'Status Akun Diubah', 'Mengaktifkan/menonaktifkan akun pengguna'],
            'admin.pengguna.toggle-izin-ujian' => ['toggle_izin_ujian', 'perubahan_data', 'ujian', 'Izin Ujian Siswa Diubah', 'Mengubah izin ujian siswa'],
            'admin.pembatasan-ujian.store' => ['tambah_pembatasan', 'perubahan_data', 'ujian', 'Pembatasan Ujian Ditambahkan', 'Menambahkan aturan pembatasan khusus ujian siswa'],
            'admin.pembatasan-ujian.set-status' => ['ubah_izin_ujian', 'perubahan_data', 'ujian', 'Status Izin Ujian Diubah', 'Mengubah status izin atau pembatasan ujian siswa'],
            'admin.pembatasan-ujian.bulk' => ['bulk_izin_ujian', 'perubahan_data', 'ujian', 'Pembatasan Ujian Massal', 'Mengubah status izin atau pembatasan ujian beberapa siswa sekaligus'],
            'admin.pembatasan-ujian.destroy' => ['hapus_pembatasan', 'perubahan_data', 'ujian', 'Pembatasan Ujian Dicabut', 'Mencabut aturan pembatasan khusus ujian siswa'],
            'admin.paket-ujian.store' => ['buat_paket', 'perubahan_data', 'perubahan', 'Paket Ujian Dibuat', 'Membuat paket ujian baru'],
            'admin.paket-ujian.update' => ['ubah_paket', 'perubahan_data', 'perubahan', 'Pengaturan Paket Diubah', 'Memperbarui pengaturan paket & jam istirahat'],
            'admin.paket-ujian.destroy' => ['hapus_paket', 'perubahan_data', 'perubahan', 'Paket Ujian Dihapus', 'Menghapus paket ujian'],
            'admin.paket-ujian.mapel.tambah' => ['tambah_mapel_paket', 'perubahan_data', 'perubahan', 'Mapel Paket Ditambahkan', 'Menambahkan mapel baru ke paket ujian'],
            'admin.paket-ujian.jadwal' => ['ubah_jadwal_paket', 'perubahan_data', 'perubahan', 'Jadwal Paket Diperbarui', 'Mengubah jadwal mapel dalam paket ujian'],
            'admin.paket-ujian.jadwal.satu' => ['ubah_jadwal_paket_satu', 'perubahan_data', 'perubahan', 'Jadwal Mapel Paket Disimpan', 'Menyimpan perubahan jadwal satu mata pelajaran pada paket ujian'],
            'admin.paket-ujian.ruang.store' => ['tambah_ruang', 'perubahan_data', 'perubahan', 'Ruang Ujian Ditambahkan', 'Menambahkan ruang ujian baru'],
            'admin.paket-ujian.ruang.siswa.attach' => ['isi_ruang_siswa', 'perubahan_data', 'perubahan', 'Peserta Ruang Diperbarui', 'Memasukkan siswa ke ruang ujian'],
            'admin.paket-ujian.ruang.siswa.detach' => ['keluarkan_ruang_siswa', 'perubahan_data', 'perubahan', 'Peserta Ruang Dikeluarkan', 'Mengeluarkan siswa dari ruang ujian'],
            'admin.paket-ujian.pengawas.store' => ['ubah_pengawas', 'pengawasan', 'pengawasan', 'Jadwal Pengawas Diperbarui', 'Menetapkan atau mengganti pengawas ruang ujian'],
            'admin.pengaturan.update' => ['ubah_pengaturan', 'perubahan_data', 'perubahan', 'Pengaturan Sekolah Diubah', 'Memperbarui tahun ajaran, semester, atau data penandatangan panitia'],
            'ujian.store' => ['buat_ujian', 'ujian', 'ujian', 'Ujian Baru Dibuat', 'Membuat jadwal ujian baru'],
            'ujian.update' => ['ubah_ujian', 'ujian', 'ujian', 'Ujian Diperbarui', 'Mengubah pengaturan ujian'],
            'ujian.destroy' => ['hapus_ujian', 'ujian', 'ujian', 'Ujian Dihapus', 'Menghapus ujian'],
            'ujian.bulk-destroy' => ['hapus_ujian_massal', 'ujian', 'ujian', 'Ujian Dihapus Massal', 'Menghapus beberapa jadwal ujian sekaligus'],
            'ujian.bulk-status' => ['status_ujian_massal', 'ujian', 'ujian', 'Aktivasi Ujian Massal', 'Mengaktifkan atau menonaktifkan banyak/semua ujian sekaligus'],
            'ujian.toggle' => ['toggle_ujian', 'ujian', 'ujian', 'Status Aktif Ujian Diubah', 'Mengaktifkan/menonaktifkan ujian'],
            'ujian.jadwal-serempak.update' => ['ubah_jadwal_serempak', 'ujian', 'ujian', 'Pengaturan Jadwal Diperbarui', 'Mengubah pengaturan jadwal ujian'],
            'ujian.soal.import' => ['impor_soal_ujian', 'ujian', 'ujian', 'Soal Ujian Diimpor', 'Mengimpor soal dari file Excel langsung ke ujian'],
            'ujian.soal.urutan' => ['atur_urutan_soal', 'ujian', 'ujian', 'Urutan Soal Diperbarui', 'Mengubah urutan tampilan soal pada ujian'],
            'ujian.soal.gabung-halaman' => ['gabung_halaman_soal', 'ujian', 'ujian', 'Pengelompokan Halaman Soal Diubah', 'Menggabungkan atau memisahkan soal dalam satu halaman ujian'],
            'soal.bulk-destroy' => ['hapus_soal_massal', 'perubahan_data', 'perubahan', 'Bank Soal Dihapus Massal', 'Menghapus beberapa soal sekaligus dari bank soal'],
            'guru.pengawasan.absen' => ['absen_pengawas', 'pengawasan', 'pengawasan', 'Pengawas Absen Hadir', 'Pengawas mencatat kehadiran mengawas'],
            'guru.pengawasan.berhalangan' => ['pengawas_berhalangan', 'pengawasan', 'pengawasan', 'Pengawas Berhalangan Hadir', 'Pengawas menyatakan berhalangan hadir'],
            'guru.pengawasan.berita-acara' => ['simpan_berita_acara', 'pengawasan', 'pengawasan', 'Berita Acara Disimpan', 'Mengisi/memperbarui berita acara ruangan'],
            'siswa.ujian.mulai' => ['mulai_ujian', 'ujian', 'ujian', 'Siswa Memulai Ujian', 'Memulai sesi pengerjaan ujian'],
            'siswa.ujian.selesai' => ['selesai_ujian', 'ujian', 'ujian', 'Siswa Menyelesaikan Ujian', 'Menyelesaikan sesi pengerjaan ujian'],
            'profil.update' => ['ubah_profil', 'perubahan_data', 'perubahan', 'Profil Diperbarui', 'Memperbarui data profil akun'],
            'profil.password' => ['ubah_password', 'keamanan', 'keamanan', 'Kata Sandi Diubah', 'Mengubah kata sandi akun'],
        ];

        if (isset($peta[$routeName])) {
            [$aksi, $kategori, $katNotif, $judul, $deskripsi] = $peta[$routeName];

            return [
                'aksi' => $aksi,
                'kategori' => $kategori,
                'kategori_notif' => $katNotif,
                'judul' => $judul,
                'deskripsi' => $deskripsi,
            ];
        }

        $kategori = str_starts_with($routeName, 'siswa.ujian.') ? 'ujian' : 'perubahan_data';
        $judul = match ($method) {
            'DELETE' => 'Penghapusan Data',
            'PUT', 'PATCH' => 'Pembaruan Data',
            default => 'Perubahan / Aksi Sistem',
        };

        return [
            'aksi' => Str::lower($method) . '_' . ($routeName ?: Str::slug($path, '_')),
            'kategori' => $kategori,
            'kategori_notif' => $kategori === 'ujian' ? 'ujian' : 'perubahan',
            'judul' => $judul,
            'deskripsi' => "{$method} " . ($routeName ?: $path),
        ];
    }

    /**
     * Nama Fungsi: tentukanUrlNotifikasi
     * Algoritma: Memilih tautan tujuan yang paling relevan di panel admin berdasarkan prefix nama route.
     */
    private function tentukanUrlNotifikasi(string $routeName): ?string
    {
        if (str_contains($routeName, 'pengawasan') || str_contains($routeName, 'pengawas')) {
            return route('admin.monitoring-ruangan.index');
        }
        if (str_contains($routeName, 'paket-ujian')) {
            return route('admin.paket-ujian.index');
        }
        if (str_contains($routeName, 'pengguna')) {
            return route('admin.pengguna.index');
        }
        if (str_contains($routeName, 'ujian')) {
            return route('ujian.index');
        }

        return route('admin.log-keamanan.index');
    }
}
