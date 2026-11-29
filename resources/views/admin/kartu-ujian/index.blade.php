@extends('layouts.app')

@section('title', 'Cetak Kartu Ujian Siswa')
@section('page-title', 'Cetak Kartu Peserta Ujian')
@section('page-subtitle', $paket ? $paket->nama : 'Kartu Ujian CBT')

@push('styles')
    @include('partials.kartu-ujian-styles')
@endpush

@section('content')
    @if($paketList->isEmpty())
        <div class="card card-accent no-print">
            <div class="card-body">
                <div class="empty-state" style="padding: 2.5rem 1rem;">
                    <i class="ri-id-card-line" style="font-size: 3rem; color: var(--blue-600);"></i>
                    <h3 class="mt-2 mb-1">Belum Ada Paket Ujian</h3>
                    <p class="text-sm text-muted" style="max-width: 520px; margin: 0 auto 1.25rem;">
                        Kartu peserta dicetak per <strong>paket ujian</strong> (misal PTS, PAS). Buat paket, lalu pilih mapel yang diujikan beserta jadwalnya.
                    </p>
                    <a href="{{ route('admin.paket-ujian.index') }}" class="btn btn-primary"><i class="ri-add-line"></i> Kelola Paket Ujian</a>
                </div>
            </div>
        </div>
    @else
        <div class="card card-accent mb-3 no-print">
            <div class="tabs" role="tablist">
                @foreach($paketList as $p)
                    <a href="{{ route('admin.kartu-ujian.index', ['paket_id' => $p->id]) }}" class="{{ $paket->id === $p->id ? 'active' : '' }}">
                        <i class="ri-id-card-line"></i> Kartu {{ $p->nama }}
                        <span class="cnt">{{ $p->ujian_count }} mapel</span>
                    </a>
                @endforeach
            </div>

            <div class="card-header">
                <form method="GET" action="{{ route('admin.kartu-ujian.index') }}" class="filters">
                    <input type="hidden" name="paket_id" value="{{ $paket->id }}">
                    <div class="search">
                        <i class="ri-search-line"></i>
                        <input type="search" name="q" class="form-control" placeholder="Cari nama / NISN / username…" value="{{ request('q') }}">
                    </div>
                    <select name="kelas_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua kelas peserta</option>
                        @foreach($kelasList as $k)
                            <option value="{{ $k->id }}" @selected((string) request('kelas_id') === (string) $k->id)>
                                {{ $k->nama }}{{ $k->jurusan ? ' (' . $k->jurusan->kode . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <select name="ruang_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua ruang</option>
                        @foreach($ruangList as $r)
                            <option value="{{ $r->id }}" @selected((string) request('ruang_id') === (string) $r->id)>{{ $r->nama }}</option>
                        @endforeach
                    </select>
                    <label class="check text-xs" title="Tampilkan siswa dari seluruh kelas meskipun belum ditautkan ke ujian">
                        <input type="checkbox" name="semua_kelas" value="1" @checked(request()->boolean('semua_kelas')) onchange="this.form.submit()">
                        <span>Semua kelas</span>
                    </label>
                    <button class="btn btn-soft btn-sm"><i class="ri-filter-3-line"></i> Filter</button>
                    @if(request()->hasAny(['q', 'kelas_id', 'ruang_id', 'semua_kelas', 'user_id']))
                        <a href="{{ route('admin.kartu-ujian.index', ['paket_id' => $paket->id]) }}" class="btn btn-ghost btn-sm">Reset</a>
                    @endif
                </form>

                <div class="actions">
                    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()" @disabled($siswaList->isEmpty())>
                        <i class="ri-printer-line"></i> Cetak Kartu ({{ $siswaList->count() }})
                    </button>
                </div>
            </div>

            <div class="card-toolbar">
                <div class="text-xs text-muted">Aksi cepat paket <strong>{{ $paket->nama }}</strong></div>
                <div class="actions">
                    <a href="{{ route('admin.paket-ujian.cetak-jadwal', ['paket' => $paket, 'kelas_id' => request('kelas_id')]) }}" class="btn btn-outline btn-sm" target="_blank">
                        <i class="ri-calendar-event-line"></i> Cetak Jadwal {{ $paket->nama }}
                    </a>
                    <a href="{{ route('admin.paket-ujian.show', $paket) }}" class="btn btn-soft btn-sm">
                        <i class="ri-time-line"></i> Atur Mapel &amp; Jadwal
                    </a>
                    <button type="button" class="btn btn-yellow btn-sm" onclick="openModal('modalGenPassword')">
                        <i class="ri-key-2-line"></i> Buat Password Otomatis
                    </button>
                </div>
            </div>

            <div class="card-body" style="padding-top: .75rem; padding-bottom: .75rem; background: var(--gray-50); border-top: 1px solid var(--gray-100);">
                @php $cfgKartu = \App\Models\PengaturanSekolah::semua(); @endphp
                <div class="flex items-center justify-between wrap gap-2 text-xs text-muted">
                    <div>
                        <i class="ri-information-line text-blue"></i>
                        <strong>{{ $siswaList->count() }}</strong> kartu —
                        <span class="badge badge-blue">TP {{ $cfgKartu['tahun_ajaran'] }} &middot; Semester {{ $cfgKartu['semester'] }}</span>
                        TTD: <strong>{{ \App\Models\PengaturanSekolah::labelPanitiaUjian($paket->jenis, $cfgKartu['semester'], $cfgKartu['tahun_ajaran'], $paket->nama) }}</strong> &mdash; {{ $cfgKartu['nama_panitia'] }}.
                        Username &amp; password dibuat Admin/Superadmin dan tidak dapat diubah siswa.
                    </div>
                    <div>
                        <a href="{{ route('admin.pengaturan.index') }}" class="text-blue fw-600"><i class="ri-settings-3-line"></i> Atur Tahun / Semester / Panitia</a> ·
                        <a href="{{ route('admin.ruang-ujian.index', ['paket_id' => $paket->id]) }}" class="text-blue fw-600"><i class="ri-building-line"></i> Ruang</a> ·
                        <a href="{{ route('admin.pengguna.index', ['role' => 'siswa']) }}" class="text-blue fw-600"><i class="ri-user-settings-line"></i> Akun Siswa</a>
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
                        <p class="text-sm text-muted">Pastikan kelas tujuan mapel dalam paket memiliki siswa aktif, atau centang <strong>Semua kelas</strong>.</p>
                    </div>
                </div>
            </div>
        @else
            @foreach($siswaList->chunk(8) as $chunk)
                <div class="exam-cards-page">
                    <div class="exam-cards-grid">
                        @foreach($chunk as $siswa)
                            @include('partials.kartu-ujian-item', [
                                'siswa' => $siswa,
                                'paket' => $paket,
                                'ruangSiswa' => $ruangSiswa,
                            ])
                        @endforeach
                    </div>
                </div>
            @endforeach
        @endif

        <dialog class="modal" id="modalGenPassword">
            <form action="{{ route('admin.pengguna.generate-password') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h3><i class="ri-key-2-line"></i> Reset Password Siswa Otomatis (6 Digit Angka)</h3>
                    <button type="button" class="btn-icon" onclick="this.closest('dialog').close()" aria-label="Tutup">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info mb-3">
                        <i class="ri-shield-keyhole-line"></i>
                        <div class="text-xs">Membuat <strong>password acak 6 digit angka</strong> (contoh: <code>482915</code>, <code>739104</code>) yang berbeda untuk tiap siswa sekaligus. Password baru langsung tampil pada kartu {{ $paket->nama }}.</div>
                    </div>
                    <div class="form-group {{ ($eskulList ?? collect())->isNotEmpty() ? '' : 'mb-0' }}">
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
                    @if(($eskulList ?? collect())->isNotEmpty())
                        <div class="form-group mb-0">
                            <label class="form-label" for="gen_eskul_id">Filter Eskul (Opsional)</label>
                            <select id="gen_eskul_id" name="eskul_id" class="form-select">
                                <option value="">Semua Eskul / Tidak difilter</option>
                                @foreach($eskulList as $es)
                                    <option value="{{ $es->id }}">{{ $es->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="ri-key-2-line"></i> Reset Acak Sekarang</button>
                </div>
            </form>
        </dialog>
    @endif
@endsection
