<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLE_SUPERADMIN = 'superadmin';
    public const ROLE_GURU = 'guru';
    public const ROLE_TENDIK = 'tendik';
    public const ROLE_SISWA = 'siswa';

    public const ROLES = [
        self::ROLE_SUPERADMIN => 'Superadmin',
        self::ROLE_GURU => 'Guru',
        self::ROLE_TENDIK => 'Tendik',
        self::ROLE_SISWA => 'Siswa',
    ];

    /** Peran yang dapat disimulasikan oleh Superadmin lewat fitur "Lihat Sebagai". */
    public const VIEW_AS_ROLES = [
        'admin' => 'Admin',
        self::ROLE_GURU => 'Guru',
        self::ROLE_TENDIK => 'Tendik',
        self::ROLE_SISWA => 'Siswa',
    ];

    protected $fillable = [
        'username', 'nisn', 'name', 'email', 'no_hp', 'jenis_kelamin', 'role',
        'is_admin', 'is_active', 'izin_ujian', 'alasan_blokir_ujian',
        'must_change_password', 'kelas_id', 'password', 'password_plain',
    ];

    protected $hidden = ['password', 'password_plain', 'remember_token'];

    protected function casts(): array
    {
        return [
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
            'izin_ujian' => 'boolean',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // ------------------------------------------------------------ Relasi

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function mapelDiampu(): BelongsToMany
    {
        return $this->belongsToMany(Mapel::class, 'mapel_guru')->orderBy('mapel.nama');
    }

    public function eskul(): BelongsToMany
    {
        return $this->belongsToMany(Eskul::class, 'eskul_siswa')->orderBy('eskul.nama');
    }

    public function ujianKhusus(): BelongsToMany
    {
        return $this->belongsToMany(Ujian::class, 'ujian_siswa');
    }

    public function pembatasanUjian(): HasMany
    {
        return $this->hasMany(UjianPembatasan::class);
    }

    // ------------------------------------------------------------ Scope

    public function scopeSiswa(Builder $q): Builder
    {
        return $q->where('role', self::ROLE_SISWA);
    }

    public function scopeGuru(Builder $q): Builder
    {
        return $q->where('role', self::ROLE_GURU);
    }

    public function scopeTendik(Builder $q): Builder
    {
        return $q->where('role', self::ROLE_TENDIK);
    }

    // ------------------------------------------------------------ Simulasi peran & impersonasi

    public function isRealSuperadmin(): bool
    {
        if ($this->role === self::ROLE_SUPERADMIN) {
            return true;
        }
        $impersonatorId = session('impersonator_id');

        return $impersonatorId && (int) $impersonatorId !== (int) $this->id;
    }

    /** Apakah sesi ini sedang masuk sebagai pengguna lain (impersonasi oleh Superadmin). */
    public function isImpersonating(): bool
    {
        $impersonatorId = session('impersonator_id');

        return $impersonatorId && (int) $impersonatorId !== (int) $this->id;
    }

    /** Hanya Superadmin asli yang boleh dalam mode simulasi. */
    public function isSimulatingRole(): bool
    {
        return $this->role === self::ROLE_SUPERADMIN && array_key_exists((string) session('view_as_role'), self::VIEW_AS_ROLES);
    }

    public function simulatedRole(): ?string
    {
        return $this->isSimulatingRole() ? session('view_as_role') : null;
    }

    // ------------------------------------------------------------ Pengecekan peran (mengikuti simulasi)

    public function isSuperadmin(): bool
    {
        return $this->role === self::ROLE_SUPERADMIN && ! $this->isSimulatingRole();
    }

    public function isAdmin(): bool
    {
        if ($this->isSimulatingRole()) {
            return $this->simulatedRole() === 'admin';
        }

        return $this->role === self::ROLE_SUPERADMIN
            || (in_array($this->role, [self::ROLE_GURU, self::ROLE_TENDIK], true) && $this->is_admin);
    }

    public function isGuru(): bool
    {
        return $this->isSimulatingRole()
            ? $this->simulatedRole() === self::ROLE_GURU
            : $this->role === self::ROLE_GURU;
    }

    public function isTendik(): bool
    {
        return $this->isSimulatingRole()
            ? $this->simulatedRole() === self::ROLE_TENDIK
            : $this->role === self::ROLE_TENDIK;
    }

    public function isSiswa(): bool
    {
        return $this->isSimulatingRole()
            ? $this->simulatedRole() === self::ROLE_SISWA
            : $this->role === self::ROLE_SISWA;
    }

    /** Admin atau guru: boleh mengelola soal & ujian. */
    public function isPengajar(): bool
    {
        return $this->isAdmin() || $this->isGuru();
    }

    /**
     * ID mapel yang boleh dikelola. null = semua mapel (superadmin / admin).
     * Untuk guru: hanya mapel yang ditugaskan kepadanya (mapel_guru).
     */
    public function mapelIdsKelola(): ?array
    {
        if ($this->isGuru()) {
            return $this->mapelDiampu()->pluck('mapel.id')->all();
        }

        if ($this->isAdmin()) {
            return null;
        }

        return [];
    }

    public function bolehKelolaMapel(int $mapelId): bool
    {
        $ids = $this->mapelIdsKelola();

        return $ids === null || in_array($mapelId, $ids, true);
    }

    // ------------------------------------------------------------ Accessor

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? ucfirst((string) $this->role);
    }

    public function getInisialAttribute(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $first = isset($words[0][0]) ? mb_strtoupper(mb_substr($words[0], 0, 1)) : 'U';
        $second = isset($words[1][0]) ? mb_strtoupper(mb_substr($words[1], 0, 1)) : '';

        return $first . $second;
    }

    public function getLabelNomorIndukAttribute(): string
    {
        return match ($this->role) {
            self::ROLE_SISWA => 'NIS',
            self::ROLE_GURU, self::ROLE_TENDIK => 'NIP/NUPTK',
            default => 'Username',
        };
    }

    /** Siswa tidak diizinkan mengubah username & password sendiri (dikelola Admin/Superadmin). */
    public function canChangeOwnCredentials(): bool
    {
        return $this->role !== self::ROLE_SISWA && ! $this->isSiswa();
    }

    /**
     * Periksa apakah siswa dibatasi / belum diizinkan mengikuti suatu ujian
     * (misal karena belum selesai administrasi pada jenis ujian, mapel, atau tanggal tertentu).
     * Mengembalikan string alasan jika dibatasi, atau null jika diizinkan.
     */
    public function alasanDibatasiUjian(?Ujian $ujian = null, ?string $jenis = null): ?string
    {
        if (! $this->isSiswa()) {
            return null;
        }

        if ($this->izin_ujian === false) {
            return $this->alasan_blokir_ujian ?: 'Anda belum diizinkan mengikuti ujian (kendala administrasi). Silakan hubungi Admin/TU.';
        }

        $rules = $this->relationLoaded('pembatasanUjian')
            ? $this->pembatasanUjian->where('is_active', true)
            : $this->pembatasanUjian()->where('is_active', true)->get();

        if ($rules->isEmpty()) {
            return null;
        }

        $targetJenis = $ujian?->jenis ?? $jenis;
        $targetMapelId = $ujian?->mapel_id;
        $today = now()->toDateString();
        $examDate = $ujian?->waktu_mulai?->toDateString() ?? $today;

        foreach ($rules as $rule) {
            if ($rule->jenis_ujian !== null && $targetJenis !== null && $rule->jenis_ujian !== $targetJenis) {
                continue;
            }
            if ($rule->mapel_id !== null && $targetMapelId !== null && (int) $rule->mapel_id !== (int) $targetMapelId) {
                continue;
            }
            if ($rule->mapel_id !== null && $targetMapelId === null) {
                continue;
            }
            if ($rule->tanggal_mulai !== null) {
                $start = $rule->tanggal_mulai->toDateString();
                if ($today < $start && $examDate < $start) {
                    continue;
                }
            }
            if ($rule->tanggal_selesai !== null) {
                $end = $rule->tanggal_selesai->toDateString();
                if ($today > $end && $examDate > $end) {
                    continue;
                }
            }

            return $rule->alasan ?: 'Anda belum diizinkan mengikuti ujian ini (kendala administrasi). Silakan hubungi Admin/TU.';
        }

        return null;
    }

    /**
     * Nama Fungsi: generatePasswordSiswa
     * Algoritma:
     * 1. Hitung rentang bilangan bulat acak sesuai panjang digit (`100000`–`999999` untuk 6 digit; tidak diawali nol).
     * 2. Ulangi pengacakan lewat `random_int` bila hasil masih ada dalam daftar `$hindari` agar unik tiap siswa.
     */
    public static function generatePasswordSiswa(int $length = 6, array $hindari = []): string
    {
        $length = max(4, min(6, $length));
        $min = 10 ** ($length - 1);
        $max = (10 ** $length) - 1;
        $terpakai = array_flip(array_map('strval', $hindari));

        for ($percobaan = 0; $percobaan < 50; $percobaan++) {
            $kode = (string) random_int($min, $max);
            if (! isset($terpakai[$kode])) {
                return $kode;
            }
        }

        return (string) random_int($min, $max);
    }

    /** Buat password acak unik yang mudah dibaca (tanpa karakter membingungkan 0/O/1/I/L). */
    public static function generateUniquePassword(string $prefix = '', int $length = 6): string
    {
        $chars = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
        $max = strlen($chars) - 1;
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $chars[random_int(0, $max)];
        }
        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $prefix));

        return $prefix !== '' ? "{$prefix}-{$code}" : $code;
    }
}
