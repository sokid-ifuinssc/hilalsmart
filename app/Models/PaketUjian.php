<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class PaketUjian extends Model
{
    protected $table = 'paket_ujian';

    protected $fillable = ['nama', 'jenis', 'tahun_ajaran', 'semester', 'istirahat', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return [
            'istirahat' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function ujian(): HasMany
    {
        return $this->hasMany(Ujian::class, 'paket_ujian_id')->orderBy('waktu_mulai');
    }

    public function ruang(): HasMany
    {
        return $this->hasMany(RuangUjian::class, 'paket_ujian_id')->orderBy('nama');
    }

    public function pengawasJadwal(): HasMany
    {
        return $this->hasMany(PengawasJadwal::class, 'paket_ujian_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getJenisLabelAttribute(): string
    {
        return Ujian::JENIS[$this->jenis] ?? $this->jenis;
    }

    /** Daftar tanggal (Y-m-d) pelaksanaan berdasarkan jadwal mapel. */
    public function tanggalPelaksanaan(): array
    {
        return $this->ujian->map(fn ($u) => $u->waktu_mulai?->toDateString())->filter()->unique()->sort()->values()->all();
    }

    /**
     * Nama Fungsi: jadwalMatriksPerHari
     * Algoritma:
     * 1. Muat seluruh ujian milik paket ini beserta relasi mapel, kelas+jurusan, serta eskul/siswa perorangan (jika tabel tersedia).
     * 2. Delegasikan penyusunan matriks jadwal terpadu ke `bangunMatriksJadwal()` bersama daftar jam istirahat paket.
     */
    public function jadwalMatriksPerHari(?int $kelasId = null, ?User $siswa = null): array
    {
        $with = ['mapel', 'kelas.jurusan'];
        if (Ujian::punyaTabelEskul()) {
            $with[] = 'eskul.siswa.kelas.jurusan';
        }
        if (Ujian::punyaTabelUjianSiswa()) {
            $with[] = 'siswaPeserta.kelas.jurusan';
        }

        return self::bangunMatriksJadwal(
            $this->ujian()->with($with)->get(),
            (array) $this->istirahat,
            $kelasId,
            $siswa
        );
    }

    /**
     * Nama Fungsi: bangunMatriksJadwal
     * Algoritma:
     * 1. Saring koleksi ujian yang memiliki `waktu_mulai` & `waktu_selesai`, serta cocok dengan `$siswa` atau `$kelasId` bila diisi (termasuk peserta kelas, eskul, & perorangan).
     * 2. Bangun struktur header tingkat (`X`, `XI`, `XII`) dan kolom jurusan per tingkat berdasarkan kelas efektif peserta (fallback ke seluruh kelas bila kosong).
     * 3. Kelompokkan ujian berdasarkan tanggal; pada tiap hari gabungkan slot ujian dan jam istirahat secara kronologis serta hapus istirahat di awal/akhir hari.
     * 4. Penomoran `jam` urut mulai 1, format waktu `H.i - H.i`, dan gabungkan sel mapel berurutan yang identik (`colspan`) melalui `gabungSelBerurutan()`.
     */
    public static function bangunMatriksJadwal(Collection $ujianSemua, array $istirahat = [], ?int $kelasId = null, ?User $siswa = null): array
    {
        $ujianValid = $ujianSemua
            ->filter(fn ($u) => $u->waktu_mulai !== null && $u->waktu_selesai !== null)
            ->values();

        if ($siswa) {
            $ujianTerfilter = $ujianValid->filter(fn (Ujian $u) => $u->bolehDiikutiOleh($siswa))->values();
        } elseif ($kelasId) {
            $ujianTerfilter = $ujianValid->filter(fn (Ujian $u) => $u->kelasEfektif()->contains('id', $kelasId))->values();
        } else {
            $ujianTerfilter = $ujianValid;
        }

        $daftarJurusan = Jurusan::orderBy('id')->pluck('nama')->map(fn ($n) => mb_strtoupper($n))->all();

        // Bangun struktur grup tingkat & kolom jurusan
        $grupTingkat = [];
        if ($kelasId && ($kelasObj = Kelas::with('jurusan')->find($kelasId))) {
            $kodeKolom = $kelasObj->jurusan?->kode ?: $kelasObj->nama;
            $grupTingkat[] = [
                'tingkat' => $kelasObj->tingkat,
                'label' => 'Kelas ' . $kelasObj->tingkat,
                'kolom' => [[
                    'key' => $kelasObj->tingkat . '|' . ($kelasObj->jurusan_id ?? 0),
                    'kode' => $kodeKolom,
                    'jurusan_id' => $kelasObj->jurusan_id,
                ]],
            ];
        } else {
            $kelasSumber = $ujianTerfilter->flatMap(fn (Ujian $u) => $u->kelasEfektif())->unique('id')->values();
            if ($kelasSumber->isEmpty()) {
                $kelasSumber = Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get();
            }

            foreach (Kelas::TINGKAT as $t) {
                $kelasDiTingkat = $kelasSumber->where('tingkat', $t)->values();
                if ($kelasDiTingkat->isEmpty()) {
                    continue;
                }

                $kolomJurusan = [];
                foreach ($kelasDiTingkat->sortBy(fn ($k) => ($k->jurusan_id ?? 999999) . '_' . $k->nama) as $k) {
                    $jid = $k->jurusan_id ?? 0;
                    $key = $t . '|' . $jid;
                    if (! isset($kolomJurusan[$key])) {
                        $kolomJurusan[$key] = [
                            'key' => $key,
                            'kode' => $k->jurusan?->kode ?: $k->nama,
                            'jurusan_id' => $k->jurusan_id,
                        ];
                    }
                }

                $grupTingkat[] = [
                    'tingkat' => $t,
                    'label' => 'Kelas ' . $t,
                    'kolom' => array_values($kolomJurusan),
                ];
            }
        }

        // Susun baris per tanggal pelaksanaan
        $daftarHari = [];
        foreach ($ujianTerfilter->groupBy(fn ($u) => $u->waktu_mulai->toDateString())->sortKeys() as $tgl => $itemsHari) {
            $slotMap = [];

            foreach ($itemsHari as $u) {
                $m = $u->waktu_mulai->format('H:i');
                $s = $u->waktu_selesai->format('H:i');
                $kunci = $m . '|' . $s . '|ujian';
                if (! isset($slotMap[$kunci])) {
                    $slotMap[$kunci] = [
                        'is_istirahat' => false,
                        'mulai' => $m,
                        'selesai' => $s,
                        'label' => null,
                        'ujian' => [],
                    ];
                }
                $slotMap[$kunci]['ujian'][] = $u;
            }

            foreach ($istirahat as $ist) {
                if (empty($ist['mulai']) || empty($ist['selesai']) || $ist['selesai'] <= $ist['mulai']) {
                    continue;
                }
                $kunci = $ist['mulai'] . '|' . $ist['selesai'] . '|istirahat';
                $slotMap[$kunci] = [
                    'is_istirahat' => true,
                    'mulai' => $ist['mulai'],
                    'selesai' => $ist['selesai'],
                    'label' => $ist['label'] ?: 'Istirahat',
                    'ujian' => [],
                ];
            }

            $slotUrut = array_values($slotMap);
            usort($slotUrut, function ($a, $b) {
                $cmp = strcmp($a['mulai'], $b['mulai']);

                return $cmp !== 0 ? $cmp : strcmp($a['selesai'], $b['selesai']);
            });

            // Hapus baris istirahat yang berada di awal/akhir hari sebelum/sesudah ada ujian
            while ($slotUrut && $slotUrut[0]['is_istirahat']) {
                array_shift($slotUrut);
            }
            while ($slotUrut && end($slotUrut)['is_istirahat']) {
                array_pop($slotUrut);
            }

            if (empty($slotUrut)) {
                continue;
            }

            $baris = [];
            $jamKe = 1;
            foreach ($slotUrut as $slot) {
                $waktuLabel = str_replace(':', '.', $slot['mulai']) . ' - ' . str_replace(':', '.', $slot['selesai']);
                $selPerTingkat = [];

                if (! $slot['is_istirahat']) {
                    foreach ($grupTingkat as $g) {
                        $nilaiKolom = [];
                        foreach ($g['kolom'] as $kol) {
                            $namaMapel = [];
                            foreach ($slot['ujian'] as $u) {
                                $cocok = $u->kelasEfektif()->contains(function ($k) use ($g, $kol, $kelasId) {
                                    if ($kelasId) {
                                        return (int) $k->id === (int) $kelasId;
                                    }

                                    return $k->tingkat === $g['tingkat']
                                        && (int) ($k->jurusan_id ?? 0) === (int) ($kol['jurusan_id'] ?? 0);
                                });
                                if ($cocok) {
                                    $namaMapel[] = $u->mapel?->nama ?? $u->judul;
                                }
                            }
                            $nilaiKolom[] = implode("\n", array_values(array_unique($namaMapel)));
                        }
                        $selPerTingkat[$g['tingkat']] = self::gabungSelBerurutan($nilaiKolom);
                    }
                }

                $baris[] = [
                    'jam' => $jamKe++,
                    'waktu_label' => $waktuLabel,
                    'is_istirahat' => $slot['is_istirahat'],
                    'label' => $slot['label'],
                    'sel_per_tingkat' => $selPerTingkat,
                ];
            }

            $daftarHari[] = [
                'tanggal' => $tgl,
                'baris' => $baris,
            ];
        }

        return [
            'grup_tingkat' => $grupTingkat,
            'hari' => $daftarHari,
            'daftar_jurusan' => $daftarJurusan,
        ];
    }

    /**
     * Nama Fungsi: gabungSelBerurutan
     * Algoritma:
     * 1. Iterasi daftar teks mapel per kolom jurusan dalam satu tingkat.
     * 2. Jika teks kolom bersebelahan identik dan tidak kosong, gabungkan dengan menaikkan `colspan` sel sebelumnya.
     * 3. Jika berbeda atau kosong, buat sel baru dengan `colspan = 1`.
     */
    private static function gabungSelBerurutan(array $nilaiKolom): array
    {
        $sel = [];
        foreach ($nilaiKolom as $teks) {
            $terakhir = count($sel) - 1;
            if ($terakhir >= 0 && $teks !== '' && $sel[$terakhir]['teks'] === $teks) {
                $sel[$terakhir]['colspan']++;
            } else {
                $sel[] = ['teks' => $teks, 'colspan' => 1];
            }
        }

        return $sel;
    }
}
