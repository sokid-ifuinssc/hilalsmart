@extends('layouts.print')

@section('title', 'Jadwal ' . $paket->nama)
@section('toolbar-title', 'Jadwal ' . $paket->nama)

@section('body')
    <div class="doc-title">
        <h2>JADWAL {{ strtoupper($paket->nama) }}</h2>
        <div class="meta">
            {{ $paket->jenis_label }} · TP {{ $paket->tahun_ajaran ?: (date('Y') . '/' . (date('Y') + 1)) }}
            @if($kelas) · Kelas {{ $kelas->nama }}{{ $kelas->jurusan ? ' (' . $kelas->jurusan->kode . ')' : '' }} @endif
        </div>
    </div>

    @forelse($jadwal as $tgl => $baris)
        @continue(empty($baris))
        @php $hari = \Carbon\Carbon::parse($tgl); $no = 0; @endphp
        <div class="tgl">{{ $hari->translatedFormat('l, d F Y') }}</div>
        <table>
            <thead>
                <tr><th style="width: 40px;">Sesi</th><th style="width: 130px;">Waktu</th><th>Mata Pelajaran</th>@unless($kelas)<th style="width: 200px;">Kelas</th>@endunless</tr>
            </thead>
            <tbody>
            @foreach($baris as $b)
                @if($b['type'] === 'istirahat')
                    <tr class="istirahat"><td colspan="{{ $kelas ? 3 : 4 }}">{{ $b['label'] }} ({{ $b['mulai'] }} – {{ $b['selesai'] }})</td></tr>
                @else
                    @php $no++; @endphp
                    <tr>
                        <td style="text-align: center;">{{ $no }}</td>
                        <td style="text-align: center;">{{ $b['mulai'] }} – {{ $b['selesai'] }}</td>
                        <td>{{ $b['label'] }}</td>
                        @unless($kelas)
                            <td>{{ $b['ujian']->kelas->pluck('nama')->implode(', ') ?: '-' }}</td>
                        @endunless
                    </tr>
                @endif
            @endforeach
            </tbody>
        </table>
    @empty
        <p style="text-align: center; color: #6b7280;">Belum ada jadwal.</p>
    @endforelse

    <div class="sign-row">
        <div></div>
        <div class="sign-box">
            <div>Arjawinangun, {{ now()->translatedFormat('d F Y') }}</div>
            <div>Panitia Ujian</div>
            <div class="sign-space"></div>
            <div class="sign-line">SMK Plus Al Hilal</div>
        </div>
    </div>
@endsection
