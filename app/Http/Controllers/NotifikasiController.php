<?php

namespace App\Http\Controllers;

use App\Models\NotifikasiSistem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class NotifikasiController extends Controller
{
    /**
     * Nama Fungsi: index
     * Algoritma:
     * 1. Pastikan tabel `notifikasi_sistem` tersedia; bila belum, arahkan kembali ke dashboard.
     * 2. Ambil notifikasi milik pengguna via `untukPengguna($user)` dengan filter `kategori` & `status` (belum dibaca / semua).
     * 3. Hitung total belum dibaca agar user dapat langsung menandai semuanya telah dibaca.
     */
    public function index(Request $request)
    {
        if (! Schema::hasTable('notifikasi_sistem')) {
            return redirect()->route('dashboard')
                ->with('error', 'Tabel notifikasi belum tersedia. Jalankan "php artisan migrate --force" di server.');
        }

        $user = $request->user();
        $semua = NotifikasiSistem::untukPengguna($user)
            ->when($request->filled('kategori'), fn ($q) => $q->where('kategori', $request->input('kategori')))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $belumDibaca = $this->hitungBelumDibaca($user);

        return view('notifikasi.index', [
            'notifikasi' => $semua,
            'belumDibaca' => $belumDibaca,
            'kategoriList' => NotifikasiSistem::KATEGORI,
            'userId' => (int) $user->id,
        ]);
    }

    /**
     * Nama Fungsi: ringkas (Endpoint JSON Lonceng & Toast Real-Time)
     * Algoritma:
     * 1. Ambil 12 notifikasi terbaru untuk pengguna login.
     * 2. Hitung jumlah yang belum dibaca oleh user tersebut.
     * 3. Kembalikan JSON ringkas (`unread_count`, `latest_id`, `items`) agar topbar & toast dapat mendeteksi notifikasi baru tanpa reload.
     */
    public function ringkas(Request $request)
    {
        if (! Schema::hasTable('notifikasi_sistem')) {
            return response()->json(['unread_count' => 0, 'latest_id' => 0, 'items' => []]);
        }

        $user = $request->user();
        $uid = (int) $user->id;
        $daftar = NotifikasiSistem::untukPengguna($user)->orderByDesc('id')->limit(12)->get();

        return response()->json([
            'unread_count' => $this->hitungBelumDibaca($user),
            'latest_id' => (int) ($daftar->first()?->id ?? 0),
            'items' => $daftar->map(fn (NotifikasiSistem $n) => [
                'id' => $n->id,
                'judul' => $n->judul,
                'pesan' => $n->pesan,
                'tipe' => $n->tipe,
                'kategori' => $n->kategori,
                'url' => $n->url ?: route('notifikasi.index'),
                'dibaca' => $n->sudahDibacaOleh($uid),
                'waktu' => $n->created_at?->diffForHumans() ?? '-',
                'baca_url' => route('notifikasi.baca', $n),
            ])->values(),
        ]);
    }

    /**
     * Nama Fungsi: tandaiDibaca
     * Algoritma: Pastikan notifikasi memang ditujukan bagi user aktif, lalu tambahkan ID user ke `dibaca_oleh`.
     */
    public function tandaiDibaca(Request $request, NotifikasiSistem $notifikasi)
    {
        $user = $request->user();
        $boleh = NotifikasiSistem::untukPengguna($user)->where('id', $notifikasi->id)->exists();
        abort_unless($boleh, 403);

        $notifikasi->tandaiDibacaOleh((int) $user->id);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'unread_count' => $this->hitungBelumDibaca($user)]);
        }

        return $notifikasi->url ? redirect()->to($notifikasi->url) : back();
    }

    /**
     * Nama Fungsi: tandaiSemuaDibaca
     * Algoritma: Iterasi notifikasi terbaru milik user yang belum dibaca dan simpan ID user ke masing-masing `dibaca_oleh`.
     */
    public function tandaiSemuaDibaca(Request $request)
    {
        $user = $request->user();
        $uid = (int) $user->id;

        NotifikasiSistem::untukPengguna($user)
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->each(function (NotifikasiSistem $n) use ($uid) {
                if (! $n->sudahDibacaOleh($uid)) {
                    $n->tandaiDibacaOleh($uid);
                }
            });

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'unread_count' => 0]);
        }

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    /**
     * Nama Fungsi: hitungBelumDibaca
     * Algoritma: Menghitung jumlah dari maksimal 100 notifikasi terbaru milik user yang belum memuat ID user di kolom `dibaca_oleh`.
     */
    private function hitungBelumDibaca($user): int
    {
        $uid = (int) $user->id;

        return NotifikasiSistem::untukPengguna($user)
            ->orderByDesc('id')
            ->limit(100)
            ->get(['id', 'dibaca_oleh'])
            ->filter(fn (NotifikasiSistem $n) => ! $n->sudahDibacaOleh($uid))
            ->count();
    }
}
