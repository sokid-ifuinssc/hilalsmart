@extends('layouts.app')

@section('title', 'Pembatasan Ujian Siswa')
@section('page-title', 'Pembatasan Ujian Siswa')
@section('page-subtitle', 'Kendala Administrasi & Izin Mengikuti Ujian')

@section('content')
    <div class="card card-accent mb-3">
        <div class="card-header">
            <form method="GET" action="{{ route('admin.pembatasan-ujian.index') }}" class="filters">
                <div class="search">
                    <i class="ri-search-line"></i>
                    <input type="search" name="q" class="form-control" placeholder="Cari nama / NIS siswa…" value="{{ request('q') }}">
                </div>
                <select name="kelas" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua kelas</option>
                    @foreach($kelasList as $k)
                        <option value="{{ $k->id }}" @selected((string) request('kelas') === (string) $k->id)>
                            Kelas {{ $k->nama }}{{ $k->jurusan ? ' (' . $k->jurusan->kode . ')' : '' }}
                        </option>
                    @endforeach
                </select>
                <button class="btn btn-soft btn-sm"><i class="ri-filter-3-line"></i> Filter</button>
                @if(request()->hasAny(['q', 'kelas']))
                    <a href="{{ route('admin.pembatasan-ujian.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>

            <div class="actions">
                <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalTambahPembatasan')">
                    <i class="ri-forbid-line"></i> Tambah Pembatasan Siswa
                </button>
            </div>
        </div>

        <div class="card-body" style="padding-top: .65rem; padding-bottom: .65rem; background: var(--gray-50); border-top: 1px solid var(--gray-100);">
            <div class="text-xs text-muted">
                <i class="ri-information-line text-blue"></i>
                Fitur ini digunakan apabila ada siswa yang <strong>belum diizinkan mengikuti ujian</strong> karena belum menyelesaikan administrasi sekolah (misal: belum melunasi administrasi ujian PTS, belum diizinkan pada tanggal tertentu, atau mapel tertentu).
                Siswa yang dibatasi tidak akan dapat mengklik &lsquo;Mulai Ujian&rsquo; dan sistem akan menampilkan pemberitahuan kendala administrasi.
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 35px;">No</th>
                        <th>Siswa</th>
                        <th>Kelas</th>
                        <th>Status Izin Global</th>
                        <th>Aturan Pembatasan Khusus (Jenis / Mapel / Tanggal)</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($siswaDibatasi as $idx => $s)
                        <tr>
                            <td class="text-muted">{{ $siswaDibatasi->firstItem() + $idx }}</td>
                            <td>
                                <div class="cell-user">
                                    <div class="avatar">{{ $s->inisial }}</div>
                                    <div>
                                        <div class="n">{{ $s->name }}</div>
                                        <div class="u mono">{{ $s->username }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $s->kelas?->nama ?? '-' }}</td>
                            <td>
                                @if($s->izin_ujian)
                                    <span class="badge badge-green"><span class="dot"></span> Diizinkan</span>
                                @else
                                    <span class="badge badge-red"><span class="dot"></span> Dibatasi Total</span>
                                    <div class="text-xs text-muted mt-1">{{ $s->alasan_blokir_ujian ?: 'Belum selesai administrasi' }}</div>
                                @endif
                            </td>
                            <td>
                                @if($s->pembatasanUjian->isEmpty())
                                    <span class="text-xs text-muted">{{ ! $s->izin_ujian ? 'Semua ujian & mapel ditahan.' : 'Tidak ada batasan spesifik.' }}</span>
                                @else
                                    <div class="flex gap-1 wrap">
                                        @foreach($s->pembatasanUjian as $pu)
                                            <div style="background: var(--red-50); border: 1px solid var(--red-200); border-radius: 6px; padding: 4px 8px; font-size: .75rem; margin-bottom: 3px;">
                                                <div class="fw-700 text-red flex items-center justify-between gap-2">
                                                    <span>
                                                        @if($pu->jenis_ujian) [{{ $pu->jenis_ujian }}] @endif
                                                        {{ $pu->mapel?->nama ?? 'Semua Mapel' }}
                                                    </span>
                                                    <form action="{{ route('admin.pembatasan-ujian.destroy', $pu) }}" method="POST" style="display:inline;" onsubmit="return confirm('Hapus pembatasan ini?')">
                                                        @csrf @method('DELETE')
                                                        <button class="btn-icon danger" style="width: 18px; height: 18px; font-size: .7rem;" title="Hapus batasan"><i class="ri-close-line"></i></button>
                                                    </form>
                                                </div>
                                                <div class="text-muted text-xs">
                                                    @if($pu->tanggal_mulai && $pu->tanggal_selesai)
                                                        Tgl: {{ $pu->tanggal_mulai->format('d/m') }} - {{ $pu->tanggal_selesai->format('d/m/Y') }} &middot;
                                                    @endif
                                                    {{ $pu->alasan }}
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="text-right">
                                <div class="actions">
                                    <form action="{{ route('admin.pengguna.toggle-izin-ujian', $s) }}" method="POST">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm {{ $s->izin_ujian ? 'btn-outline' : 'btn-green' }}" title="{{ $s->izin_ujian ? 'Tahan / Batasi Ujian' : 'Buka Kunci / Izinkan Ujian' }}">
                                            <i class="{{ $s->izin_ujian ? 'ri-forbid-line' : 'ri-check-line' }}"></i>
                                            {{ $s->izin_ujian ? 'Tahan' : 'Izinkan' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty">
                                <i class="ri-checkbox-circle-line" style="color: var(--green-600); font-size: 2.2rem; display: block; margin-bottom: .5rem;"></i>
                                Tidak ada siswa yang dibatasi. Seluruh siswa saat ini berstatus diizinkan mengikuti ujian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $siswaDibatasi->links() }}
    </div>

    {{-- Modal Tambah Pembatasan Siswa --}}
    <dialog class="modal modal-lg" id="modalTambahPembatasan">
        <form action="{{ route('admin.pembatasan-ujian.store') }}" method="POST">
            @csrf
            <div class="modal-header">
                <h3><i class="ri-forbid-line"></i> Tambah Pembatasan Ujian Siswa</h3>
                <button type="button" class="btn-icon" onclick="this.closest('dialog').close()" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warn mb-3">
                    <i class="ri-alert-line"></i>
                    <div class="text-xs">
                        Pilih satu atau beberapa siswa yang belum menyelesaikan administrasi, kemudian tentukan apakah pembatasan berlaku pada pelaksanaan ujian tertentu (misal <strong>PTS</strong>), mata pelajaran tertentu, atau tanggal tertentu.
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="cari_siswa_pembatasan">Pilih Siswa yang Dibatasi <span class="req">*</span></label>
                    <input type="text" id="cari_siswa_pembatasan" class="form-control mb-1" placeholder="Ketik nama atau NIS untuk mencari..." oninput="filterSiswaCheckbox(this.value)">
                    <div class="check-grid" style="max-height: 180px; overflow-y: auto;" id="boxDaftarSiswa">
                        @foreach($semuaSiswa as $sw)
                            <label class="chip-check red siswa-item-label" data-text="{{ strtolower($sw->name . ' ' . $sw->username . ' ' . ($sw->kelas?->nama ?? '')) }}">
                                <input type="checkbox" name="user_ids[]" value="{{ $sw->id }}">
                                <span><strong>{{ $sw->name }}</strong> ({{ $sw->username }} - {{ $sw->kelas?->nama ?? '-' }})</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-2" style="gap: .75rem;">
                    <div class="form-group">
                        <label class="form-label" for="jenis_ujian">Jenis Ujian (Opsional)</label>
                        <select id="jenis_ujian" name="jenis_ujian" class="form-select">
                            <option value="">Semua Jenis Pelaksanaan (PTS, PAS, dll.)</option>
                            @foreach($jenisList as $k => $lbl)
                                <option value="{{ $k }}">{{ $k }} — {{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="mapel_id">Mata Pelajaran (Opsional)</label>
                        <select id="mapel_id" name="mapel_id" class="form-select">
                            <option value="">Semua Mata Pelajaran</option>
                            @foreach($mapelList as $m)
                                <option value="{{ $m->id }}">{{ $m->nama }} ({{ $m->kode }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-2" style="gap: .75rem;">
                    <div class="form-group">
                        <label class="form-label" for="tanggal_mulai">Tanggal Mulai Berlaku (Opsional)</label>
                        <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="tanggal_selesai">Tanggal Berakhir (Opsional)</label>
                        <input type="date" id="tanggal_selesai" name="tanggal_selesai" class="form-control">
                    </div>
                </div>

                <div class="form-group mb-0">
                    <label class="form-label" for="alasan">Alasan Pembatasan <span class="req">*</span></label>
                    <textarea id="alasan" name="alasan" class="form-control" rows="2" placeholder="Contoh: Belum menyelesaikan administrasi ujian PTS. Silakan hubungi bagian Keuangan / TU.">Belum menyelesaikan administrasi ujian. Silakan hubungi bagian Keuangan / TU.</textarea>
                    <div class="form-hint">Pesan ini akan ditampilkan ke siswa saat membuka ujian.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button type="submit" class="btn btn-danger"><i class="ri-forbid-line"></i> Terapkan Pembatasan</button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
<script>
    function filterSiswaCheckbox(val) {
        const q = val.trim().toLowerCase();
        document.querySelectorAll('.siswa-item-label').forEach(el => {
            const txt = el.getAttribute('data-text') || '';
            el.style.display = txt.includes(q) ? '' : 'none';
        });
    }
</script>
@endpush
