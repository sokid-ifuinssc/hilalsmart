@extends('layouts.app')

@section('title', 'Notifikasi Sistem')
@section('page-title', 'Notifikasi Sistem & Perubahan')
@section('page-subtitle', $belumDibaca . ' belum dibaca')

@section('content')
    <div class="card card-accent">
        <div class="card-header">
            <form method="GET" action="{{ route('notifikasi.index') }}" class="filters">
                <select name="kategori" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    @foreach($kategoriList as $k => $v)
                        <option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $v }}</option>
                    @endforeach
                </select>
                @if(request()->filled('kategori'))
                    <a href="{{ route('notifikasi.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
            <div class="actions">
                <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
                    @csrf
                    <button class="btn btn-primary btn-sm" @disabled($belumDibaca === 0)>
                        <i class="ri-check-double-line"></i> Tandai Semua Dibaca ({{ $belumDibaca }})
                    </button>
                </form>
            </div>
        </div>

        <div class="card-body">
            @forelse($notifikasi as $n)
                @php
                    $sudah = $n->sudahDibacaOleh($userId);
                    $badge = match($n->tipe) {
                        'danger' => 'badge-red',
                        'warning' => 'badge-yellow',
                        'success' => 'badge-green',
                        default => 'badge-blue',
                    };
                @endphp
                <div class="notif-row {{ $sudah ? '' : 'unread' }}">
                    <div style="flex:1;min-width:0;">
                        <div class="flex items-center gap-2 wrap mb-1">
                            <span class="badge {{ $badge }}">{{ $kategoriList[$n->kategori] ?? $n->kategori }}</span>
                            <strong>{{ $n->judul }}</strong>
                            @unless($sudah)
                                <span class="badge badge-yellow">Baru</span>
                            @endunless
                            <span class="text-xs text-muted ml-auto">{{ $n->created_at?->translatedFormat('d M Y H:i') }} ({{ $n->created_at?->diffForHumans() }})</span>
                        </div>
                        <div class="text-sm">{{ $n->pesan }}</div>
                        <div class="text-xs text-muted mt-1">Oleh: {{ $n->aktor_nama ?: 'Sistem' }}</div>
                    </div>
                    <div class="actions">
                        <form method="POST" action="{{ route('notifikasi.baca', $n) }}">
                            @csrf
                            <button class="btn btn-soft btn-sm"><i class="ri-external-link-line"></i> Buka</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="empty-state">
                    <i class="ri-notification-off-line"></i>
                    <div class="fw-700">Belum ada notifikasi</div>
                    <p class="text-sm text-muted">Setiap perubahan data, tugas pengawasan, pelanggaran ujian, atau peringatan keamanan akan muncul di sini.</p>
                </div>
            @endforelse
        </div>

        @if($notifikasi->hasPages())
            {{ $notifikasi->links() }}
        @endif
    </div>
@endsection
