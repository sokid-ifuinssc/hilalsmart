@extends('layouts.app')

@section('title', 'Lembar Jawaban: ' . ($peserta->user?->name ?? 'Siswa'))
@section('page-title', 'Lembar Jawaban Peserta')
@section('page-subtitle', $peserta->user?->name ?? 'Siswa')

@section('content')
    <div class="card card-accent">
        <div class="card-body flex items-center justify-between gap-2 wrap">
            <div>
                <h2 class="mb-0">{{ $peserta->user?->name ?? '-' }} <span class="text-muted text-sm mono">({{ $peserta->user?->username ?? '-' }})</span></h2>
                <div class="text-sm text-muted">{{ $peserta->user?->kelas?->nama ?? '-' }} &middot; {{ $ujian->judul }} ({{ $ujian->mapel?->nama ?? '-' }})</div>
                <div class="text-xs text-muted mt-1">
                    Mulai: {{ $peserta->mulai_at->format('d/m/Y H:i') }} &middot;
                    Selesai: {{ $peserta->selesai_at?->format('d/m/Y H:i') ?? 'Masih berlangsung' }} &middot;
                    Pelanggaran tab: {{ $peserta->pelanggaran }}x
                </div>
            </div>
            <div class="flex items-center gap-2">
                @if($peserta->isSelesai())
                    <span class="nilai-chip {{ $peserta->isTuntas() ? 'ok' : 'no' }}" style="font-size: 1.25rem; padding: .4rem .85rem;">
                        Nilai: {{ rtrim(rtrim(number_format($peserta->nilai, 2, '.', ''), '0'), '.') }}
                    </span>
                @endif
                <a href="{{ route('ujian.hasil', $ujian) }}" class="btn btn-outline btn-sm"><i class="ri-arrow-left-line"></i> Kembali</a>
            </div>
        </div>
    </div>

    <form action="{{ route('ujian.peserta.skor', [$ujian, $peserta]) }}" method="POST">
        @csrf @method('PUT')
        @php $adaEssay = false; @endphp

        @foreach($soalList as $i => $s)
            @php
                $j = $jawaban->get($s->id);
                if (! $s->isPg()) $adaEssay = true;
            @endphp
            <div class="q-item">
                <div class="q-head">
                    <div class="q-num">{{ $i + 1 }}</div>
                    <div class="q-text">
                        <div class="flex items-center justify-between gap-1 wrap mb-1">
                            <div class="flex items-center gap-1 wrap">
                                <span class="badge {{ $s->isPg() ? 'badge-blue' : 'badge-yellow' }}">{{ $s->tipe_label }}</span>
                                <span class="badge">Bobot maks: {{ $s->bobot }}</span>
                                @if($s->isPg())
                                    <span class="badge {{ $j?->is_benar ? 'badge-green' : 'badge-red' }}">
                                        {{ $j?->is_benar ? 'Benar' : 'Salah' }} (Skor {{ $j?->skor ?? 0 }})
                                    </span>
                                @else
                                    <span class="badge badge-green">Kecocokan kata kunci: {{ $j?->persen_kunci ?? 0 }}%</span>
                                @endif
                            </div>

                            @if(! $s->isPg() && $peserta->isSelesai())
                                <div class="flex items-center gap-1">
                                    <label class="text-xs fw-600">Skor Essay (0–{{ $s->bobot }}):</label>
                                    <input type="number" step="0.25" min="0" max="{{ $s->bobot }}"
                                           name="skor[{{ $s->id }}]" value="{{ $j?->skor ?? 0 }}"
                                           class="form-control" style="width: 90px; min-height: 34px; padding: .25rem .5rem;">
                                </div>
                            @endif
                        </div>

                        @if($s->passage)
                            <div class="text-xs text-muted mb-2" style="background: var(--gray-50); border-left: 3px solid var(--blue); padding: .5rem .75rem; border-radius: 6px; white-space: pre-line;">{{ $s->passage->content }}</div>
                        @endif

                        <div class="mb-2">{{ $s->pertanyaan }}</div>

                        @if($s->image_url)
                            <div class="mb-2">
                                <img src="{{ $s->image_url }}" alt="Gambar soal" style="max-height: 180px; border-radius: 8px; border: 1px solid var(--gray-200);">
                            </div>
                        @endif

                        @if($s->youtube_embed_url)
                            <div class="mb-2" style="max-width: 400px; aspect-ratio: 16/9; border-radius: 8px; overflow: hidden; border: 1px solid var(--gray-200);">
                                <iframe src="{{ $s->youtube_embed_url }}" title="Video soal" style="width:100%; height:100%; border:0;" allowfullscreen loading="lazy"></iframe>
                            </div>
                        @endif

                        @if($s->isPg())
                            <ul class="opt-list">
                                @foreach($s->opsi() as $huruf => $teks)
                                    @php
                                        $dipilih = strtoupper((string) $j?->jawaban) === $huruf;
                                        $kunci = strtoupper((string) $s->kunci) === $huruf;
                                    @endphp
                                    <li class="{{ $kunci ? 'correct' : '' }}">
                                        <strong>{{ $huruf }}.</strong> {{ $teks }}
                                        @if($dipilih) <span class="badge {{ $kunci ? 'badge-green' : 'badge-red' }}">Jawaban siswa</span> @endif
                                        @if($kunci) <span class="badge badge-green">Kunci</span> @endif
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div style="background: var(--gray-50); border: 1px solid var(--gray-200); border-radius: 8px; padding: .7rem .9rem;">
                                <div class="text-xs text-muted mb-1">Jawaban Siswa:</div>
                                <div>{{ $j?->jawaban ?: '— Tidak dijawab —' }}</div>
                            </div>
                            <div class="mt-1">
                                <span class="text-xs text-muted">Kata kunci:</span>
                                @foreach($penilaian->kataKunciCocok($s, $j?->jawaban) as $kw => $cocok)
                                    <span class="kw {{ $cocok ? 'hit' : '' }}">{{ $kw }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach

        @if($adaEssay && $peserta->isSelesai())
            <div class="mt-3">
                <button class="btn btn-primary btn-lg"><i class="ri-save-line"></i> Simpan Koreksi Skor Essay</button>
            </div>
        @endif
    </form>
@endsection

