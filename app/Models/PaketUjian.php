<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
     * Susun jadwal per tanggal: mapel terurut jam, dengan baris istirahat disisipkan
     * ketika jam istirahat jatuh di antara dua mapel.
     *
     * @return array<string, array<int, array>>  tanggal => baris [type, mulai, selesai, label, ujian?]
     */
    public function jadwalPerHari(?int $kelasId = null): array
    {
        $ujian = $this->ujian()->with(['mapel', 'kelas'])->get();
        if ($kelasId) {
            $ujian = $ujian->filter(fn ($u) => $u->kelas->contains('id', $kelasId))->values();
        }

        $hasil = [];
        foreach ($ujian->groupBy(fn ($u) => $u->waktu_mulai->toDateString())->sortKeys() as $tgl => $items) {
            $baris = [];
            foreach ($items as $u) {
                $baris[] = [
                    'type' => 'ujian',
                    'mulai' => $u->waktu_mulai->format('H:i'),
                    'selesai' => $u->waktu_selesai->format('H:i'),
                    'label' => $u->mapel?->nama ?? $u->judul,
                    'ujian' => $u,
                ];
            }
            foreach ((array) $this->istirahat as $ist) {
                if (empty($ist['mulai']) || empty($ist['selesai'])) {
                    continue;
                }
                $baris[] = [
                    'type' => 'istirahat',
                    'mulai' => $ist['mulai'],
                    'selesai' => $ist['selesai'],
                    'label' => $ist['label'] ?: 'Istirahat',
                    'ujian' => null,
                ];
            }
            usort($baris, fn ($a, $b) => strcmp($a['mulai'], $b['mulai']));
            // Istirahat hanya relevan bila ada mapel sebelum & sesudahnya.
            $adaUjian = fn ($arr) => collect($arr)->contains('type', 'ujian');
            while ($baris && $baris[0]['type'] === 'istirahat') {
                array_shift($baris);
            }
            while ($baris && end($baris)['type'] === 'istirahat') {
                array_pop($baris);
            }
            $hasil[$tgl] = $adaUjian($baris) ? $baris : [];
        }

        return $hasil;
    }

    /**
     * Nama Fungsi: jadwalMatriksPerHari
     * Algoritma:
     * 1. Muat seluruh ujian dalam paket beserta mapel & kelas+jurusan; jika `$kelasId` diisi, saring ujian yang diikuti kelas tersebut.
     * 2. Bangun header tingkat (`X`, `XI`, `XII`) dan kolom jurusan per tingkat berdasarkan kelas peserta (fallback ke seluruh data kelas bila belum ada kelas terpasang).
     * 3. Kelompokkan ujian per tanggal pelaksanaan; pada tiap tanggal, gabungkan seluruh slot waktu mapel dan jam istirahat lalu urutkan kronologis dan buang istirahat di ujung awal/akhir.
     * 4. Beri nomor urut `jam` mulai dari 1 (termasuk baris istirahat), format waktu menjadi `H.i - H.i`, dan susun sel tiap tingkat menggunakan `gabungSelBerurutan()` agar mapel sama di jurusan bersebelahan digabung (`colspan`).
     */
    public function jadwalMatriksPerHari(?int $kelasId = null): array
    {
        $ujianSemua = $this->ujian()->with(['mapel', 'kelas.jurusan'])->get();
        $ujianTerfilter = $kelasId
            ? $ujianSemua->filter(fn ($u) => $u->kelas->contains('id', $kelasId))->values()
            : $ujianSemua;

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
            $kelasSumber = $ujianTerfilter->flatMap(fn ($u) => $u->kelas)->unique('id')->values();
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

            foreach ((array) $this->istirahat as $ist) {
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
                                $cocok = $u->kelas->contains(function ($k) use ($g, $kol, $kelasId) {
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
                        $selPerTingkat[$g['tingkat']] = $this->gabungSelBerurutan($nilaiKolom);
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
    private function gabungSelBerurutan(array $nilaiKolom): array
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
