<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengaturanSekolah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PengaturanSekolahController extends Controller
{
    /**
     * Nama Fungsi: index
     * Algoritma:
     * 1. Cek ketersediaan tabel `pengaturan_sekolah`; bila belum dimigrasi, redirect ke dashboard dengan pesan jelas.
     * 2. Muat seluruh pengaturan aktif melalui `PengaturanSekolah::semua()`.
     * 3. Render halaman pengaturan Tahun Ajaran, Semester Ganjil/Genap, dan Kepala Sekolah.
     */
    public function index()
    {
        if (! Schema::hasTable('pengaturan_sekolah')) {
            return redirect()->route('dashboard')
                ->with('error', 'Tabel pengaturan sekolah belum tersedia. Jalankan "php artisan migrate --force" di server.');
        }

        return view('admin.pengaturan.index', [
            'pengaturan' => PengaturanSekolah::semua(),
            'semesterList' => PengaturanSekolah::SEMESTER,
        ]);
    }

    /**
     * Nama Fungsi: update
     * Algoritma:
     * 1. Validasi Tahun Ajaran (`tahun_ajaran`), Semester (`Ganjil` / `Genap`), Nama Kepala Sekolah, NIP opsional, dan Kota Surat.
     * 2. Simpan seluruh nilai ke tabel `pengaturan_sekolah` via `PengaturanSekolah::simpanBanyak()`.
     * 3. Kembalikan pesan sukses agar Admin dapat langsung melihat perubahan pada Kartu Ujian & Jadwal.
     */
    public function update(Request $request)
    {
        $data = $request->validate([
            'tahun_ajaran' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'in:Ganjil,Genap'],
            'kepala_sekolah' => ['required', 'string', 'max:150'],
            'nip_kepala_sekolah' => ['nullable', 'string', 'max:60'],
            'kota_surat' => ['required', 'string', 'max:80'],
        ], [], [
            'tahun_ajaran' => 'Tahun Ajaran',
            'semester' => 'Semester',
            'kepala_sekolah' => 'Nama Kepala Sekolah',
            'nip_kepala_sekolah' => 'NIP Kepala Sekolah',
            'kota_surat' => 'Kota / Tempat TTD',
        ]);

        PengaturanSekolah::simpanBanyak([
            'tahun_ajaran' => trim($data['tahun_ajaran']),
            'semester' => $data['semester'],
            'kepala_sekolah' => trim($data['kepala_sekolah']),
            'nip_kepala_sekolah' => trim((string) ($data['nip_kepala_sekolah'] ?? '')),
            'kota_surat' => trim($data['kota_surat']),
        ]);

        return back()->with('success', "Pengaturan disimpan: TP {$data['tahun_ajaran']} · Semester {$data['semester']} · Kepala Sekolah: {$data['kepala_sekolah']}.");
    }
}
