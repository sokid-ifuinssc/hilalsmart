@extends('layouts.app')

@section('title', 'Tugas Pengawasan')
@section('page-title', 'Tugas Pengawasan Ujian')
@section('page-subtitle', 'Absen mengawas & berita acara')

@section('content')
    @forelse($jadwal as $j)
        @php
            $hariIni = $j->tanggal->isToday();
            $ba = $acara[$j->ruang_ujian_id . '|' . $j->tanggal->toDateString()] ?? null;
        @endphp
        <div class="card card-accent mb-3">
            <div class="card-header">
                <div>
                    <strong>{{ $j->paket?->nama ?? '-' }} — {{ $j->ruang?->nama ?? '-' }}</strong>
                    <div class="text-xs text-muted">{{ $j->tanggal->translatedFormat('l, d F Y') }} · {{ $j->ruang?->siswa_count ?? 0 }} peserta
                        @if($j->pengawasSemula) · menggantikan {{ $j->pengawasSemula->name }} @endif
                    </div>
                </div>
                <div class="actions">
                    <span class="badge">{{ \App\Models\PengawasJadwal::STATUS[$j->status] ?? $j->status }}</span>
                    <a href="{{ route('berita-acara.cetak', [$j->paket_ujian_id, $j->tanggal->toDateString(), 'ruang_id' => $j->ruang_ujian_id]) }}" target="_blank" class="btn btn-outline btn-sm"><i class="ri-printer-line"></i> Berita Acara</a>
                </div>
            </div>
            <div class="card-body">
                @if($j->status !== 'hadir')
                    <form method="POST" action="{{ route('guru.pengawasan.absen', $j) }}" style="display:inline">
                        @csrf
                        <button class="btn btn-primary btn-sm" @disabled(! $hariIni)><i class="ri-check-line"></i> Absen Hadir Mengawas</button>
                    </form>
                    @unless($hariIni)<span class="text-xs text-muted">Absen dibuka pada hari pelaksanaan.</span>@endunless
                @else
                    <span class="text-sm">Hadir pukul {{ $j->absen_at?->format('H:i') }}.</span>
                @endif

                @if($j->tanggal->gte(now()->startOfDay()) && $j->status !== 'tidak_hadir')
                    <form method="POST" action="{{ route('guru.pengawasan.berhalangan', $j) }}" class="filters mt-2" style="gap:.5rem;">
                        @csrf
                        <input type="text" name="catatan" class="form-control" placeholder="Alasan berhalangan (admin akan menunjuk pengganti)" required style="min-width:280px;">
                        <button class="btn btn-ghost btn-sm">Saya Berhalangan</button>
                    </form>
                @endif

                @if($j->status === 'hadir' || $hariIni || $j->tanggal->isPast())
                    <hr>
                    <form method="POST" action="{{ route('guru.pengawasan.berita-acara', $j) }}">
                        @csrf
                        <div class="text-sm fw-700 mb-1">Berita Acara</div>
                        <div class="form-group">
                            <label class="form-label">Jumlah peserta tidak hadir (dari {{ $j->ruang?->siswa_count ?? 0 }})</label>
                            <input type="number" min="0" name="jumlah_tidak_hadir" class="form-control" style="max-width:140px;" value="{{ $ba?->jumlah_tidak_hadir ?? 0 }}" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Nama peserta tidak hadir</label>
                            <textarea name="nama_tidak_hadir" class="form-control" rows="2">{{ $ba?->nama_tidak_hadir }}</textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Catatan / kejadian selama ujian</label>
                            <textarea name="catatan" class="form-control" rows="2">{{ $ba?->catatan }}</textarea>
                        </div>
                        <button class="btn btn-primary btn-sm"><i class="ri-save-line"></i> Simpan Berita Acara</button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="card card-accent"><div class="card-body"><div class="empty-state">
            <i class="ri-user-star-line"></i>
            <div class="fw-700">Belum ada tugas mengawas</div>
            <p class="text-sm text-muted">Jadwal pengawasan ditetapkan oleh Admin.</p>
        </div></div></div>
    @endforelse
@endsection
