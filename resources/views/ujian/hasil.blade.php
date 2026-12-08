@extends('layouts.app')

@section('title', 'Hasil Ujian: ' . $ujian->judul)
@section('page-title', 'Hasil & Monitoring Peserta')
@section('page-subtitle', $ujian->judul)

@php $bisaAtur = $ujian->bolehDiaturOleh(auth()->user()); @endphp

@section('content')
    <div class="grid grid-4 mb-3">
        <div class="stat"><div class="stat-icon"><i class="ri-group-line"></i></div><div><div class="stat-value">{{ $ringkas['total'] }}</div><div class="stat-label">Total Siswa</div></div></div>
        <div class="stat"><div class="stat-icon green"><i class="ri-checkbox-circle-line"></i></div><div><div class="stat-value">{{ $ringkas['selesai'] }}</div><div class="stat-label">Sudah Selesai ({{ $ringkas['berlangsung'] }} mengerjakan)</div></div></div>
        <div class="stat"><div class="stat-icon yellow"><i class="ri-bar-chart-2-line"></i></div><div><div class="stat-value">{{ $ringkas['rata'] }}</div><div class="stat-label">Rata-rata Nilai (KKM {{ $ujian->kkm }})</div></div></div>
        <div class="stat"><div class="stat-icon green"><i class="ri-medal-line"></i></div><div><div class="stat-value">{{ $ringkas['tuntas'] }}</div><div class="stat-label">Siswa Tuntas</div></div></div>
    </div>

    <div class="card card-accent">
        <div class="card-header">
            <form method="GET" class="filters">
                <select name="kelas" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua kelas tujuan</option>
                    @foreach($ujian->kelas as $k)
                        <option value="{{ $k->id }}" @selected(request('kelas') == $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </select>
            </form>
            <div class="actions">
                @if($bisaAtur)
                    <button type="submit" form="formResetMassal" id="btnResetMassal" class="btn btn-danger btn-sm" disabled><i class="ri-refresh-line"></i> Reset Terpilih (<span id="jmlTerpilih">0</span>)</button>
                @endif
                <a href="{{ route('ujian.hasil.export', $ujian) }}" class="btn btn-green btn-sm"><i class="ri-file-excel-2-line"></i> Unduh Excel</a>
                <a href="{{ route('ujian.preview', $ujian) }}" class="btn btn-soft btn-sm"><i class="ri-eye-line"></i> Pratinjau Ujian</a>
                <a href="{{ route('ujian.soal', $ujian) }}" class="btn btn-outline btn-sm"><i class="ri-list-check-2"></i> Soal ({{ $ujian->soal_count }})</a>
                <a href="{{ route('ujian.index') }}" class="btn btn-outline btn-sm"><i class="ri-arrow-left-line"></i> Kembali</a>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        @if($bisaAtur)<th style="width:32px;"><input type="checkbox" id="cekSemua" title="Pilih semua"></th>@endif
                        <th>No</th>
                        <th>Siswa</th>
                        <th>Kelas</th>
                        <th>Status</th>
                        <th class="num">Pelanggaran</th>
                        <th class="num">Nilai</th>
                        <th class="hide-sm">Waktu Selesai</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($siswa as $i => $m)
                    @php $p = $peserta->get($m->id); @endphp
                    <tr>
                        @if($bisaAtur)<td>@if($p)<input type="checkbox" name="peserta_ids[]" value="{{ $p->id }}" form="formResetMassal" class="cek-peserta">@endif</td>@endif
                        <td class="text-muted">{{ $i + 1 }}</td>
                        <td>
                            <div class="fw-600">{{ $m->name }}</div>
                            <div class="text-xs text-muted mono">{{ $m->username }}</div>
                        </td>
                        <td>{{ $m->kelas?->nama }}</td>
                        <td>
                            @if(! $p)
                                <span class="badge">Belum ikut</span>
                            @elseif($p->isSelesai())
                                <span class="badge badge-green">Selesai</span>
                            @else
                                <span class="badge badge-yellow">Mengerjakan</span>
                            @endif
                            @if($p?->catatan)<div class="text-xs text-red">{{ $p->catatan }}</div>@endif
                        </td>
                        <td class="num">
                            @if($p)
                                <span class="badge {{ $p->pelanggaran > 0 ? 'badge-red' : '' }}">{{ $p->pelanggaran }}x</span>
                            @else – @endif
                        </td>
                        <td class="num">
                            @if($p && $p->isSelesai())
                                <span class="nilai-chip {{ (float) $p->nilai >= $ujian->kkm ? 'ok' : 'no' }}">{{ rtrim(rtrim(number_format($p->nilai, 2, '.', ''), '0'), '.') }}</span>
                            @else – @endif
                        </td>
                        <td class="hide-sm text-sm text-muted">{{ $p?->selesai_at?->format('d/m/Y H:i') ?? '–' }}</td>
                        <td class="text-right">
                            @if($p)
                                <div class="actions">
                                    <a href="{{ route('ujian.peserta', [$ujian, $p]) }}" class="btn btn-soft btn-sm"><i class="ri-eye-line"></i> Jawaban</a>
                                    @if($bisaAtur)
                                        <form action="{{ route('ujian.peserta.reset', [$ujian, $p]) }}" method="POST" onsubmit="return confirm('Izinkan {{ e($m->name) }} mengulang ujian ini? Jawaban sebelumnya akan dihapus.')">
                                            @csrf @method('DELETE')
                                            <button class="btn-icon danger" title="Izinkan ulang ujian"><i class="ri-refresh-line"></i></button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty">Tidak ada siswa pada kelas tujuan ujian ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($bisaAtur)
        <form id="formResetMassal" action="{{ route('ujian.peserta.reset-massal', $ujian) }}" method="POST"
              onsubmit="return confirm('Reset ' + document.querySelectorAll('.cek-peserta:checked').length + ' peserta terpilih? Jawaban mereka akan dihapus dan mereka dapat mengulang ujian.')">
            @csrf
        </form>
    @endif
@endsection

@push('scripts')
<script>
    (function () {
        const semua = document.getElementById('cekSemua');
        const btn = document.getElementById('btnResetMassal');
        if (!semua || !btn) return;
        const items = () => Array.from(document.querySelectorAll('.cek-peserta'));
        function sync() {
            const n = items().filter(c => c.checked).length;
            document.getElementById('jmlTerpilih').textContent = n;
            btn.disabled = n === 0;
            semua.checked = n > 0 && n === items().length;
        }
        semua.addEventListener('change', () => { items().forEach(c => c.checked = semua.checked); sync(); });
        items().forEach(c => c.addEventListener('change', sync));
    })();
</script>
@endpush

