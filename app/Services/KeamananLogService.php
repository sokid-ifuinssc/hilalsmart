<?php

namespace App\Services;

use App\Models\LogKeamanan;
use App\Models\NotifikasiSistem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class KeamananLogService
{
    private static array $cacheTabel = [];

    /**
     * Nama Fungsi: tabelSiap
     * Algoritma:
     * 1. Periksa cache static per-request agar `Schema::hasTable` hanya dipanggil sekali tiap tabel.
     * 2. Jika belum ada di cache, cek keberadaan tabel di database dalam blok `try/catch` agar aman saat migrasi belum dijalankan.
     */
    public function tabelSiap(string $tabel): bool
    {
        if (array_key_exists($tabel, self::$cacheTabel)) {
            return self::$cacheTabel[$tabel];
        }

        try {
            return self::$cacheTabel[$tabel] = Schema::hasTable($tabel);
        } catch (\Throwable) {
            return self::$cacheTabel[$tabel] = false;
        }
    }

    /**
     * Nama Fungsi: deteksiPerangkatDanBrowser
     * Algoritma:
     * 1. Jika string User-Agent kosong, kembalikan label `'Tidak diketahui'`.
     * 2. Klasifikasikan tipe perangkat (`Bot / Skrip`, `Tablet`, `HP / Smartphone`, `Komputer / Desktop`).
     * 3. Deteksi Sistem Operasi & versinya (Windows, Android, iOS/iPadOS, macOS, ChromeOS, Linux).
     * 4. Deteksi nama & versi Browser utama (Edge, Opera, Samsung Internet, Firefox, Chrome, Safari).
     */
    public function deteksiPerangkatDanBrowser(?string $userAgent): array
    {
        $ua = trim((string) $userAgent);
        if ($ua === '') {
            return ['perangkat' => 'Tidak diketahui', 'os' => 'Tidak diketahui', 'browser' => 'Tidak diketahui'];
        }

        // 1. Deteksi tipe perangkat
        if (preg_match('/bot|crawl|spider|curl|wget|python|postman|insomnia|httpie/i', $ua)) {
            $perangkat = 'Bot / Skrip';
        } elseif (preg_match('/ipad|tablet|playbook|silk|(android(?!.*mobi))/i', $ua)) {
            $perangkat = 'Tablet';
        } elseif (preg_match('/mobile|iphone|ipod|android.*mobi|blackberry|opera mini|iemobile/i', $ua)) {
            $perangkat = 'HP / Smartphone';
        } else {
            $perangkat = 'Komputer / Desktop';
        }

        // 2. Deteksi sistem operasi
        $os = 'Lainnya';
        if (preg_match('/Windows NT 10\.0/i', $ua)) {
            $os = 'Windows 10/11';
        } elseif (preg_match('/Windows NT ([\d.]+)/i', $ua, $m)) {
            $os = 'Windows (' . $m[1] . ')';
        } elseif (preg_match('/Android ([\d.]+)/i', $ua, $m)) {
            $os = 'Android ' . $m[1];
        } elseif (preg_match('/Android/i', $ua)) {
            $os = 'Android';
        } elseif (preg_match('/(?:iPhone|iPad|iPod).*OS ([\d_]+)/i', $ua, $m)) {
            $os = (stripos($ua, 'iPad') !== false ? 'iPadOS ' : 'iOS ') . str_replace('_', '.', $m[1]);
        } elseif (preg_match('/Mac OS X ([\d_]+)/i', $ua, $m)) {
            $os = 'macOS ' . str_replace('_', '.', $m[1]);
        } elseif (preg_match('/CrOS/i', $ua)) {
            $os = 'ChromeOS';
        } elseif (preg_match('/Linux/i', $ua)) {
            $os = 'Linux';
        }

        // 3. Deteksi browser (urutan spesifik lebih dulu sebelum Chrome/Safari umum)
        $browser = 'Lainnya';
        if (preg_match('/Edg(?:A|iOS)?\/([\d.]+)/i', $ua, $m)) {
            $browser = 'Microsoft Edge ' . Str::before($m[1], '.');
        } elseif (preg_match('/(?:OPR|Opera)\/([\d.]+)/i', $ua, $m)) {
            $browser = 'Opera ' . Str::before($m[1], '.');
        } elseif (preg_match('/SamsungBrowser\/([\d.]+)/i', $ua, $m)) {
            $browser = 'Samsung Internet ' . Str::before($m[1], '.');
        } elseif (preg_match('/UCBrowser\/([\d.]+)/i', $ua, $m)) {
            $browser = 'UC Browser ' . Str::before($m[1], '.');
        } elseif (preg_match('/Firefox\/([\d.]+)/i', $ua, $m)) {
            $browser = 'Mozilla Firefox ' . Str::before($m[1], '.');
        } elseif (preg_match('/(?:Chrome|CriOS)\/([\d.]+)/i', $ua, $m)) {
            $browser = 'Google Chrome ' . Str::before($m[1], '.');
        } elseif (preg_match('/Version\/([\d.]+).*Safari/i', $ua, $m)) {
            $browser = 'Safari ' . Str::before($m[1], '.');
        } elseif (preg_match('/curl\/([\d.]+)/i', $ua, $m)) {
            $browser = 'cURL ' . $m[1];
        }

        return ['perangkat' => $perangkat, 'os' => $os, 'browser' => $browser];
    }

    /**
     * Nama Fungsi: resolusiInfoJaringanIsp
     * Algoritma:
     * 1. Validasi IP: bila kosong atau termasuk range privat/lokal (`127.0.0.1`, `192.168.x.x`, `10.x.x.x`), langsung kembalikan label Jaringan Lokal tanpa HTTP call.
     * 2. Cek hasil lookup pada Cache Laravel (`geo_isp:{ip}`) agar tidak memanggil API berulang untuk IP yang sama.
     * 3. Jika cache kosong, kueri endpoint ip-api.com dengan timeout singkat (1.2 detik) untuk mengambil ISP, AS/Org, kota/wilayah/negara, serta flag proxy/hosting.
     * 4. Jika sukses simpan di cache 24 jam; jika gagal/offline simpan fallback `'Tidak terdeteksi'` selama 10 menit agar tidak memperlambat aplikasi.
     */
    public function resolusiInfoJaringanIsp(?string $ip): array
    {
        $ip = trim((string) $ip);
        if ($ip === '') {
            return ['isp' => 'IP Tidak Tersedia', 'as_org' => null, 'lokasi' => '-', 'negara_kode' => null, 'is_proxy' => false];
        }

        $adalahIpPublik = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        if (! $adalahIpPublik) {
            return [
                'isp' => 'Jaringan Lokal (LAN / Localhost)',
                'as_org' => 'Private Network',
                'lokasi' => 'Jaringan Internal Sekolah',
                'negara_kode' => 'ID',
                'is_proxy' => false,
            ];
        }

        $cacheKey = 'geo_isp_' . md5($ip);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $resp = Http::timeout(1.2)->connectTimeout(0.8)
                ->get("http://ip-api.com/json/{$ip}", [
                    'fields' => 'status,country,countryCode,regionName,city,isp,org,as,proxy,hosting',
                    'lang' => 'en',
                ]);

            if ($resp->ok() && $resp->json('status') === 'success') {
                $lokasiParts = array_filter([
                    $resp->json('city'),
                    $resp->json('regionName'),
                    $resp->json('country'),
                ]);
                $hasil = [
                    'isp' => Str::limit((string) ($resp->json('isp') ?: $resp->json('org') ?: 'Tidak terdeteksi'), 145, ''),
                    'as_org' => Str::limit((string) ($resp->json('as') ?: $resp->json('org') ?: ''), 145, '') ?: null,
                    'lokasi' => Str::limit(implode(', ', $lokasiParts) ?: 'Tidak diketahui', 175, ''),
                    'negara_kode' => $resp->json('countryCode') ?: null,
                    'is_proxy' => (bool) ($resp->json('proxy') || $resp->json('hosting')),
                ];
                Cache::put($cacheKey, $hasil, now()->addHours(24));

                return $hasil;
            }
        } catch (\Throwable) {
            // Abaikan error jaringan eksternal agar aplikasi tetap cepat
        }

        $fallback = [
            'isp' => 'ISP Tidak Terdeteksi',
            'as_org' => null,
            'lokasi' => 'IP Publik (' . $ip . ')',
            'negara_kode' => null,
            'is_proxy' => false,
        ];
        Cache::put($cacheKey, $fallback, now()->addMinutes(10));

        return $fallback;
    }

    /**
     * Nama Fungsi: saringMetadataAman
     * Algoritma:
     * 1. Iterasi seluruh pasangan key-value input secara rekursif (maksimal kedalaman 3).
     * 2. Kecualikan field sensitif (`password`, `_token`, `jawaban`, dll.) agar kredensial tidak pernah tersimpan di log.
     * 3. Potong nilai teks panjang (> 180 karakter) dan batasi maksimal 15 field agar payload log tetap ringkas.
     */
    public function saringMetadataAman(array $data, int $depth = 0): array
    {
        if ($depth > 2) {
            return [];
        }

        $kunciTerlarang = [
            'password', 'password_confirmation', 'password_plain', 'password_lama',
            'password_baru', 'current_password', '_token', '_method', 'jawaban',
        ];

        $hasil = [];
        foreach (array_slice($data, 0, 15, true) as $k => $v) {
            $kLower = Str::lower((string) $k);
            if (in_array($kLower, $kunciTerlarang, true) || Str::contains($kLower, 'password')) {
                continue;
            }
            if (is_array($v)) {
                $hasil[$k] = count($v) <= 8 ? $this->saringMetadataAman($v, $depth + 1) : ('[' . count($v) . ' item]');
            } elseif (is_scalar($v)) {
                $hasil[$k] = is_string($v) ? Str::limit($v, 180) : $v;
            }
        }

        return $hasil;
    }

    /**
     * Nama Fungsi: catatAktivitas
     * Algoritma:
     * 1. Pastikan tabel `log_keamanan` sudah tersedia; bila belum, hentikan dengan aman (return null).
     * 2. Identifikasi aktor (parameter `$user` atau `$request->user()`) serta ID Superadmin asli jika sedang simulasi/impersonate.
     * 3. Ekstrak detail perangkat/OS/browser dan informasi IP/ISP/lokasi/proxy melalui service.
     * 4. Saring metadata sensitif lalu simpan entri log baru ke `log_keamanan`.
     */
    public function catatAktivitas(
        Request $request,
        string $aksi,
        string $kategori,
        string $deskripsi,
        string $level = 'info',
        ?User $user = null,
        array $metadata = [],
        ?int $statusCode = null,
        ?string $usernameFallback = null
    ): ?LogKeamanan {
        if (! $this->tabelSiap('log_keamanan')) {
            return null;
        }

        try {
            $aktor = $user ?? $request->user();
            $impersonatorId = session('impersonator_id');
            $infoPerangkat = $this->deteksiPerangkatDanBrowser($request->userAgent());
            $infoIsp = $this->resolusiInfoJaringanIsp($request->ip());
            $metaAman = $this->saringMetadataAman($metadata);

            if ($infoIsp['is_proxy']) {
                $metaAman['indikasi_proxy_vpn'] = true;
            }

            return LogKeamanan::create([
                'user_id' => $aktor?->id,
                'username' => $aktor?->username ?? $usernameFallback,
                'nama_pengguna' => $aktor?->name,
                'role' => $aktor?->role,
                'impersonator_id' => ($impersonatorId && (! $aktor || (int) $impersonatorId !== (int) $aktor->id)) ? (int) $impersonatorId : null,
                'aksi' => Str::limit($aksi, 80, ''),
                'kategori' => Str::limit($kategori, 40, ''),
                'level' => in_array($level, ['info', 'peringatan', 'bahaya'], true) ? $level : 'info',
                'deskripsi' => Str::limit($deskripsi, 495),
                'method' => Str::upper($request->method()),
                'url' => Str::limit($request->fullUrl(), 495, ''),
                'route_name' => $request->route()?->getName() ? Str::limit((string) $request->route()->getName(), 115, '') : null,
                'status_code' => $statusCode,
                'ip_address' => $request->ip(),
                'isp' => $infoIsp['isp'],
                'as_org' => $infoIsp['as_org'],
                'lokasi' => $infoIsp['lokasi'],
                'negara_kode' => $infoIsp['negara_kode'],
                'is_proxy' => $infoIsp['is_proxy'],
                'perangkat' => $infoPerangkat['perangkat'],
                'sistem_operasi' => $infoPerangkat['os'],
                'browser' => $infoPerangkat['browser'],
                'user_agent' => Str::limit((string) $request->userAgent(), 900, ''),
                'referer' => $request->headers->get('referer') ? Str::limit((string) $request->headers->get('referer'), 495, '') : null,
                'metadata' => ! empty($metaAman) ? $metaAman : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Nama Fungsi: kirimNotifikasiPerubahan
     * Algoritma:
     * 1. Pastikan tabel `notifikasi_sistem` sudah tersedia.
     * 2. Tentukan nama aktor (parameter `$aktor` -> user login -> `'Sistem'`).
     * 3. Simpan notifikasi ke `notifikasi_sistem` dan otomatis tandai sudah dibaca oleh aktor pengirim sendiri agar tidak menumpuk.
     */
    public function kirimNotifikasiPerubahan(
        string $judul,
        string $pesan,
        string $tipe = 'info',
        string $kategori = 'perubahan',
        ?string $url = null,
        ?string $targetRole = 'admin',
        ?int $targetUserId = null,
        ?User $aktor = null,
        ?int $logId = null
    ): ?NotifikasiSistem {
        if (! $this->tabelSiap('notifikasi_sistem')) {
            return null;
        }

        try {
            $pengirim = $aktor ?? auth()->user();
            $dibacaAwal = ($pengirim && $targetUserId === null) ? [(int) $pengirim->id] : [];

            return NotifikasiSistem::create([
                'target_role' => $targetUserId ? null : ($targetRole ?: 'admin'),
                'target_user_id' => $targetUserId,
                'aktor_id' => $pengirim?->id,
                'aktor_nama' => $pengirim?->name ?? 'Sistem',
                'judul' => Str::limit($judul, 155),
                'pesan' => Str::limit($pesan, 495),
                'tipe' => in_array($tipe, ['info', 'success', 'warning', 'danger'], true) ? $tipe : 'info',
                'kategori' => Str::limit($kategori, 40, ''),
                'url' => $url ? Str::limit($url, 495, '') : null,
                'log_keamanan_id' => $logId,
                'dibaca_oleh' => $dibacaAwal,
            ]);
        } catch (\Throwable) {
            return null;
        }
    }
}
