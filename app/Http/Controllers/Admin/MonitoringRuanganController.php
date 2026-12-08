<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaketUjian;
use App\Services\MonitoringRuanganService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class MonitoringRuanganController extends Controller
{
    /**
     * Nama Fungsi: index
     * Algoritma:
     * 1. Verifikasi kesiapan tabel `paket_ujian` & `ruang_ujian`; jika migrasi belum dijalankan, redirect aman ke dashboard.
     * 2. Muat seluruh daftar paket ujian beserta jumlah mapel & ruangnya.
     * 3. Pilih paket aktif dari query `paket_id` atau paket terbaru.
     * 4. Bangun seluruh metrik diagram & daftar peserta per ruangan via `MonitoringRuanganService::bangunRingkasanMonitoring()`.
     * 5. Render halaman Monitoring Ruangan untuk Admin/Superadmin.
     */
    public function index(Request $request, MonitoringRuanganService $service)
    {
        if (! Schema::hasTable('paket_ujian') || ! Schema::hasTable('ruang_ujian')) {
            return redirect()->route('dashboard')
                ->with('error', 'Tabel ruang ujian belum tersedia. Jalankan "php artisan migrate --force" di server.');
        }

        $paketList = PaketUjian::withCount(['ujian', 'ruang'])->orderByDesc('id')->get();
        $paket = $paketList->firstWhere('id', (int) $request->input('paket_id')) ?? $paketList->first();

        $ringkasan = $paket
            ? $service->bangunRingkasanMonitoring(
                $paket,
                $request->input('tanggal'),
                $this->parseUjianId($request)
            )
            : null;

        return view('admin.monitoring-ruangan.index', compact('paketList', 'paket', 'ringkasan'));
    }

    /** null = otomatis sesuai jam, 0 = semua mapel, selain itu id ujian. */
    private function parseUjianId(Request $request): ?int
    {
        if (! $request->filled('ujian_id')) {
            return null;
        }

        return $request->input('ujian_id') === 'semua' ? 0 : (int) $request->input('ujian_id');
    }

    /**
     * Nama Fungsi: data (Endpoint JSON Auto-Refresh Live Monitoring)
     * Algoritma:
     * 1. Validasi keberadaan paket ujian dari query `paket_id`.
     * 2. Hitung ulang ringkasan monitoring realtime menggunakan `MonitoringRuanganService`.
     * 3. Kembalikan respons JSON terstruktur untuk memperbarui diagram, kotak hijau/merah, dan modal detail peserta.
     */
    public function data(Request $request, MonitoringRuanganService $service)
    {
        $paket = PaketUjian::find((int) $request->input('paket_id')) ?? PaketUjian::orderByDesc('id')->first();
        if (! $paket) {
            return response()->json(['ok' => false, 'message' => 'Belum ada paket ujian.'], 404);
        }

        $ringkasan = $service->bangunRingkasanMonitoring(
            $paket,
            $request->input('tanggal'),
            $this->parseUjianId($request)
        );

        return response()->json([
            'ok' => true,
            'paket_id' => $paket->id,
            'tanggal_aktif' => $ringkasan['tanggal_aktif'],
            'diperbarui_pada' => $ringkasan['diperbarui_pada'],
            'global' => $ringkasan['global'],
            'ruangan' => $ringkasan['ruangan'],
        ]);
    }
}

