@php
    $s = $status ?? $ujian->status_jadwal;
    $map = [
        'berlangsung' => ['badge-green', 'Berlangsung'],
        'belum' => ['badge-yellow', 'Akan datang'],
        'selesai' => ['', 'Selesai'],
        'nonaktif' => ['badge-red', 'Nonaktif'],
        'terlewat' => ['badge-red', 'Terlewat'],
    ];
    [$cls, $lbl] = $map[$s] ?? ['', $s];
@endphp
<span class="badge {{ $cls }}"><span class="dot"></span>{{ $lbl }}</span>

