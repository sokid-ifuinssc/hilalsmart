@extends('layouts.app')

@section('title', 'Cetak Kartu Ujian Siswa')
@section('page-title', 'Cetak Kartu Peserta Ujian')
@section('page-subtitle', $jenisTerpilih ? (\App\Models\Ujian::JENIS[$jenisTerpilih] ?? $jenisTerpilih) . " ({$jenisTerpilih})" : 'Kartu Ujian CBT')

@push('styles')
    @include('partials.kartu-ujian-styles')
@endpush

@section('content')
    @if(empty($jenisTersedia))
        <div class="card card-accent no-print">
            <div class="card-body">
                <div class="empty-state" style="padding: 2.5rem 1rem;">
                    <i class="ri-id-card-line" style="font-size: 3rem; color: var(--blue-600);"></i>
                    <h3 class="mt-2 mb-1">Belum Ada Jadwal Ujian yang Dibuat</h3>
                    <p class="text-sm text-muted" style="max-width: 520px; margin: 0 auto 1.25rem;">
                        Kartu peserta ujian hanya dapat dicetak apabila sudah ada jadwal ujian yang dibuat (misal <strong>PTS</strong>, <strong>PAS</strong>, <strong>PAT</strong>, atau <strong>Ulangan Harian</strong>). Silakan buat jadwal ujian terlebih dahulu.
                    </p>
                    <a href="{{ route('ujian.create') }}" class="btn btn-primary"><i class="ri-add-line"></i> Buat Jadwal Ujian Sekarang</a>
                </div>
            </div>
        </div>
    @else
        <div class="card card-accent mb-3 no-print">
            {{-- Tab Jenis Ujian yang Tersedia --}}
            <div class="tabs" role="tablist">
                @foreach($jenisTersedia as $kode => $info)
                    <a href="{{ route('admin.kartu-ujian.index', array_filter(['jenis' => $kode, 'kelas_id' => request('kelas_id')])) }}"
                       class="{{ $jenisTerpilih === $kode ? 'active' : '' }}">
                        <i class="ri-id-card-line"></i>
                        Kartu {{ $kode }} — {{ $info['label'] }}
                        <span class="cnt">{{ $info['jumlah_ujian'] }} mapel</span>
                    </a>
                @endforeach
            </div>

            <div class="card-header">
                <form method="GET" action="{{ route('admin.kartu-ujian.index') }}" class="filters">
                    <input type="hidden" name="jenis" value="{{ $jenisTerpilih }}">
                    <div class="search">
                        <i class="ri-search-line"></i>
                        <input type="search" name="q" class="form-control" placeholder="Cari nama / NIS siswa…" value="{{ request('q') }}">
                    </div>

                    <select name="kelas_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua kelas peserta {{ $jenisTerpilih }}</option>
                        @foreach($kelasList as $k)
                            <option value="{{ $k->id }}" @selected((string) request('kelas_id') === (string) $k->id)>
                                {{ $k->nama }}{{ $k->jurusan ? ' (' . $k->jurusan->kode . ')' : '' }}
                            </option>
                        @endforeach
                    </select>

                    <select name="ujian_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Mapel {{ $jenisTerpilih }} ({{ $ujianPadaJenis->count() }} ujian)</option>
                        @foreach($ujianPadaJenis as $u)
                            <option value="{{ $u->id }}" @selected((int) $ujianIdTerpilih === (int) $u->id)>
                                {{ $u->mapel?->nama ?? $u->judul }} — {{ $u->judul }}
                            </option>
                        @endforeach
                    </select>

                    <label class="check text-xs" title="Tampilkan siswa dari seluruh kelas meskipun belum ditautkan ke ujian ini">
                        <input type="checkbox" name="semua_kelas" value="1" @checked(request()->boolean('semua_kelas')) onchange="this.form.submit()">
                        <span>Semua kelas</span>
                    </label>

                    <button class="btn btn-soft btn-sm"><i class="ri-filter-3-line"></i> Filter</button>
                    @if(request()->hasAny(['q', 'kelas_id', 'ujian_id', 'user_id', 'semua_kelas']))
                        <a href="{{ route('admin.kartu-ujian.index', ['jenis' => $jenisTerpilih]) }}" class="btn btn-ghost btn-sm">Reset</a>
                    @endif
                </form>

                <div class="actions">
                    <a href="{{ route('ujian.cetak-jadwal', ['jenis' => $jenisTerpilih, 'kelas' => request('kelas_id')]) }}" class="btn btn-outline btn-sm" target="_blank">
                        <i class="ri-calendar-event-line"></i> Cetak Jadwal {{ $jenisTerpilih }}
                    </a>
                    <a href="{{ route('ujian.jadwal-serempak', ['jenis' => $jenisTerpilih]) }}" class="btn btn-soft btn-sm">
                        <i class="ri-time-line"></i> Atur Jadwal Serempak
                    </a>
                    <button type="button" class="btn btn-yellow btn-sm" onclick="openModal('modalGenPassword')">
                        <i class="ri-key-2-line"></i> Generate Password Unik ({{ $jenisTerpilih }})
                    </button>
                    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()" @disabled($siswaList->isEmpty())>
                        <i class="ri-printer-line"></i> Cetak Kartu {{ $jenisTerpilih }} ({{ $siswaList->count() }})
                    </button>
                </div>
            </div>

            <div class="card-body" style="padding-top: .75rem; padding-bottom: .75rem; background: var(--gray-50); border-top: 1px solid var(--gray-100);">
                <div class="flex items-center justify-between wrap gap-2 text-xs text-muted">
                    <div>
                        <i class="ri-information-line text-blue"></i>
                        Menampilkan <strong>{{ $siswaList->count() }}</strong> kartu peserta untuk pelaksanaan <strong>{{ \App\Models\Ujian::JENIS[$jenisTerpilih] ?? $jenisTerpilih }} ({{ $jenisTerpilih }})</strong>.
                        Username &amp; password tiap siswa dibuat oleh Admin/Superadmin dan tidak dapat diubah oleh siswa.
                    </div>
                    <div>
                        <a href="{{ route('admin.pengguna.index', ['role' => 'siswa']) }}" class="text-blue fw-600"><i class="ri-user-settings-line"></i> Kelola Akun &amp; Kredensial Siswa</a>
                    </div>
                </div>
            </div>
        </div>

        @if($siswaList->isEmpty())
            <div class="card card-accent no-print">
                <div class="card-body">
                    <div class="empty-state">
                        <i class="ri-user-search-line"></i>
                        <div class="fw-700">Tidak ada peserta siswa pada filter ini</div>
                        <p class="text-sm text-muted">Pastikan kelas tujuan pada ujian {{ $jenisTerpilih }} memiliki siswa aktif, atau centang opsi <strong>Semua kelas</strong> di atas.</p>
                    </div>
                </div>
            </div>
        @else
            <div class="exam-cards-grid">
                @foreach($siswaList as $siswa)
                    @include('partials.kartu-ujian-item', [
                        'siswa' => $siswa,
                        'daftarUjian' => $ujianAktif,
                        'jenisTerpilih' => $jenisTerpilih,
                    ])
                @endforeach
            </div>
        @endif

        {{-- Modal Generate Password Unik Serempak --}}
        <dialog class="modal" id="modalGenPassword">
            <form action="{{ route('admin.pengguna.generate-password') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h3><i class="ri-key-2-line"></i> Generate Password Unik Siswa ({{ $jenisTerpilih }})</h3>
                    <button type="button" class="btn-icon" onclick="this.closest('dialog').close()" aria-label="Tutup">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info mb-3">
                        <i class="ri-shield-keyhole-line"></i>
                        <div class="text-xs">
                            Fitur ini membuat <strong>password baru yang berbeda-beda (unik)</strong> untuk setiap siswa secara serempak. Password baru langsung tampil pada Kartu Ujian {{ $jenisTerpilih }}.
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="gen_kelas_id">Target Kelas Siswa</label>
                        <select id="gen_kelas_id" name="kelas_id" class="form-select">
                            <option value="">Seluruh Kelas (Semua Siswa)</option>
                            @foreach($kelasList as $k)
                                <option value="{{ $k->id }}" @selected((string) request('kelas_id') === (string) $k->id)>
                                    Kelas {{ $k->nama }}{{ $k->jurusan ? ' (' . $k->jurusan->kode . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Format Password</label>
                        <div class="seg">
                            <label><input type="radio" name="mode" value="unik" checked><span>Unik Acak per Siswa (Direkomendasikan)</span></label>
                            <label><input type="radio" name="mode" value="username"><span>Samakan dengan NIS</span></label>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label class="form-label" for="gen_prefix">Prefix Kode Ujian (Opsional)</label>
                        <input type="text" id="gen_prefix" name="prefix" class="form-control mono" value="{{ $jenisTerpilih }}" maxlength="10" placeholder="Contoh: PTS, PAS, CBT">
                        <div class="form-hint">Contoh hasil dengan prefix <code>{{ $jenisTerpilih }}</code>: <code>{{ $jenisTerpilih }}-7K4M9P</code>, <code>{{ $jenisTerpilih }}-3R8W2N</code> (berbeda untuk setiap siswa). Kosongkan jika hanya ingin 6 karakter acak.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="ri-sparkling-line"></i> Generate Password Sekarang</button>
                </div>
            </form>
        </dialog>
    @endif
@endsection

