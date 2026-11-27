@extends('layouts.app')

@section('title', 'Daftar Ujian')
@section('page-title', 'Ujian Saya')
@section('page-subtitle', $user->kelas?->nama ?? 'Siswa')

@section('content')
    <div class="card card-accent">
        <div class="tabs">
            <a href="{{ route('siswa.ujian.index', array_filter(['tab' => 'tersedia', 'mapel' => request('mapel')])) }}" class="{{ $tab === 'tersedia' ? 'active' : '' }}">
                <i class="ri-play-circle-line"></i> Tersedia <span class="cnt">{{ $count['tersedia'] }}</span>
            </a>
            <a href="{{ route('siswa.ujian.index', array_filter(['tab' => 'selesai', 'mapel' => request('mapel')])) }}" class="{{ $tab === 'selesai' ? 'active' : '' }}">
                <i class="ri-checkbox-circle-line"></i> Selesai <span class="cnt">{{ $count['selesai'] }}</span>
            </a>
            <a href="{{ route('siswa.ujian.index', array_filter(['tab' => 'terlewat', 'mapel' => request('mapel')])) }}" class="{{ $tab === 'terlewat' ? 'active' : '' }}">
                <i class="ri-time-line"></i> Terlewat <span class="cnt">{{ $count['terlewat'] }}</span>
            </a>
        </div>

        @if($mapelList->isNotEmpty())
            <div class="card-header">
                <form method="GET" class="filters">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <select name="mapel" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua mata pelajaran</option>
                        @foreach($mapelList as $m)
                            <option value="{{ $m->id }}" @selected(request('mapel') == $m->id)>{{ $m->nama }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        @endif
    </div>

    <div class="card-list">
        @forelse($daftar as $u)
            @php
                $a = $attempts->get($u->id);
                $st = $a && $a->isSelesai() ? 'selesai' : (! $a && $u->waktu_selesai->isPast() ? 'terlewat' : $u->status_jadwal);
            @endphp
            <div class="exam-card st-{{ $st }}">
                <div class="head">
                    <div>
                        <span class="badge badge-yellow">{{ $u->jenis_label }}</span>
                        <div class="title mt-1">{{ $u->judul }}</div>
                        <div class="mk">{{ $u->mapel?->nama ?? '-' }}</div>
                    </div>
                    @include('partials.status-ujian', ['status' => $st])
                </div>

                <div class="exam-meta">
                    <div><i class="ri-time-line"></i> {{ $u->durasi }} menit</div>
                    <div><i class="ri-questionnaire-line"></i> {{ $u->soal_count }} soal</div>
                    <div><i class="ri-calendar-check-line"></i> {{ $u->waktu_mulai->translatedFormat('d M Y H:i') }}</div>
                    <div><i class="ri-calendar-close-line"></i> {{ $u->waktu_selesai->translatedFormat('d M Y H:i') }}</div>
                </div>

                <div class="flex items-center justify-between" style="margin-top: auto; padding-top: .5rem; border-top: 1px solid var(--gray-100);">
                    <span class="text-xs text-muted">KKM {{ $u->kkm }}</span>
                    @if($a && $a->isSelesai())
                        <div class="flex items-center gap-2">
                            @if($u->tampilkan_nilai)
                                <span class="nilai-chip {{ $a->isTuntas() ? 'ok' : 'no' }}">{{ rtrim(rtrim(number_format($a->nilai, 2, '.', ''), '0'), '.') }}</span>
                            @endif
                            <a href="{{ route('siswa.ujian.hasil', $u) }}" class="btn btn-outline btn-sm">Hasil</a>
                        </div>
                    @elseif($a && ! $a->isSelesai())
                        <a href="{{ route('siswa.ujian.kerjakan', $u) }}" class="btn btn-yellow btn-sm"><i class="ri-play-line"></i> Lanjutkan Ujian</a>
                    @elseif($u->bisaDikerjakan())
                        <a href="{{ route('siswa.ujian.konfirmasi', $u) }}" class="btn btn-green btn-sm"><i class="ri-play-circle-line"></i> Kerjakan</a>
                    @else
                        <a href="{{ route('siswa.ujian.konfirmasi', $u) }}" class="btn btn-outline btn-sm">Detail</a>
                    @endif
                </div>
            </div>
        @empty
            <div class="card span-2"><div class="card-body"><div class="empty-state"><i class="ri-file-list-3-line"></i>Tidak ada ujian pada kategori ini.</div></div></div>
        @endforelse
    </div>
@endsection

