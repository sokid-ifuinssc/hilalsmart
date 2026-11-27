@extends('layouts.app')

@section('title', 'Pembatasan Ujian Siswa')
@section('page-title', 'Pembatasan Ujian Siswa')
@section('page-subtitle', 'Kendala Administrasi & Izin Mengikuti Ujian')

@section('content')
    <div class="card card-accent mb-3">
        {{-- Tab Status Cepat --}}
        <div class="tabs" role="tablist">
            <a href="{{ route('admin.pembatasan-ujian.index', array_filter(['q' => request('q'), 'kelas' => request('kelas')])) }}"
               class="{{ $statusTerpilih === 'semua' ? 'active' : '' }}">
                <i class="ri-group-line"></i> Semua Siswa
                <span class="cnt">{{ $stat['total'] }}</span>
            </a>
            <a href="{{ route('admin.pembatasan-ujian.index', array_filter(['status' => 'diizinkan', 'q' => request('q'), 'kelas' => request('kelas')])) }}"
               class="{{ $statusTerpilih === 'diizinkan' ? 'active' : '' }}">
                <i class="ri-checkbox-circle-line"></i> Diizinkan
                <span class="cnt">{{ $stat['diizinkan'] }}</span>
            </a>
            <a href="{{ route('admin.pembatasan-ujian.index', array_filter(['status' => 'dibatasi', 'q' => request('q'), 'kelas' => request('kelas')])) }}"
               class="{{ $statusTerpilih === 'dibatasi' ? 'active' : '' }}">
                <i class="ri-forbid-line"></i> Dibatasi
                <span class="cnt">{{ $stat['dibatasi'] }}</span>
            </a>
        </div>

        <div class="card-header">
            <form method="GET" action="{{ route('admin.pembatasan-ujian.index') }}" class="filters">
                @if($statusTerpilih !== 'semua')
                    <input type="hidden" name="status" value="{{ $statusTerpilih }}">
                @endif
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
                @if(request()->hasAny(['q', 'kelas', 'status']))
                    <a href="{{ route('admin.pembatasan-ujian.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>

            <div class="actions text-xs text-muted">
                <i class="ri-information-line text-blue"></i> Filter kelas / cari nama siswa lalu klik <strong>Batasi</strong> atau <strong>Izinkan</strong> langsung di kolom aksi.
            </div>
        </div>

        {{-- Bar Aksi Massal untuk Siswa Tercentang --}}
        <form id="bulkForm" action="{{ route('admin.pembatasan-ujian.bulk') }}" method="POST">
            @csrf
            <div id="bulkBar" class="alert alert-info hidden" style="margin: .85rem 1.25rem 0; align-items: center; flex-wrap: wrap;">
                <i class="ri-checkbox-multiple-line"></i>
                <div><strong data-count>0</strong> siswa dipilih</div>
                <input type="text" name="alasan" class="form-control" placeholder="Alasan pembatasan (opsional)…" style="max-width: 300px; min-height: 34px; padding: .25rem .6rem; font-size: .82rem;">
                <div class="actions ml-auto">
                    <button type="submit" name="aksi" value="batasi" class="btn btn-danger btn-sm" onclick="return confirm('Batasi seluruh siswa yang dipilih dari ujian?')">
                        <i class="ri-forbid-line"></i> Batasi Terpilih
                    </button>
                    <button type="submit" name="aksi" value="izinkan" class="btn btn-green btn-sm" onclick="return confirm('Izinkan kembali seluruh siswa yang dipilih untuk mengikuti ujian?')">
                        <i class="ri-check-line"></i> Izinkan Terpilih
                    </button>
                </div>
            </div>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th class="sel"><input type="checkbox" data-check-all=".row-check" aria-label="Pilih semua siswa"></th>
                        <th style="width: 40px;">No</th>
                        <th>Siswa</th>
                        <th>Kelas</th>
                        <th>Status Izin Ujian &amp; Keterangan</th>
                        <th class="text-right">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($siswaList as $idx => $s)
                        @php
                            $punyaAturanKhusus = $s->pembatasanUjian->isNotEmpty();
                            $isDibatasi = ! $s->izin_ujian || $punyaAturanKhusus;
                        @endphp
                        <tr>
                            <td class="sel">
                                <input type="checkbox" class="row-check" name="user_ids[]" value="{{ $s->id }}" form="bulkForm" aria-label="Pilih {{ $s->name }}">
                            </td>
                            <td class="text-muted">{{ $siswaList->firstItem() + $idx }}</td>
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
                                @if(! $isDibatasi)
                                    <span class="badge badge-green"><span class="dot"></span> Diizinkan</span>
                                @else
                                    @if(! $s->izin_ujian)
                                        <div>
                                            <span class="badge badge-red"><span class="dot"></span> Dibatasi</span>
                                            <span class="text-xs text-muted">{{ $s->alasan_blokir_ujian ?: 'Belum selesai administrasi ujian.' }}</span>
                                        </div>
                                    @endif

                                    @if($punyaAturanKhusus)
                                        <div class="flex gap-1 wrap mt-1">
                                            @foreach($s->pembatasanUjian as $pu)
                                                <div style="background: var(--red-50); border: 1px solid #f1c9c9; border-radius: 6px; padding: 3px 8px; font-size: .75rem;">
                                                    <div class="fw-700 text-red flex items-center justify-between gap-2">
                                                        <span>
                                                            @if($pu->jenis_ujian) [{{ $pu->jenis_ujian }}] @endif
                                                            {{ $pu->mapel?->nama ?? 'Semua Mapel' }}
                                                            @if($pu->tanggal_mulai || $pu->tanggal_selesai)
                                                                ({{ $pu->tanggal_mulai?->format('d/m') ?? '…' }}–{{ $pu->tanggal_selesai?->format('d/m') ?? '…' }})
                                                            @endif
                                                        </span>
                                                        <form action="{{ route('admin.pembatasan-ujian.destroy', $pu) }}" method="POST" style="display:inline;" onsubmit="return confirm('Hapus aturan khusus ini?')">
                                                            @csrf @method('DELETE')
                                                            <button class="btn-icon danger" style="width: 18px; height: 18px; font-size: .7rem;" title="Hapus aturan ini"><i class="ri-close-line"></i></button>
                                                        </form>
                                                    </div>
                                                    <div class="text-muted text-xs">{{ $pu->alasan }}</div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                @endif
                            </td>
                            <td class="text-right" style="white-space: nowrap;">
                                <div class="actions">
                                    @if($isDibatasi)
                                        <form action="{{ route('admin.pembatasan-ujian.set-status', $s) }}" method="POST">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="izin" value="1">
                                            <button class="btn btn-green btn-sm" title="Izinkan siswa mengikuti semua ujian">
                                                <i class="ri-check-line"></i> Izinkan
                                            </button>
                                        </form>
                                    @else
                                        <form action="{{ route('admin.pembatasan-ujian.set-status', $s) }}" method="POST">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="izin" value="0">
                                            <button class="btn btn-danger btn-sm" title="Batasi siswa agar tidak bisa memulai ujian">
                                                <i class="ri-forbid-line"></i> Batasi
                                            </button>
                                        </form>
                                    @endif
                                    <button type="button" class="btn-icon" title="Atur pembatasan khusus (mapel / jenis / tanggal / alasan)"
                                        onclick='bukaModalAturanKhusus({{ $s->id }}, @json($s->name . " (" . $s->username . ")"))'>
                                        <i class="ri-sliders-line"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty">
                                <i class="ri-user-search-line" style="font-size: 2rem; display: block; margin-bottom: .4rem;"></i>
                                Tidak ada siswa yang sesuai dengan filter kelas/pencarian ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $siswaList->links() }}
    </div>

    {{-- Modal Aturan Pembatasan Khusus untuk 1 Siswa Terpilih --}}
    <dialog class="modal" id="modalAturanKhusus">
        <form action="{{ route('admin.pembatasan-ujian.store') }}" method="POST">
            @csrf
            <input type="hidden" name="user_ids[]" id="khususUserId">
            <div class="modal-header">
                <h3><i class="ri-sliders-line"></i> Pembatasan Khusus Siswa</h3>
                <button type="button" class="btn-icon" onclick="this.closest('dialog').close()" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info mb-3">
                    <i class="ri-user-line"></i>
                    <div>Siswa: <strong id="khususNamaSiswa">-</strong></div>
                </div>

                <div class="grid grid-2" style="gap: .75rem;">
                    <div class="form-group">
                        <label class="form-label" for="jenis_ujian">Jenis Ujian (Opsional)</label>
                        <select id="jenis_ujian" name="jenis_ujian" class="form-select">
                            <option value="">Semua Jenis (PTS, PAS, dll.)</option>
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
                        <label class="form-label" for="tanggal_mulai">Tanggal Mulai (Opsional)</label>
                        <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="tanggal_selesai">Tanggal Berakhir (Opsional)</label>
                        <input type="date" id="tanggal_selesai" name="tanggal_selesai" class="form-control">
                    </div>
                </div>

                <div class="form-group mb-0">
                    <label class="form-label" for="alasan">Alasan Pembatasan <span class="req">*</span></label>
                    <textarea id="alasan" name="alasan" class="form-control" rows="2" required>Belum menyelesaikan administrasi ujian. Silakan hubungi bagian Keuangan / TU.</textarea>
                    <div class="form-hint">Pesan ini tampil ke siswa saat mencoba membuka ujian.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button type="submit" class="btn btn-danger"><i class="ri-forbid-line"></i> Terapkan Aturan</button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
<script>
    /**
     * Nama Fungsi: bukaModalAturanKhusus
     * Algoritma: Mengisi ID & nama siswa pada modal aturan pembatasan khusus lalu menampilkannya.
     */
    function bukaModalAturanKhusus(userId, labelSiswa) {
        document.getElementById('khususUserId').value = userId;
        document.getElementById('khususNamaSiswa').textContent = labelSiswa;
        openModal('modalAturanKhusus');
    }
</script>
@endpush
