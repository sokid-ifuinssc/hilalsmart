@extends('layouts.app')

@section('title', 'Pengawas — ' . $paket->nama)
@section('page-title', 'Jadwal Pengawas')
@section('page-subtitle', $paket->nama)

@section('content')
    <div class="flex gap-2 mb-3 wrap">
        <a href="{{ route('admin.paket-ujian.show', $paket) }}" class="btn btn-ghost btn-sm"><i class="ri-arrow-left-line"></i> Paket</a>
        <a href="{{ route('admin.paket-ujian.ruang.index', $paket) }}" class="btn btn-soft btn-sm"><i class="ri-building-line"></i> Ruang</a>
        <a href="{{ route('admin.cetak-dokumen.jadwal-pengawas', ['paket_id' => $paket->id]) }}" target="_blank" class="btn btn-outline btn-sm"><i class="ri-printer-line"></i> Cetak Jadwal Pengawas</a>
        <a href="{{ route('admin.cetak-dokumen.daftar-hadir-pengawas', ['paket_id' => $paket->id]) }}" target="_blank" class="btn btn-outline btn-sm"><i class="ri-user-follow-line"></i> Cetak Daftar Hadir Pengawas</a>
        @if($tanggal)
            <a href="{{ route('berita-acara.cetak', ['paket' => $paket, 'tanggal' => $tanggal, 'semua_ruang' => 1]) }}" target="_blank" class="btn btn-outline btn-sm"><i class="ri-file-text-line"></i> Cetak Berita Acara {{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d M') }}</a>
        @endif
    </div>

    @if(empty($tanggalList))
        <div class="alert alert-warn"><i class="ri-alert-fill"></i><div>Belum ada jadwal mapel pada paket ini. Atur jadwal terlebih dahulu.</div></div>
    @elseif($ruang->isEmpty())
        <div class="alert alert-warn"><i class="ri-alert-fill"></i><div>Belum ada ruang. <a href="{{ route('admin.paket-ujian.ruang.index', $paket) }}">Buat ruang</a> dulu.</div></div>
    @else
        <div class="card card-accent">
            <div class="tabs">
                @foreach($tanggalList as $t)
                    <a href="{{ route('admin.paket-ujian.pengawas.index', [$paket, 'tanggal' => $t]) }}" class="{{ $t === $tanggal ? 'active' : '' }}">
                        {{ \Carbon\Carbon::parse($t)->translatedFormat('D, d M') }}
                    </a>
                @endforeach
            </div>
            <form method="POST" action="{{ route('admin.paket-ujian.pengawas.store', $paket) }}">
                @csrf
                <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Ruang</th><th class="num">Peserta</th><th>Pengawas (1 ruang / hari)</th><th>Status Absen</th></tr></thead>
                        <tbody>
                        @foreach($ruang as $r)
                            @php $j = $jadwal[$r->id] ?? null; @endphp
                            <tr>
                                <td><strong>{{ $r->nama }}</strong></td>
                                <td class="num">{{ $r->siswa_count }}</td>
                                <td>
                                    <select name="pengawas[{{ $r->id }}]" class="form-select">
                                        <option value="">— belum ditentukan —</option>
                                        @foreach($pengawasList as $g)
                                            <option value="{{ $g->id }}" @selected($j && $j->pengawas_id === $g->id)>{{ $g->name }}</option>
                                        @endforeach
                                    </select>
                                    @if($j?->pengawasSemula)
                                        <div class="text-xs text-muted">Menggantikan: {{ $j->pengawasSemula->name }}</div>
                                    @endif
                                </td>
                                <td class="text-xs">
                                    @if($j)
                                        <strong>{{ \App\Models\PengawasJadwal::STATUS[$j->status] ?? $j->status }}</strong>
                                        @if($j->absen_at) · {{ $j->absen_at->format('H:i') }} @endif
                                        @if($j->catatan)<div class="text-muted">{{ $j->catatan }}</div>@endif
                                    @else — @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-body">
                    <button class="btn btn-primary"><i class="ri-save-line"></i> {{ $tanggal && \Carbon\Carbon::parse($tanggal)->isFuture() ? 'Simpan Pengawas' : 'Simpan / Ganti Pengawas' }}</button>
                    <span class="text-xs text-muted">
                        @if($tanggal && \Carbon\Carbon::parse($tanggal)->isFuture())
                            Sebelum hari pelaksanaan, pengawas dapat diubah bebas dan langsung tersimpan (tanpa catatan pengganti).
                        @else
                            Hari pelaksanaan sudah berjalan: perubahan dicatat sebagai pengganti; absen pengganti dimulai dari awal.
                        @endif
                    </span>
                </div>
            </form>
        </div>
    @endif
@endsection
