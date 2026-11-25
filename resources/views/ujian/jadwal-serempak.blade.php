@extends('layouts.app')

@section('title', 'Atur Jadwal Serempak')
@section('page-title', 'Atur Jadwal Ujian Serempak')
@section('page-subtitle', 'Kelola Waktu Pelaksanaan Banyak Mapel Sekaligus')

@section('content')
    <div class="card card-accent mb-3">
        <div class="tabs" role="tablist">
            @foreach($jenisList as $k => $lbl)
                <a href="{{ route('ujian.jadwal-serempak', ['jenis' => $k]) }}" class="{{ $jenisTerpilih === $k ? 'active' : '' }}">
                    <i class="ri-calendar-event-line"></i> {{ $k }} — {{ $lbl }}
                </a>
            @endforeach
        </div>

        <div class="card-header">
            <form method="GET" action="{{ route('ujian.jadwal-serempak') }}" class="filters">
                <input type="hidden" name="jenis" value="{{ $jenisTerpilih }}">
                <select name="kelas" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua kelas tujuan</option>
                    @foreach($kelasList as $k)
                        <option value="{{ $k->id }}" @selected((string) request('kelas') === (string) $k->id)>
                            Kelas {{ $k->nama }}{{ $k->jurusan ? ' (' . $k->jurusan->kode . ')' : '' }}
                        </option>
                    @endforeach
                </select>
                <select name="mapel" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua mata pelajaran</option>
                    @foreach($mapelList as $m)
                        <option value="{{ $m->id }}" @selected((string) request('mapel') === (string) $m->id)>
                            {{ $m->nama }} ({{ $m->kode }})
                        </option>
                    @endforeach
                </select>
                <button class="btn btn-soft btn-sm"><i class="ri-filter-3-line"></i> Terapkan</button>
                @if(request()->hasAny(['kelas', 'mapel']))
                    <a href="{{ route('ujian.jadwal-serempak', ['jenis' => $jenisTerpilih]) }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>

            <div class="actions">
                <a href="{{ route('ujian.cetak-jadwal', ['jenis' => $jenisTerpilih, 'kelas' => request('kelas')]) }}" class="btn btn-outline btn-sm" target="_blank">
                    <i class="ri-printer-line"></i> Cetak Jadwal {{ $jenisTerpilih }}
                </a>
                <a href="{{ route('ujian.create', ['jenis' => $jenisTerpilih]) }}" class="btn btn-primary btn-sm">
                    <i class="ri-add-line"></i> Tambah Ujian {{ $jenisTerpilih }}
                </a>
            </div>
        </div>

        <div class="card-body" style="padding-top: .65rem; padding-bottom: .65rem; background: var(--gray-50); border-top: 1px solid var(--gray-100);">
            <div class="text-xs text-muted">
                <i class="ri-information-line text-blue"></i>
                Halaman ini memudahkan Anda mengatur tanggal &amp; jam ujian untuk seluruh mata pelajaran pada pelaksanaan <strong>{{ $jenisList[$jenisTerpilih] ?? $jenisTerpilih }} ({{ $jenisTerpilih }})</strong>.
                Ubah waktu mulai, waktu selesai, atau durasi lalu klik <strong>Simpan Semua Jadwal</strong> di bawah.
            </div>
        </div>
    </div>

    @if($ujianList->isEmpty())
        <div class="card card-accent">
            <div class="card-body">
                <div class="empty-state">
                    <i class="ri-calendar-line"></i>
                    <div class="fw-700">Belum ada ujian {{ $jenisTerpilih }} yang dibuat</div>
                    <p class="text-sm text-muted">Silakan buat ujian baru terlebih dahulu. Anda dapat memilih banyak mata pelajaran sekaligus saat membuat ujian.</p>
                    <a href="{{ route('ujian.create', ['jenis' => $jenisTerpilih]) }}" class="btn btn-primary btn-sm mt-2">
                        <i class="ri-add-line"></i> Buat Ujian {{ $jenisTerpilih }} Baru
                    </a>
                </div>
            </div>
        </div>
    @else
        <form action="{{ route('ujian.jadwal-serempak.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="card card-accent">
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th style="width: 35px;">No</th>
                                <th>Mata Pelajaran &amp; Judul Ujian</th>
                                <th>Kelas Tujuan</th>
                                <th style="min-width: 200px;">Waktu Mulai <span class="req">*</span></th>
                                <th style="min-width: 200px;">Waktu Selesai <span class="req">*</span></th>
                                <th style="width: 100px;">Durasi (Mnt)</th>
                                <th style="width: 80px; text-align: center;">Aktif</th>
                                <th class="text-right" style="width: 80px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($ujianList as $idx => $u)
                                <tr>
                                    <td class="text-muted">{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="fw-700" style="color: var(--blue-700);">{{ $u->mapel->nama }}</div>
                                        <div class="text-xs text-muted">{{ $u->judul }} &middot; <span class="mono">{{ $u->kode }}</span></div>
                                        <div class="text-xs text-muted"><i class="ri-questionnaire-line"></i> {{ $u->soal_count }} soal</div>
                                    </td>
                                    <td>
                                        <div class="flex gap-1 wrap">
                                            @forelse($u->kelas as $k)
                                                <span class="badge badge-green" style="font-size: .7rem;">{{ $k->nama }}</span>
                                            @empty
                                                <span class="text-xs text-red">Belum ada kelas</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td>
                                        <input type="datetime-local"
                                               name="jadwal[{{ $u->id }}][waktu_mulai]"
                                               class="form-control form-control-sm"
                                               value="{{ old('jadwal.' . $u->id . '.waktu_mulai', $u->waktu_mulai->format('Y-m-d\TH:i')) }}"
                                               required>
                                    </td>
                                    <td>
                                        <input type="datetime-local"
                                               name="jadwal[{{ $u->id }}][waktu_selesai]"
                                               class="form-control form-control-sm"
                                               value="{{ old('jadwal.' . $u->id . '.waktu_selesai', $u->waktu_selesai->format('Y-m-d\TH:i')) }}"
                                               required>
                                    </td>
                                    <td>
                                        <input type="number"
                                               name="jadwal[{{ $u->id }}][durasi]"
                                               class="form-control form-control-sm"
                                               value="{{ old('jadwal.' . $u->id . '.durasi', $u->durasi) }}"
                                               min="1" max="600" required>
                                    </td>
                                    <td class="text-center">
                                        <label class="check" style="justify-content: center;">
                                            <input type="checkbox"
                                                   name="jadwal[{{ $u->id }}][is_active]"
                                                   value="1"
                                                   @checked(old('jadwal.' . $u->id . '.is_active', $u->is_active))>
                                        </label>
                                    </td>
                                    <td class="text-right">
                                        <div class="actions">
                                            <a href="{{ route('ujian.soal', $u) }}" class="btn-icon" title="Kelola Soal"><i class="ri-list-check-2"></i></a>
                                            <a href="{{ route('ujian.edit', $u) }}" class="btn-icon" title="Edit Lengkap"><i class="ri-edit-line"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="card-footer flex items-center justify-between wrap gap-2" style="padding: 1rem 1.25rem; background: var(--gray-50); border-top: 1px solid var(--gray-200);">
                    <div class="text-sm text-muted">
                        Total <strong>{{ $ujianList->count() }}</strong> mata pelajaran terdaftar pada pelaksanaan <strong>{{ $jenisTerpilih }}</strong>.
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('ujian.index', ['jenis' => $jenisTerpilih]) }}" class="btn btn-outline">Batal</a>
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="ri-save-line"></i> Simpan Semua Jadwal {{ $jenisTerpilih }}
                        </button>
                    </div>
                </div>
            </div>
        </form>
    @endif
@endsection
