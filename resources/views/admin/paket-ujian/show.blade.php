@extends('layouts.app')

@section('title', $paket->nama)
@section('page-title', $paket->nama)
@section('page-subtitle', 'Atur mapel, jadwal & jam istirahat')

@section('content')
    <div class="flex gap-2 mb-3 wrap">
        <a href="{{ route('admin.paket-ujian.index') }}" class="btn btn-ghost btn-sm"><i class="ri-arrow-left-line"></i> Semua paket</a>
        <a href="{{ route('admin.paket-ujian.ruang.index', $paket) }}" class="btn btn-soft btn-sm"><i class="ri-building-line"></i> Ruang</a>
        <a href="{{ route('admin.paket-ujian.pengawas.index', $paket) }}" class="btn btn-soft btn-sm"><i class="ri-user-star-line"></i> Pengawas</a>
        <a href="{{ route('admin.paket-ujian.cetak-jadwal', $paket) }}" target="_blank" class="btn btn-outline btn-sm"><i class="ri-calendar-event-line"></i> Cetak Jadwal</a>
        <a href="{{ route('admin.kartu-ujian.index', ['paket_id' => $paket->id]) }}" class="btn btn-primary btn-sm"><i class="ri-id-card-line"></i> Cetak Kartu</a>
    </div>

    <div class="card card-accent mb-3">
        <div class="card-header"><strong>Langkah 1: Pilih Mapel yang Diujikan &mdash; {{ $paket->nama }}</strong></div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.paket-ujian.mapel.tambah', $paket) }}">
                @csrf
                <div class="text-sm fw-700 mb-1">Pilih mapel yang diujikan (boleh banyak)</div>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:.35rem;max-height:240px;overflow:auto;border:1px solid var(--gray-200);border-radius:8px;padding:.6rem;margin-bottom:1rem;">
                    @forelse($mapelList as $m)
                        <label class="check text-sm" @if(in_array($m->id, $mapelTerpakai)) style="opacity:.5" @endif>
                            <input type="checkbox" name="mapel_ids[]" value="{{ $m->id }}" @disabled(in_array($m->id, $mapelTerpakai))>
                            <span>{{ $m->nama }}@if(\App\Models\Mapel::punyaKolomEskul() && $m->eskul) <span class="text-xs text-blue">(Eskul: {{ $m->eskul->nama }})</span>@elseif($m->jurusan) <span class="text-xs text-muted">({{ $m->jurusan->kode }})</span>@endif @if(in_array($m->id, $mapelTerpakai)) <em class="text-xs">· sudah ada</em>@endif</span>
                        </label>
                    @empty
                        <div class="text-muted text-sm">Belum ada data mapel. Tambahkan di menu <a href="{{ route('admin.mapel.index') }}">Data Mapel</a>.</div>
                    @endforelse
                </div>

                <div class="text-sm fw-700 mb-1">Kelas peserta <span class="text-xs text-muted">(atau kosongkan jika khusus Eskul)</span></div>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:.35rem;margin-bottom:1rem;">
                    @foreach($kelasList as $k)
                        <label class="check text-sm"><input type="checkbox" name="kelas_ids[]" value="{{ $k->id }}"><span>{{ $k->nama }}</span></label>
                    @endforeach
                </div>

                @if(($eskulList ?? collect())->isNotEmpty())
                    <div class="text-sm fw-700 mb-1">Eskul peserta <span class="text-xs text-muted">(opsional &mdash; peserta lintas kelas, jadwal &amp; kartu tetap menyatu)</span></div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:.35rem;margin-bottom:1rem;">
                        @foreach($eskulList as $es)
                            <label class="check text-sm"><input type="checkbox" name="eskul_ids[]" value="{{ $es->id }}"><span>{{ $es->nama }} <small class="text-muted">({{ $es->siswa_count }} siswa)</small></span></label>
                        @endforeach
                    </div>
                @endif

                <div class="filters" style="gap:.75rem;flex-wrap:wrap;align-items:center;">
                    <label class="text-xs">Tanggal<br><input type="date" name="tanggal" class="form-control" required></label>
                    <label class="text-xs">Mulai<br><input type="time" name="mulai" class="form-control" value="07:30" required></label>
                    <label class="text-xs">Selesai<br><input type="time" name="selesai" class="form-control" value="09:00" required></label>
                    <label class="text-xs">Durasi (menit)<br><input type="number" name="durasi" class="form-control" value="90" min="1" required style="max-width:120px;"></label>
                    <button class="btn btn-primary" style="align-self:flex-end;"><i class="ri-add-line"></i> Tambahkan Mapel</button>
                </div>
                <div class="text-xs text-muted mt-1">Tanggal &amp; jam awal berlaku sama untuk semua mapel terpilih; ubah satu per satu di tabel "Jadwal Mapel" di bawah. Kelas disesuaikan otomatis dengan penugasan mapel.</div>
            </form>
        </div>
    </div>

    <div class="card card-accent mb-3">
        <div class="card-header">
            <div>
                <strong>Langkah 2: Atur Tanggal &amp; Jam Tiap Mapel ({{ $paket->ujian->count() }})</strong>
                <div class="text-xs text-muted">Klik <strong>Simpan</strong> di tiap baris untuk menyimpan mapel tertentu saja tanpa kehilangan posisi layar, atau klik <strong>Simpan Semua Jadwal</strong> di bawah.</div>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.paket-ujian.jadwal', $paket) }}">
            @csrf @method('PUT')
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Mapel</th><th>Kelas</th><th>Tanggal</th><th>Mulai</th><th>Selesai</th><th class="text-right">Aksi</th></tr></thead>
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
                            <td class="text-right" style="white-space:nowrap;">
                                <div class="actions">
                                    <a href="{{ route('ujian.edit', $u) }}" class="btn-icon" title="Edit Peserta / Pengaturan Ujian"><i class="ri-user-settings-line"></i></a>
                                    <button type="button" class="btn btn-soft btn-sm btn-simpan-baris" onclick="simpanJadwalSatuBaris(this)" title="Simpan jadwal mapel ini saja">
                                        <i class="ri-save-line"></i> Simpan
                                    </button>
                                    <button type="submit" form="detach{{ $u->id }}" class="btn btn-ghost btn-sm text-red" onclick="return confirm('Hapus ujian mapel {{ e($u->mapel?->nama ?? $u->judul) }} dari paket dan daftar ujian? (Soal di Bank Soal tetap aman)')">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">Belum ada mapel. Tambahkan dari daftar di atas atau di bawah.</td></tr>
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

    <div class="card card-accent mb-3">
        <div class="card-header"><strong>Langkah 3: Pengaturan Paket &amp; Jam Istirahat</strong></div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.paket-ujian.update', $paket) }}">
                @csrf @method('PUT')
                <div class="filters" style="gap:.75rem;flex-wrap:wrap;margin-bottom:1rem;">
                    <input type="text" name="nama" class="form-control" value="{{ $paket->nama }}" required style="min-width:260px;">
                    <select name="jenis" class="form-select">
                        @foreach($jenisList as $kode => $label)
                            <option value="{{ $kode }}" @selected($paket->jenis === $kode)>{{ $kode }} — {{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="tahun_ajaran" class="form-control" value="{{ $paket->tahun_ajaran }}" placeholder="2026/2027" style="max-width:160px;">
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

    <div class="card card-accent">
        <div class="card-header"><strong>Pilihan Lain: Masukkan Ujian yang Sudah Ada</strong></div>
        <form method="POST" action="{{ route('admin.paket-ujian.attach', $paket) }}">
            @csrf
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th class="sel"><input type="checkbox" data-check-all=".pick" aria-label="Pilih semua"></th><th>Ujian</th><th>Kelas</th><th>Paket Saat Ini</th></tr></thead>
                    <tbody>
                    @forelse($tersedia as $u)
                        <tr>
                            <td class="sel"><input type="checkbox" class="pick" name="ujian_ids[]" value="{{ $u->id }}"></td>
                            <td><strong>{{ $u->mapel?->nama ?? '-' }}</strong><div class="text-xs text-muted">{{ $u->judul }}</div></td>
                            <td class="text-xs">{{ $u->kelas->pluck('nama')->implode(', ') ?: '-' }}</td>
                            <td class="text-xs">{{ $u->paket?->nama ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">Semua ujian sudah ada di paket ini. Buat ujian per mapel di menu Kelola Ujian.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($tersedia->isNotEmpty())
                <div class="card-body"><button class="btn btn-primary"><i class="ri-add-line"></i> Tambahkan ke Paket</button></div>
            @endif
        </form>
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
