@extends('layouts.app')

@section('title', $paket->nama)
@section('page-title', $paket->nama)
@section('page-subtitle', 'Pengaturan paket, jam istirahat & ringkasan ujian')

@section('content')
    <div class="flex gap-2 mb-3 wrap">
        <a href="{{ route('admin.paket-ujian.index') }}" class="btn btn-ghost btn-sm"><i class="ri-arrow-left-line"></i> Semua paket</a>
        <a href="{{ route('ujian.index', ['paket' => $paket->id]) }}" class="btn btn-primary btn-sm"><i class="ri-file-list-3-line"></i> Kelola Ujian Paket Ini</a>
        <a href="{{ route('ujian.create', ['paket' => $paket->id]) }}" class="btn btn-green btn-sm"><i class="ri-add-line"></i> Buat Ujian di Paket Ini</a>
        <a href="{{ route('admin.paket-ujian.ruang.index', $paket) }}" class="btn btn-soft btn-sm"><i class="ri-building-line"></i> Ruang</a>
        <a href="{{ route('admin.paket-ujian.pengawas.index', $paket) }}" class="btn btn-soft btn-sm"><i class="ri-user-star-line"></i> Pengawas</a>
        <a href="{{ route('admin.paket-ujian.cetak-jadwal', $paket) }}" target="_blank" class="btn btn-outline btn-sm"><i class="ri-calendar-event-line"></i> Cetak Jadwal</a>
        <a href="{{ route('admin.kartu-ujian.index', ['paket_id' => $paket->id]) }}" class="btn btn-yellow btn-sm"><i class="ri-id-card-line"></i> Cetak Kartu</a>
    </div>

    <div class="card card-accent mb-3">
        <div class="card-header"><strong>Pengaturan Paket &amp; Jam Istirahat</strong></div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.paket-ujian.update', $paket) }}">
                @csrf @method('PUT')
                <div class="filters" style="gap:.75rem;flex-wrap:wrap;margin-bottom:1rem;">
                    <input type="text" name="nama" class="form-control" value="{{ $paket->nama }}" required style="flex:1 1 220px; max-width:340px;">
                    <select name="jenis" class="form-select">
                        @foreach($jenisList as $kode => $label)
                            <option value="{{ $kode }}" @selected($paket->jenis === $kode)>{{ $kode }} — {{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="tahun_ajaran" class="form-control" value="{{ $paket->tahun_ajaran }}" placeholder="2026/2027" style="max-width:150px;">
                    <select name="semester" class="form-select" style="max-width:150px;">
                        @foreach(\App\Models\PengaturanSekolah::SEMESTER as $sk => $sl)
                            <option value="{{ $sk }}" @selected(($paket->semester ?? 'Ganjil') === $sk)>Semester {{ $sl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="text-xs text-muted mb-1">Istirahat otomatis disisipkan di jadwal cetak bila jamnya jatuh di antara dua mapel pada hari yang sama.</div>
                @php $ist = array_pad($paket->istirahat ?? [], 3, ['label' => '', 'mulai' => '', 'selesai' => '']); @endphp
                @foreach($ist as $i => $r)
                    <div class="filters" style="gap:.5rem;margin-bottom:.5rem;">
                        <input type="text" class="form-control" name="istirahat[{{ $i }}][label]" value="{{ $r['label'] ?? '' }}" placeholder="Istirahat" style="max-width:200px;">
                        <input type="time" class="form-control" name="istirahat[{{ $i }}][mulai]" value="{{ $r['mulai'] ?? '' }}">
                        <span>s/d</span>
                        <input type="time" class="form-control" name="istirahat[{{ $i }}][selesai]" value="{{ $r['selesai'] ?? '' }}">
                    </div>
                @endforeach
                <button class="btn btn-primary mt-2"><i class="ri-save-line"></i> Simpan Pengaturan</button>
            </form>
        </div>
    </div>

    <div class="card card-accent mb-3">
        <div class="card-header">
            <div>
                <strong>Daftar Ujian dalam Paket Ini ({{ $paket->ujian->count() }})</strong>
                <div class="text-xs text-muted">Menambah, mengedit peserta, mengelola soal, dan mengaktifkan ujian dilakukan di menu <strong>Kelola Ujian</strong>. Di bawah ini Anda juga bisa langsung menyesuaikan tanggal/jam per baris.</div>
            </div>
            <div class="actions">
                <a href="{{ route('ujian.index', ['paket' => $paket->id]) }}" class="btn btn-soft btn-sm"><i class="ri-external-link-line"></i> Buka di Kelola Ujian</a>
                <a href="{{ route('ujian.create', ['paket' => $paket->id]) }}" class="btn btn-primary btn-sm"><i class="ri-add-line"></i> Buat Ujian di Paket Ini</a>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.paket-ujian.jadwal', $paket) }}">
            @csrf @method('PUT')
            <div class="table-wrap">
                <table class="table table-compact">
                    <thead><tr><th>Mapel</th><th>Peserta</th><th style="width: 145px;">Tanggal</th><th style="width: 112px;">Mulai</th><th style="width: 112px;">Selesai</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                    @forelse($paket->ujian as $u)
                        <tr data-ujian-row="{{ $u->id }}" data-save-url="{{ route('admin.paket-ujian.jadwal.satu', [$paket, $u]) }}">
                            <td>
                                <strong>{{ $u->mapel?->nama ?? $u->judul }}</strong>
                                <div class="text-xs text-muted">{{ $u->judul }}</div>
                                <div class="text-xs row-save-status mt-1"></div>
                            </td>
                            <td class="text-xs">
                                <div class="flex gap-1 wrap">
                                    @foreach($u->kelas as $k)
                                        <span class="badge badge-green" style="font-size:.68rem;">{{ $k->nama }}</span>
                                    @endforeach
                                    @if(\App\Models\Ujian::punyaTabelEskul())
                                        @foreach($u->eskul as $es)
                                            <span class="badge badge-blue" style="font-size:.68rem;"><i class="ri-medal-line"></i> {{ $es->nama }}</span>
                                        @endforeach
                                    @endif
                                    @if(\App\Models\Ujian::punyaTabelUjianSiswa() && $u->siswaPeserta->isNotEmpty())
                                        <span class="badge badge-yellow" style="font-size:.68rem;">+{{ $u->siswaPeserta->count() }} siswa</span>
                                    @endif
                                    @if($u->kelas->isEmpty() && (! \App\Models\Ujian::punyaTabelEskul() || $u->eskul->isEmpty()) && (! \App\Models\Ujian::punyaTabelUjianSiswa() || $u->siswaPeserta->isEmpty()))
                                        <span class="text-muted">-</span>
                                    @endif
                                </div>
                            </td>
                            <td><input type="date" class="form-control jadwal-input" name="jadwal[{{ $u->id }}][tanggal]" value="{{ $u->waktu_mulai->toDateString() }}" onchange="tandaiBarisDiubah(this)" required></td>
                            <td><input type="time" class="form-control jadwal-input" name="jadwal[{{ $u->id }}][mulai]" value="{{ $u->waktu_mulai->format('H:i') }}" onchange="tandaiBarisDiubah(this)" required></td>
                            <td><input type="time" class="form-control jadwal-input" name="jadwal[{{ $u->id }}][selesai]" value="{{ $u->waktu_selesai->format('H:i') }}" onchange="tandaiBarisDiubah(this)" required></td>
                            <td><span class="badge {{ $u->is_active ? 'badge-green' : 'badge-red' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="text-right" style="white-space:nowrap;">
                                <div class="actions">
                                    <a href="{{ route('ujian.edit', $u) }}" class="btn-icon" title="Edit Ujian &amp; Peserta"><i class="ri-edit-line"></i></a>
                                    <button type="button" class="btn btn-soft btn-sm btn-simpan-baris" onclick="simpanJadwalSatuBaris(this)" title="Simpan jadwal mapel ini saja">
                                        <i class="ri-save-line"></i> Simpan
                                    </button>
                                    <button type="submit" form="detach{{ $u->id }}" class="btn btn-ghost btn-sm text-red" onclick="return confirm('Hapus ujian mapel {{ e($u->mapel?->nama ?? $u->judul) }} dari paket dan daftar ujian? (Soal di Bank Soal tetap aman)')">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted" style="padding: 1.5rem;">
                                Belum ada ujian di dalam paket ini. Klik <strong>+ Buat Ujian di Paket Ini</strong> atau atur dari menu <a href="{{ route('ujian.index', ['paket' => $paket->id]) }}">Kelola Ujian</a>.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($paket->ujian->isNotEmpty())
                <div class="card-body"><button class="btn btn-primary"><i class="ri-save-line"></i> Simpan Semua Jadwal</button></div>
            @endif
        </form>
        @foreach($paket->ujian as $u)
            <form id="detach{{ $u->id }}" method="POST" action="{{ route('admin.paket-ujian.detach', [$paket, $u]) }}">@csrf @method('DELETE')</form>
        @endforeach
    </div>

    <form method="POST" action="{{ route('admin.paket-ujian.destroy', $paket) }}" class="mt-3" onsubmit="return confirm('Hapus paket ini beserta seluruh jadwal ujian di dalamnya? (Soal di Bank Soal tetap aman)')">
        @csrf @method('DELETE')
        <button class="btn btn-danger btn-sm"><i class="ri-delete-bin-line"></i> Hapus Paket</button>
    </form>
@endsection

@push('scripts')
<script>
    /**
     * Nama Fungsi: tandaiBarisDiubah
     * Algoritma: Memberi penanda visual "Belum disimpan" dan menyalakan tombol Simpan biru pada baris mapel ketika tanggal atau jamnya diubah.
     */
    function tandaiBarisDiubah(el) {
        const tr = el.closest('tr[data-ujian-row]');
        if (!tr) return;
        tr.style.background = '#fefce8';
        const status = tr.querySelector('.row-save-status');
        if (status) {
            status.innerHTML = '<span class="text-yellow fw-600"><i class="ri-edit-circle-line"></i> Belum disimpan</span>';
        }
        const btn = tr.querySelector('.btn-simpan-baris');
        if (btn) {
            btn.classList.remove('btn-soft');
            btn.classList.add('btn-primary');
        }
    }

    /**
     * Nama Fungsi: simpanJadwalSatuBaris
     * Algoritma:
     * 1. Ambil tanggal, jam mulai, dan jam selesai dari input di dalam baris tabel yang dipilih.
     * 2. Kirim permintaan PUT JSON ke endpoint simpan 1 mapel beserta token CSRF.
     * 3. Tampilkan status "Tersimpan" jika sukses atau pesan error di baris tersebut jika gagal tanpa reload halaman.
     */
    async function simpanJadwalSatuBaris(btn) {
        const tr = btn.closest('tr[data-ujian-row]');
        if (!tr) return;

        const url = tr.dataset.saveUrl;
        const tanggal = tr.querySelector('input[type="date"]')?.value || '';
        const jamInputs = tr.querySelectorAll('input[type="time"]');
        const mulai = jamInputs[0]?.value || '';
        const selesai = jamInputs[1]?.value || '';
        const status = tr.querySelector('.row-save-status');
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

        btn.disabled = true;
        const labelAsli = btn.innerHTML;
        btn.innerHTML = '<i class="ri-loader-4-line"></i> Menyimpan…';

        try {
            const res = await fetch(url, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({ tanggal, mulai, selesai })
            });
            const data = await res.json().catch(() => ({}));

            if (!res.ok || !data.ok) {
                const msg = data.message || 'Gagal menyimpan jadwal. Periksa tanggal & jam.';
                if (status) {
                    status.innerHTML = `<span class="text-red fw-600"><i class="ri-error-warning-line"></i> ${msg}</span>`;
                }
                return;
            }

            tr.style.background = '';
            btn.classList.remove('btn-primary');
            btn.classList.add('btn-soft');
            if (status) {
                status.innerHTML = `<span class="text-green fw-600"><i class="ri-checkbox-circle-line"></i> Tersimpan (${data.waktu || ''})</span>`;
            }
        } catch (e) {
            if (status) {
                status.innerHTML = '<span class="text-red fw-600"><i class="ri-wifi-off-line"></i> Gagal terhubung ke server.</span>';
            }
        } finally {
            btn.disabled = false;
            btn.innerHTML = labelAsli;
        }
    }
</script>
@endpush
