@extends('layouts.app')

@section('title', 'Hasil Ujian')
@section('page-title', 'Hasil Ujian')
@section('page-subtitle', $ujian->judul)

@section('content')
    <div class="card card-accent" style="max-width: 680px; margin: 0 auto;">
        <div class="card-body text-center" style="padding: 2rem 1.5rem;">
            @if($ujian->tampilkan_nilai)
                @php $tuntas = $attempt->isTuntas(); @endphp
                <div class="score-ring {{ $tuntas ? '' : 'fail' }}" style="--p: {{ min(100, max(0, (float) $attempt->nilai)) }};">
                    <div>
                        <div>
                            <div class="v">{{ rtrim(rtrim(number_format($attempt->nilai, 2, '.', ''), '0'), '.') }}</div>
                            <div class="l">KKM {{ $ujian->kkm }}</div>
                        </div>
                    </div>
                </div>
                <span class="badge {{ $tuntas ? 'badge-green' : 'badge-yellow' }}" style="font-size: .85rem; padding: .35rem .85rem;">
                    {{ $tuntas ? 'Tuntas — Melampaui KKM' : 'Belum Mencapai KKM' }}
                </span>
            @else
                <div class="stat-icon green" style="width: 64px; height: 64px; font-size: 2rem; margin: 0 auto 1rem;">
                    <i class="ri-checkbox-circle-line"></i>
                </div>
                <h2>Jawaban Anda Telah Tersimpan</h2>
                <p class="text-muted">Nilai untuk ujian ini akan diumumkan oleh guru mata pelajaran.</p>
            @endif

            <h2 class="mt-3 mb-1">{{ $ujian->judul }}</h2>
            <div class="text-sm text-muted mb-3">{{ $ujian->mapel?->nama ?? '-' }} &middot; {{ $ujian->jenis_label }}</div>

            @if($attempt->catatan)
                <div class="alert alert-warn text-left"><i class="ri-information-line"></i><div>{{ $attempt->catatan }}</div></div>
            @endif

            <div class="grid grid-3" style="text-align: center; background: var(--gray-50); padding: 1rem; border-radius: 12px;">
                <div><div class="text-xs text-muted">Soal Dijawab</div><div class="fw-700">{{ $ringkas['terjawab'] }} / {{ $ujian->soal->count() }}</div></div>
                <div>
                    <div class="text-xs text-muted">PG Benar</div>
                    <div class="fw-700">{{ $ujian->tampilkan_nilai ? $ringkas['pg_benar'] . ' / ' . $ringkas['pg_total'] : '–' }}</div>
                </div>
                <div><div class="text-xs text-muted">Pelanggaran Tab</div><div class="fw-700">{{ $attempt->pelanggaran }}x</div></div>
            </div>

            <div class="flex gap-2 justify-between mt-4 wrap">
                <a href="{{ route('siswa.ujian.index') }}" class="btn btn-outline"><i class="ri-arrow-left-line"></i> Daftar Ujian</a>
                <a href="{{ route('siswa.nilai') }}" class="btn btn-primary"><i class="ri-award-line"></i> Riwayat Nilai Saya</a>
            </div>
        </div>
    </div>
@endsection

