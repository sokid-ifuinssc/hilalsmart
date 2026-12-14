@extends('layouts.app')

@section('title', 'Kelola Ujian')
@section('page-title', 'Kelola Ujian')
@section('page-subtitle', $mode === 'jadwal' ? 'Pengaturan Jadwal & Aktivasi Ujian' : 'Daftar Ujian, Soal, Jadwal & Hasil')

@php
    $currentUser = auth()->user();
    $qBase = request()->except(['page']);
    $linkTabJenis = fn (?string $j) => route('ujian.index', array_filter(array_merge($qBase, ['jenis' => $j])));
    $linkMode = fn (string $m) => route('ujian.index', array_filter(array_merge($qBase, ['mode' => $m === 'daftar' ? null : $m])));
@endphp

@section('content')
    <div class="card card-accent">
        {{-- Tab Jenis Ujian --}}
        <div class="tabs" role="tablist">
            <a href="{{ $linkTabJenis(null) }}" class="{{ ! request('jenis') ? 'active' : '' }}">
                <i class="ri-file-list-3-line"></i> Semua
                <span class="cnt">{{ $totalSemua }}</span>
            </a>
            @foreach(\App\Models\Ujian::JENIS as $k => $lbl)
                @php $cnt = $jenisCounts[$k] ?? 0; @endphp
                @if($cnt > 0 || request('jenis') === $k || in_array($k, ['UH', 'PTS', 'PAS', 'PAT'], true))
                    <a href="{{ $linkTabJenis($k) }}" class="{{ request('jenis') === $k ? 'active' : '' }}">
                        {{ $k }} <span class="cnt">{{ $cnt }}</span>
                    </a>
                @endif
            @endforeach
        </div>

        <div class="card-header">
            <form method="GET" action="{{ route('ujian.index') }}" class="filters">
                @if($mode === 'jadwal')
                    <input type="hidden" name="mode" value="jadwal">
                @endif
                @if(request('jenis'))
                    <input type="hidden" name="jenis" value="{{ request('jenis') }}">
                @endif

                <div class="search">
                    <i class="ri-search-line"></i>
                    <input type="search" name="q" class="form-control" placeholder="Cari judul / kode ujian…" value="{{ request('q') }}">
                </div>
                <select name="kelas" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua kelas</option>
                    @foreach($kelasList as $k)
                        <option value="{{ $k->id }}" @selected((string) request('kelas') === (string) $k->id)>
                            {{ $k->nama }}{{ $k->jurusan ? ' (' . $k->jurusan->kode . ')' : '' }}
                        </option>
                    @endforeach
                </select>
                <select name="mapel" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua mapel</option>
                    @foreach($mapelList as $m)
                        <option value="{{ $m->id }}" @selected((string) request('mapel') === (string) $m->id)>{{ $m->nama }}</option>
                    @endforeach
                </select>
                @if($paketList->isNotEmpty())
                    <select name="paket" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua paket</option>
                        @foreach($paketList as $p)
                            <option value="{{ $p->id }}" @selected((string) request('paket') === (string) $p->id)>{{ $p->nama }}</option>
                        @endforeach
                    </select>
                @endif
                <select name="status" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    <option value="berlangsung" @selected(request('status') === 'berlangsung')>Berlangsung</option>
                    <option value="belum" @selected(request('status') === 'belum')>Akan datang</option>
                    <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
                <button class="btn btn-soft btn-sm"><i class="ri-filter-3-line"></i> Filter</button>
                @if(request()->hasAny(['q', 'kelas', 'mapel', 'jenis', 'status', 'paket']))
                    <a href="{{ route('ujian.index', $mode === 'jadwal' ? ['mode' => 'jadwal'] : []) }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>

            <div class="actions">
                <a href="{{ route('ujian.create', array_filter(['paket' => request('paket'), 'mapel' => request('mapel'), 'jenis' => request('jenis')])) }}" class="btn btn-primary btn-sm">
                    <i class="ri-add-line"></i> Buat Ujian
                </a>
            </div>
        </div>

        <div class="card-toolbar">
            <div class="seg" role="group" aria-label="Mode tampilan">
                <a href="{{ $linkMode('daftar') }}" class="btn btn-sm {{ $mode === 'daftar' ? 'btn-primary' : 'btn-ghost' }}" style="min-height:30px;">
                    <i class="ri-list-check"></i> Daftar Lengkap
                </a>
                <a href="{{ route('ujian.index', array_filter(array_merge($qBase, ['mode' => 'jadwal']))) }}" class="btn btn-sm {{ $mode === 'jadwal' ? 'btn-primary' : 'btn-ghost' }}" style="min-height:30px;">
                    <i class="ri-calendar-event-line"></i> Pengaturan Jadwal
                </a>
            </div>

            <div class="actions">
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.paket-ujian.index') }}" class="btn btn-soft btn-sm">
                        <i class="ri-stack-line"></i> Paket Ujian
                    </a>
                    <a href="{{ route('admin.cetak-jadwal.index', array_filter(['paket_id' => request('paket'), 'jenis' => request('jenis'), 'kelas_id' => request('kelas')])) }}" target="_blank" class="btn btn-outline btn-sm">
                        <i class="ri-calendar-event-line"></i> Cetak Jadwal
                    </a>
                    <a href="{{ route('admin.kartu-ujian.index') }}" class="btn btn-yellow btn-sm">
                        <i class="ri-id-card-line"></i> Kartu Ujian
                    </a>
                @endif
                <button type="button" class="btn btn-green btn-sm" onclick="kirimStatusSemuaUjian('aktifkan_semua')" title="Aktifkan seluruh ujian pada filter saat ini">
                    <i class="ri-play-circle-line"></i> Aktifkan Semua
                </button>
                <button type="button" class="btn btn-yellow btn-sm" onclick="kirimStatusSemuaUjian('nonaktifkan_semua')" title="Nonaktifkan seluruh ujian pada filter saat ini">
                    <i class="ri-pause-circle-line"></i> Nonaktifkan Semua
                </button>
            </div>
        </div>

        @unless($currentUser->isAdmin())
            <div class="card-body" style="padding-top: .65rem; padding-bottom: .65rem; background: #eff6ff; border-bottom: 1px solid var(--gray-200);">
                <div class="text-xs" style="color: #1e3a8a;">
                    <i class="ri-shield-user-line"></i>
                    Ujian resmi dari Admin/Panitia (seperti <strong>PTS, PAS, PAT, dan Paket Ujian</strong>) otomatis tampil di sini sesuai mapel Anda. Pada ujian tersebut Anda tinggal klik <strong>Kelola Soal</strong>, <strong>Pratinjau</strong>, atau <strong>Hasil</strong> (jadwal &amp; pengaturannya dikelola Panitia).
                </div>
            </div>
        @endunless

        @if($mode === 'jadwal')
            {{-- MODE PENGATURAN JADWAL --}}
            <div class="card-body" style="padding-top: .65rem; padding-bottom: .65rem; background: var(--gray-50); border-bottom: 1px solid var(--gray-200);">
                <div class="text-xs text-muted">
                    <i class="ri-information-line text-blue"></i>
                    Centang kotak kiri untuk langsung <strong>Aktifkan / Nonaktifkan Terpilih</strong>, klik ikon jeda/putar di kolom <strong>Aksi</strong> untuk 1 mapel, atau ubah waktu/durasi/status aktif lalu klik ikon <strong>simpan</strong> (disket) pada baris untuk menyimpan 1 mapel, atau <strong>Simpan Semua Jadwal</strong>. Ikon pensil tetap untuk Edit Lengkap.
                </div>
            </div>

            @if($ujian->isEmpty())
                <div class="card-body">
                    <div class="empty-state">
                        <i class="ri-calendar-line"></i>
                        <div class="fw-700">Belum ada ujian yang cocok dengan filter</div>
                        <p class="text-sm text-muted">Buat ujian baru terlebih dahulu atau ubah filter di atas.</p>
                        <a href="{{ route('ujian.create', array_filter(['paket' => request('paket'), 'mapel' => request('mapel'), 'jenis' => request('jenis')])) }}" class="btn btn-primary btn-sm mt-2">
                            <i class="ri-add-line"></i> Buat Ujian Baru
                        </a>
                    </div>
                </div>
            @else
                @php $jumlahBisaDiatur = $ujian->filter(fn ($item) => $item->bolehDiaturOleh($currentUser))->count(); @endphp
                <div id="bulkBar" class="alert alert-info hidden" style="margin: 1rem 1.25rem 0; flex-wrap: wrap; gap: .5rem;">
                    <i class="ri-checkbox-multiple-line"></i>
                    <div><strong data-count>0</strong> mapel ujian dipilih.</div>
                    <div class="flex items-center gap-1 ml-auto wrap">
                        <button type="button" class="btn btn-green btn-sm" onclick="kirimStatusUjianTerpilih('aktifkan_terpilih')"><i class="ri-play-circle-line"></i> Aktifkan Terpilih</button>
                        <button type="button" class="btn btn-yellow btn-sm" onclick="kirimStatusUjianTerpilih('nonaktifkan_terpilih')"><i class="ri-pause-circle-line"></i> Nonaktifkan Terpilih</button>
                    </div>
                </div>
                <form action="{{ route('ujian.jadwal-serempak.update') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="table-wrap">
                        <table class="table table-compact">
                            <thead>
                                <tr>
                                    <th class="sel"><input type="checkbox" data-check-all=".row-check" aria-label="Pilih semua mapel ujian"></th>
                                    <th style="width: 36px;">No</th>
                                    <th style="min-width: 210px;">Mata Pelajaran &amp; Judul Ujian</th>
                                    <th style="min-width: 110px; max-width: 190px;">Kelas Tujuan</th>
                                    <th style="width: 172px;">Waktu Mulai <span class="req">*</span></th>
                                    <th style="width: 172px;">Waktu Selesai <span class="req">*</span></th>
                                    <th style="width: 74px;">Durasi</th>
                                    <th style="width: 68px; text-align: center;">
                                        <label class="check" style="justify-content:center;gap:.3rem;font-weight:700;" title="Pilih aktif semua / nonaktif semua">
                                            <input type="checkbox" onclick="document.querySelectorAll('.jadwal-aktif-check').forEach(c=>c.checked=this.checked)"> Aktif
                                        </label>
                                    </th>
                                    <th class="text-right" style="width: 152px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach($ujian as $idx => $u)
                                @php $bisaAtur = $u->bolehDiaturOleh($currentUser); @endphp
                                <tr>
                                    <td class="sel">
                                        @if($bisaAtur)
                                            <input type="checkbox" class="row-check" value="{{ $u->id }}" aria-label="Pilih {{ $u->judul }}">
                                        @endif
                                    </td>
                                    <td class="text-muted">{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="flex items-center gap-1 wrap">
                                            <span class="badge badge-yellow">{{ $u->jenis }}</span>
                                            <span class="badge badge-blue mono">{{ $u->kode }}</span>
                                            @if($u->paket)
                                                <span class="badge">{{ $u->paket->nama }}</span>
                                            @endif
                                            @unless($bisaAtur)
                                                <span class="badge badge-blue"><i class="ri-shield-user-line"></i> Diatur Admin/Panitia</span>
                                            @endunless
                                        </div>
                                        <div class="fw-700 mt-1" style="color: var(--blue-700);">{{ $u->mapel?->nama ?? '-' }}</div>
                                        <div class="text-xs text-muted">{{ $u->judul }} &middot; {{ $u->soal_count }} soal</div>
                                    </td>
                                    <td>
                                        <div class="flex gap-1 wrap">
                                            @foreach($u->kelas as $k)
                                                <span class="badge badge-green" style="font-size: .7rem;">{{ $k->nama }}</span>
                                            @endforeach
                                            @if(\App\Models\Ujian::punyaTabelEskul())
                                                @foreach($u->eskul as $es)
                                                    <span class="badge badge-blue" style="font-size: .7rem;"><i class="ri-medal-line"></i> {{ $es->nama }}</span>
                                                @endforeach
                                            @endif
                                            @if(\App\Models\Ujian::punyaTabelUjianSiswa() && ($u->siswa_peserta_count ?? 0) > 0)
                                                <span class="badge badge-yellow" style="font-size: .7rem;">+{{ $u->siswa_peserta_count }} siswa</span>
                                            @endif
                                            @if($u->kelas->isEmpty() && (! \App\Models\Ujian::punyaTabelEskul() || $u->eskul->isEmpty()) && (! \App\Models\Ujian::punyaTabelUjianSiswa() || ($u->siswa_peserta_count ?? 0) === 0))
                                                <span class="text-xs text-red">Belum ada peserta</span>
                                            @endif
                                        </div>
                                    </td>
                                    @if($bisaAtur)
                                        <td>
                                            <input type="datetime-local"
                                                   name="jadwal[{{ $u->id }}][waktu_mulai]"
                                                   class="form-control"
                                                   style="width: 168px;"
                                                   value="{{ old('jadwal.' . $u->id . '.waktu_mulai', $u->waktu_mulai->format('Y-m-d\TH:i')) }}"
                                                   required>
                                        </td>
                                        <td>
                                            <input type="datetime-local"
                                                   name="jadwal[{{ $u->id }}][waktu_selesai]"
                                                   class="form-control"
                                                   style="width: 168px;"
                                                   value="{{ old('jadwal.' . $u->id . '.waktu_selesai', $u->waktu_selesai->format('Y-m-d\TH:i')) }}"
                                                   required>
                                        </td>
                                        <td>
                                            <input type="number"
                                                   name="jadwal[{{ $u->id }}][durasi]"
                                                   class="form-control"
                                                   style="width: 64px; text-align: center;"
                                                   value="{{ old('jadwal.' . $u->id . '.durasi', $u->durasi) }}"
                                                   min="1" max="600" required>
                                        </td>
                                        <td class="text-center">
                                            <label class="check" style="justify-content: center;">
                                                <input type="checkbox"
                                                       class="jadwal-aktif-check"
                                                       name="jadwal[{{ $u->id }}][is_active]"
                                                       value="1"
                                                       @checked(old('jadwal.' . $u->id . '.is_active', $u->is_active))>
                                            </label>
                                        </td>
                                        <td class="text-right">
                                            <div class="actions">
                                                <button type="button"
                                                        class="btn-icon {{ $u->is_active ? '' : 'ok' }}"
                                                        @if($u->is_active) style="color:#b45309;border-color:#fcd34d;background:#fffbeb;" @endif
                                                        data-toggle-url="{{ route('ujian.toggle', $u) }}"
                                                        onclick="toggleSatuUjian(this)"
                                                        title="{{ $u->is_active ? 'Nonaktifkan mapel ujian ini' : 'Aktifkan mapel ujian ini' }}">
                                                    <i class="{{ $u->is_active ? 'ri-pause-circle-line' : 'ri-play-circle-line' }}"></i>
                                                </button>
                                                <button type="button" class="btn-icon btn-simpan-satu" style="color:#15803d;border-color:#86efac;background:#f0fdf4;"
                                                        data-url="{{ route('ujian.jadwal-satu.update', $u) }}" onclick="simpanJadwalSatu(this)"
                                                        title="Simpan jadwal mapel ini saja"><i class="ri-save-3-line"></i></button>
                                                <a href="{{ route('ujian.preview', $u) }}" class="btn-icon" title="Pratinjau Soal"><i class="ri-eye-line"></i></a>
                                                <a href="{{ route('ujian.soal', $u) }}" class="btn-icon" title="Kelola Soal"><i class="ri-list-check-2"></i></a>
                                                <a href="{{ route('ujian.edit', $u) }}" class="btn-icon" title="Edit Lengkap"><i class="ri-edit-line"></i></a>
                                            </div>
                                        </td>
                                    @else
                                        <td>
                                            <div class="text-sm fw-600">{{ $u->waktu_mulai->translatedFormat('d M Y, H:i') }}</div>
                                            <div class="text-xs text-muted">Diatur Panitia</div>
                                        </td>
                                        <td>
                                            <div class="text-sm fw-600">{{ $u->waktu_selesai->translatedFormat('d M Y, H:i') }}</div>
                                        </td>
                                        <td><span class="text-sm fw-600">{{ $u->durasi }} mnt</span></td>
                                        <td class="text-center">
                                            <span class="badge {{ $u->is_active ? 'badge-green' : '' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                        </td>
                                        <td class="text-right">
                                            <div class="actions">
                                                <a href="{{ route('ujian.soal', $u) }}" class="btn btn-primary btn-sm" title="Kelola Soal"><i class="ri-list-check-2"></i> Soal</a>
                                                <a href="{{ route('ujian.preview', $u) }}" class="btn-icon" title="Pratinjau Soal"><i class="ri-eye-line"></i></a>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="card-footer flex items-center justify-between wrap gap-2" style="padding: 1rem 1.25rem; background: var(--gray-50); border-top: 1px solid var(--gray-200);">
                        <div class="text-sm text-muted">
                            @if($jumlahBisaDiatur > 0)
                                Menampilkan <strong>{{ $ujian->count() }}</strong> ujian (<strong>{{ $jumlahBisaDiatur }}</strong> dapat diatur jadwal &amp; aktivasinya).
                            @else
                                Jadwal seluruh ujian yang tampil diatur oleh Admin/Panitia.
                            @endif
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ $linkMode('daftar') }}" class="btn btn-outline">Kembali ke Daftar</a>
                            @if($jumlahBisaDiatur > 0)
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="ri-save-line"></i> Simpan Semua Jadwal
                                </button>
                            @endif
                        </div>
                    </div>
                </form>
            @endif
        @else
            {{-- MODE DAFTAR LENGKAP --}}
            <form id="bulkForm" action="{{ route('ujian.bulk-destroy') }}" method="POST" onsubmit="return confirm('Hapus ujian yang dipilih beserta seluruh hasilnya? (Soal di Bank Soal tetap aman)')">
                @csrf @method('DELETE')
                <div id="bulkBar" class="alert alert-info hidden" style="margin: 1rem 1.25rem 0; flex-wrap: wrap; gap: .5rem;">
                    <i class="ri-checkbox-multiple-line"></i>
                    <div><strong data-count>0</strong> ujian dipilih.</div>
                    <div class="flex items-center gap-1 ml-auto wrap">
                        <button type="button" class="btn btn-green btn-sm" onclick="kirimStatusUjianTerpilih('aktifkan_terpilih')"><i class="ri-play-circle-line"></i> Aktifkan Terpilih</button>
                        <button type="button" class="btn btn-yellow btn-sm" onclick="kirimStatusUjianTerpilih('nonaktifkan_terpilih')"><i class="ri-pause-circle-line"></i> Nonaktifkan Terpilih</button>
                        <button type="submit" class="btn btn-danger btn-sm"><i class="ri-delete-bin-line"></i> Hapus Terpilih</button>
                    </div>
                </div>
            </form>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th class="sel"><input type="checkbox" data-check-all=".row-check" aria-label="Pilih semua ujian"></th>
                            <th>Ujian</th>
                            <th>Kelas Tujuan</th>
                            <th>Jadwal &amp; Durasi</th>
                            <th class="num">Soal</th>
                            <th class="num">Peserta</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($ujian as $u)
                        @php $bisaAtur = $u->bolehDiaturOleh($currentUser); @endphp
                        <tr>
                            <td class="sel">
                                @if($bisaAtur)
                                    <input type="checkbox" class="row-check" name="ids[]" value="{{ $u->id }}" form="bulkForm" aria-label="Pilih {{ $u->judul }}">
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center gap-1 wrap">
                                    <span class="badge badge-blue mono">{{ $u->kode }}</span>
                                    <span class="badge badge-yellow">{{ $u->jenis }}</span>
                                    @if($u->paket)
                                        <span class="badge">{{ $u->paket->nama }}</span>
                                    @endif
                                    @unless($bisaAtur)
                                        <span class="badge badge-blue"><i class="ri-shield-user-line"></i> Diatur Admin/Panitia</span>
                                    @endunless
                                </div>
                                <div class="fw-700 mt-1">{{ $u->judul }}</div>
                                <div class="text-xs text-muted">{{ $u->mapel?->nama ?? '-' }} &middot; KKM {{ $u->kkm }}</div>
                            </td>
                            <td>
                                <div class="flex gap-1 wrap">
                                    @foreach($u->kelas as $k)
                                        <span class="badge badge-green" style="margin: 1px;">{{ $k->nama }}</span>
                                    @endforeach
                                    @if(\App\Models\Ujian::punyaTabelEskul())
                                        @foreach($u->eskul as $es)
                                            <span class="badge badge-blue" style="margin: 1px;"><i class="ri-medal-line"></i> {{ $es->nama }}</span>
                                        @endforeach
                                    @endif
                                    @if(\App\Models\Ujian::punyaTabelUjianSiswa() && ($u->siswa_peserta_count ?? 0) > 0)
                                        <span class="badge badge-yellow" style="margin: 1px;">+{{ $u->siswa_peserta_count }} siswa</span>
                                    @endif
                                    @if($u->kelas->isEmpty() && (! \App\Models\Ujian::punyaTabelEskul() || $u->eskul->isEmpty()) && (! \App\Models\Ujian::punyaTabelUjianSiswa() || ($u->siswa_peserta_count ?? 0) === 0))
                                        <span class="text-xs text-red">Belum dipilih</span>
                                    @endif
                                </div>
                            </td>
                            <td class="nowrap text-sm">
                                <div>{{ $u->waktu_mulai->translatedFormat('d M Y, H:i') }}</div>
                                <div class="text-xs text-muted">s.d. {{ $u->waktu_selesai->translatedFormat('d M Y, H:i') }} ({{ $u->durasi }} mnt)</div>
                            </td>
                            <td class="num">
                                <a href="{{ route('ujian.soal', $u) }}" class="badge {{ $u->soal_count > 0 ? 'badge-blue' : 'badge-red' }}">
                                    {{ $u->soal_count }} soal
                                </a>
                            </td>
                            <td class="num">
                                <a href="{{ route('ujian.hasil', $u) }}" class="badge badge-green">
                                    {{ $u->peserta_count }} ikut
                                </a>
                            </td>
                            <td>@include('partials.status-ujian', ['ujian' => $u])</td>
                            <td class="text-right">
                                <div class="actions">
                                    @if($bisaAtur)
                                        <form action="{{ route('ujian.toggle', $u) }}" method="POST">
                                            @csrf @method('PATCH')
                                            <button class="btn-icon {{ $u->is_active ? '' : 'ok' }}"
                                                    @if($u->is_active) style="color:#b45309;border-color:#fcd34d;background:#fffbeb;" @endif
                                                    title="{{ $u->is_active ? 'Nonaktifkan mapel ujian ini' : 'Aktifkan mapel ujian ini' }}">
                                                <i class="{{ $u->is_active ? 'ri-pause-circle-line' : 'ri-play-circle-line' }}"></i>
                                            </button>
                                        </form>
                                        <a href="{{ route('ujian.preview', $u) }}" class="btn-icon" title="Pratinjau Soal"><i class="ri-eye-line"></i></a>
                                        @if($currentUser->isAdmin() && $u->paket_ujian_id)
                                            <a href="{{ route('admin.kartu-ujian.index', ['paket_id' => $u->paket_ujian_id]) }}" class="btn-icon" title="Cetak Kartu Ujian Paket"><i class="ri-id-card-line"></i></a>
                                        @endif
                                        <a href="{{ route('ujian.soal', $u) }}" class="btn-icon" title="Kelola Soal Ujian"><i class="ri-list-check-2"></i></a>
                                        <a href="{{ route('ujian.hasil', $u) }}" class="btn-icon" title="Hasil & Koreksi"><i class="ri-bar-chart-box-line"></i></a>
                                        <a href="{{ route('ujian.edit', $u) }}" class="btn-icon" title="Edit Ujian"><i class="ri-edit-line"></i></a>
                                        <form action="{{ route('ujian.destroy', $u) }}" method="POST" onsubmit="return confirm('Hapus ujian {{ e($u->judul) }} beserta seluruh hasilnya?')">
                                            @csrf @method('DELETE')
                                            <button class="btn-icon danger" title="Hapus"><i class="ri-delete-bin-line"></i></button>
                                        </form>
                                    @else
                                        <a href="{{ route('ujian.soal', $u) }}" class="btn btn-primary btn-sm" title="Kelola Soal Ujian">
                                            <i class="ri-list-check-2"></i> Kelola Soal
                                        </a>
                                        <a href="{{ route('ujian.preview', $u) }}" class="btn btn-soft btn-sm" title="Pratinjau Soal">
                                            <i class="ri-eye-line"></i> Pratinjau
                                        </a>
                                        <a href="{{ route('ujian.hasil', $u) }}" class="btn btn-outline btn-sm" title="Hasil & Koreksi">
                                            <i class="ri-bar-chart-box-line"></i> Hasil
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty">Belum ada ujian yang dibuat.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $ujian->links() }}
        @endif
    </div>

    <form id="bulkStatusForm" action="{{ route('ujian.bulk-status') }}" method="POST" class="hidden">
        @csrf
        <input type="hidden" name="aksi" id="bulkStatusAksi">
        <div id="bulkStatusIds"></div>
    </form>

    <form id="formToggleSatuUjian" method="POST" class="hidden">
        @csrf
        @method('PATCH')
    </form>

    <form id="formStatusSemuaUjian" action="{{ route('ujian.bulk-status') }}" method="POST" class="hidden">
        @csrf
        <input type="hidden" name="aksi" id="semuaStatusAksi">
        @if(request('jenis'))<input type="hidden" name="jenis" value="{{ request('jenis') }}">@endif
        @if(request('kelas'))<input type="hidden" name="kelas" value="{{ request('kelas') }}">@endif
        @if(request('mapel'))<input type="hidden" name="mapel" value="{{ request('mapel') }}">@endif
        @if(request('paket'))<input type="hidden" name="paket" value="{{ request('paket') }}">@endif
        @if(request('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
    </form>
@endsection

@push('scripts')
<script>
    /**
     * Nama Fungsi: simpanJadwalSatu
     * Algoritma: Kirim waktu mulai/selesai, durasi, dan status aktif dari baris terkait ke server (AJAX) tanpa memuat ulang halaman, lalu tampilkan hasilnya pada tombol.
     */
    function simpanJadwalSatu(btn) {
        const tr = btn.closest('tr');
        const val = n => tr.querySelector(`[name$="[${n}]"]`);
        const icon = btn.querySelector('i');
        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        btn.disabled = true; icon.className = 'ri-loader-4-line';
        fetch(btn.dataset.url, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({
                waktu_mulai: val('waktu_mulai').value,
                waktu_selesai: val('waktu_selesai').value,
                durasi: val('durasi').value,
                is_active: val('is_active').checked ? 1 : 0,
            })
        })
        .then(async r => ({ ok: r.ok, d: await r.json().catch(() => ({})) }))
        .then(({ ok, d }) => {
            if (ok && d.ok) {
                icon.className = 'ri-check-line';
                tr.style.background = '#f0fdf4';
                setTimeout(() => { icon.className = 'ri-save-3-line'; tr.style.background = ''; }, 1800);
            } else {
                icon.className = 'ri-save-3-line';
                const msg = d.message || (d.errors ? Object.values(d.errors).flat().join('\n') : 'Gagal menyimpan.');
                alert(msg);
            }
        })
        .catch(() => { icon.className = 'ri-save-3-line'; alert('Gagal menyimpan. Periksa koneksi.'); })
        .finally(() => { btn.disabled = false; });
    }
    /**
     * Nama Fungsi: toggleSatuUjian
     * Algoritma: Mengambil URL toggle dari atribut `data-toggle-url` tombol baris terkait, menerapkannya ke form tersembunyi `#formToggleSatuUjian`, lalu mengirimkan permintaan PATCH tanpa membuat form bersarang.
     */
    function toggleSatuUjian(btn) {
        const url = btn?.dataset?.toggleUrl;
        if (!url) return;
        const form = document.getElementById('formToggleSatuUjian');
        form.action = url;
        form.submit();
    }

    /**
     * Nama Fungsi: kirimStatusUjianTerpilih
     * Algoritma:
     * 1. Kumpulkan seluruh checkbox `.row-check:checked`; tampilkan peringatan bila kosong.
     * 2. Minta konfirmasi pengaktifan/penonaktifan sesuai nilai `aksi`.
     * 3. Isi input `ids[]` ke `#bulkStatusForm` dan kirim permintaan.
     */
    function kirimStatusUjianTerpilih(aksi) {
        const ids = Array.from(document.querySelectorAll('.row-check:checked')).map(c => c.value);
        if (!ids.length) {
            alert('Centang minimal 1 mata pelajaran / ujian terlebih dahulu.');
            return;
        }
        const label = aksi === 'aktifkan_terpilih' ? 'mengaktifkan' : 'menonaktifkan';
        if (!confirm(`Yakin ingin ${label} ${ids.length} ujian yang dipilih?`)) return;

        const box = document.getElementById('bulkStatusIds');
        box.innerHTML = '';
        ids.forEach(id => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'ids[]';
            inp.value = id;
            box.appendChild(inp);
        });
        document.getElementById('bulkStatusAksi').value = aksi;
        document.getElementById('bulkStatusForm').submit();
    }

    /**
     * Nama Fungsi: kirimStatusSemuaUjian
     * Algoritma: Meminta konfirmasi pengguna lalu mengirim form `#formStatusSemuaUjian` untuk mengaktifkan/menonaktifkan seluruh ujian pada filter aktif.
     */
    function kirimStatusSemuaUjian(aksi) {
        const label = aksi === 'aktifkan_semua' ? 'mengaktifkan SEMUA' : 'menonaktifkan SEMUA';
        if (!confirm(`Yakin ingin ${label} ujian yang sesuai filter saat ini?`)) return;
        document.getElementById('semuaStatusAksi').value = aksi;
        document.getElementById('formStatusSemuaUjian').submit();
    }
</script>
@endpush
