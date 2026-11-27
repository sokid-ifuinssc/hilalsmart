@extends('layouts.app')

@section('title', 'Kelola Ujian')
@section('page-title', 'Kelola Ujian')
@section('page-subtitle', 'Jadwal, Soal & Hasil Ujian')

@section('content')
    <div class="card card-accent">
        <div class="card-header">
            <form method="GET" class="filters">
                <div class="search">
                    <i class="ri-search-line"></i>
                    <input type="search" name="q" class="form-control" placeholder="Cari judul / kode ujian…" value="{{ request('q') }}">
                </div>
                <select name="mapel" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua mapel</option>
                    @foreach($mapelList as $m)
                        <option value="{{ $m->id }}" @selected(request('mapel') == $m->id)>{{ $m->nama }}</option>
                    @endforeach
                </select>
                <select name="jenis" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua jenis</option>
                    @foreach(\App\Models\Ujian::JENIS as $k => $v)
                        <option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $k }} — {{ $v }}</option>
                    @endforeach
                </select>
                <select name="status" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    <option value="berlangsung" @selected(request('status') === 'berlangsung')>Berlangsung</option>
                    <option value="belum" @selected(request('status') === 'belum')>Akan datang</option>
                    <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
                <button class="btn btn-soft btn-sm"><i class="ri-filter-3-line"></i> Filter</button>
                @if(request()->hasAny(['q', 'mapel', 'jenis', 'status']))
                    <a href="{{ route('ujian.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
            <div class="actions">
                <a href="{{ route('ujian.jadwal-serempak', array_filter(['jenis' => request('jenis')])) }}" class="btn btn-outline btn-sm">
                    <i class="ri-calendar-event-line"></i> Atur Jadwal Serempak
                </a>
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.paket-ujian.index') }}" class="btn btn-soft btn-sm">
                        <i class="ri-stack-line"></i> Paket Ujian &amp; Cetak Jadwal
                    </a>
                @endif
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.kartu-ujian.index', array_filter(['jenis' => request('jenis')])) }}" class="btn btn-yellow btn-sm">
                        <i class="ri-id-card-line"></i> Cetak Kartu Ujian
                    </a>
                @endif
                <a href="{{ route('ujian.create', array_filter(['mapel' => request('mapel')])) }}" class="btn btn-primary btn-sm">
                    <i class="ri-add-line"></i> Buat Ujian
                </a>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Ujian</th>
                        <th>Kelas Tujuan</th>
                        <th>Jadwal & Durasi</th>
                        <th class="num">Soal</th>
                        <th class="num">Peserta</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($ujian as $u)
                    <tr>
                        <td>
                            <div class="flex items-center gap-1 wrap">
                                <span class="badge badge-blue mono">{{ $u->kode }}</span>
                                <span class="badge badge-yellow">{{ $u->jenis }}</span>
                            </div>
                            <div class="fw-700 mt-1">{{ $u->judul }}</div>
                            <div class="text-xs text-muted">{{ $u->mapel->nama }} &middot; KKM {{ $u->kkm }}</div>
                        </td>
                        <td>
                            @forelse($u->kelas as $k)
                                <span class="badge badge-green" style="margin: 1px;">{{ $k->nama }}</span>
                            @empty
                                <span class="text-xs text-red">Belum dipilih</span>
                            @endforelse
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
                                <form action="{{ route('ujian.toggle', $u) }}" method="POST">
                                    @csrf @method('PATCH')
                                    <button class="btn-icon {{ $u->is_active ? '' : 'ok' }}" title="{{ $u->is_active ? 'Nonaktifkan ujian' : 'Aktifkan ujian' }}">
                                        <i class="{{ $u->is_active ? 'ri-pause-circle-line' : 'ri-play-circle-line' }}"></i>
                                    </button>
                                </form>
                                <a href="{{ route('ujian.preview', $u) }}" class="btn-icon" title="Preview Ujian (Tampilan Siswa)"><i class="ri-eye-line"></i></a>
                                @if(auth()->user()->isAdmin())
                                    <a href="{{ route('admin.kartu-ujian.index', ['jenis' => $u->jenis, 'ujian_id' => $u->id]) }}" class="btn-icon" title="Cetak Kartu Ujian {{ $u->jenis }}"><i class="ri-id-card-line"></i></a>
                                @endif
                                <a href="{{ route('ujian.soal', $u) }}" class="btn-icon" title="Kelola Soal Ujian"><i class="ri-list-check-2"></i></a>
                                <a href="{{ route('ujian.hasil', $u) }}" class="btn-icon" title="Hasil & Koreksi"><i class="ri-bar-chart-box-line"></i></a>
                                <a href="{{ route('ujian.edit', $u) }}" class="btn-icon" title="Edit Jadwal"><i class="ri-edit-line"></i></a>
                                <form action="{{ route('ujian.destroy', $u) }}" method="POST" onsubmit="return confirm('Hapus ujian {{ e($u->judul) }} beserta seluruh hasilnya?')">
                                    @csrf @method('DELETE')
                                    <button class="btn-icon danger" title="Hapus"><i class="ri-delete-bin-line"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Belum ada ujian yang dibuat.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $ujian->links() }}
    </div>
@endsection

