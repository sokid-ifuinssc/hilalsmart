@extends('layouts.app')

@section('title', 'Log Keamanan & Aktivitas')
@section('page-title', 'Log Keamanan & Aktivitas')
@section('page-subtitle', 'Audit lengkap pengguna, IP, ISP, lokasi, perangkat & peringatan keamanan')

@section('content')
    <div class="grid grid-4 mb-3">
        <div class="stat">
            <div class="stat-icon"><i class="ri-pulse-line"></i></div>
            <div>
                <div class="stat-value">{{ $kpi['aktivitas_hari_ini'] }}</div>
                <div class="stat-label">Aktivitas Hari Ini</div>
            </div>
        </div>
        <div class="stat" style="{{ $kpi['peringatan_login'] > 0 ? 'border-color:#efb4b4;background:var(--red-50);' : '' }}">
            <div class="stat-icon" style="background:#fadbd8;color:var(--red-600);"><i class="ri-lock-password-line"></i></div>
            <div>
                <div class="stat-value {{ $kpi['peringatan_login'] > 0 ? 'text-red' : '' }}">{{ $kpi['peringatan_login'] }}</div>
                <div class="stat-label">Gagal Login / Blokir / 419 (24 Jam)</div>
            </div>
        </div>
        <div class="stat">
            <div class="stat-icon yellow"><i class="ri-alarm-warning-line"></i></div>
            <div>
                <div class="stat-value">{{ $kpi['pelanggaran_hari_ini'] }}</div>
                <div class="stat-label">Pelanggaran Ujian Hari Ini</div>
            </div>
        </div>
        <div class="stat">
            <div class="stat-icon green"><i class="ri-global-line"></i></div>
            <div>
                <div class="stat-value">{{ $kpi['ip_unik_hari_ini'] }}</div>
                <div class="stat-label">IP Unik Akses Hari Ini</div>
            </div>
        </div>
    </div>

    <div class="card card-accent">
        <div class="card-header">
            <form method="GET" action="{{ route('admin.log-keamanan.index') }}" class="filters">
                <div class="search">
                    <i class="ri-search-line"></i>
                    <input type="search" name="q" class="form-control" placeholder="Cari nama, username, IP, ISP, perangkat…" value="{{ request('q') }}">
                </div>
                <select name="kategori" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    @foreach($kategoriList as $k => $v)
                        <option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $v }}</option>
                    @endforeach
                </select>
                <select name="level" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua Level</option>
                    @foreach($levelList as $k => $v)
                        <option value="{{ $k }}" @selected(request('level') === $k)>{{ $v }}</option>
                    @endforeach
                </select>
                <select name="role" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua Peran</option>
                    @foreach($roleList as $k => $v)
                        <option value="{{ $k }}" @selected(request('role') === $k)>{{ $v }}</option>
                    @endforeach
                </select>
                <input type="date" name="dari" class="form-control" value="{{ request('dari') }}" title="Dari tanggal">
                <input type="date" name="sampai" class="form-control" value="{{ request('sampai') }}" title="Sampai tanggal">
                <button class="btn btn-soft btn-sm"><i class="ri-filter-3-line"></i> Filter</button>
                @if(request()->hasAny(['q', 'kategori', 'level', 'role', 'dari', 'sampai']))
                    <a href="{{ route('admin.log-keamanan.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>

            <div class="actions">
                <a href="{{ route('admin.log-keamanan.export', request()->query()) }}" class="btn btn-outline btn-sm">
                    <i class="ri-file-excel-2-line"></i> Ekspor CSV
                </a>
                @if(auth()->user()->isRealSuperadmin())
                    <form method="POST" action="{{ route('admin.log-keamanan.bersihkan') }}" onsubmit="return confirm('Hapus log keamanan yang lebih lama dari 30 hari?')">
                        @csrf @method('DELETE')
                        <input type="hidden" name="hari" value="30">
                        <button class="btn btn-danger btn-sm"><i class="ri-delete-bin-line"></i> Bersihkan (&gt;30 hari)</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Aktivitas &amp; Level</th>
                        <th>Asal Akses (IP · ISP · Lokasi)</th>
                        <th>Perangkat · OS · Browser</th>
                        <th class="text-right">Detail</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($logs as $row)
                    @php
                        $lvlCls = $row->level === 'bahaya' ? 'badge-red' : ($row->level === 'peringatan' ? 'badge-yellow' : 'badge-blue');
                        $devIco = match(true) {
                            str_contains((string) $row->perangkat, 'HP') => 'ri-smartphone-line',
                            str_contains((string) $row->perangkat, 'Tablet') => 'ri-tablet-line',
                            str_contains((string) $row->perangkat, 'Bot') => 'ri-robot-line',
                            default => 'ri-computer-line',
                        };
                    @endphp
                    <tr>
                        <td class="nowrap text-xs">
                            <div class="fw-600">{{ $row->created_at?->format('d/m/Y') }}</div>
                            <div class="mono text-muted">{{ $row->created_at?->format('H:i:s') }}</div>
                        </td>
                        <td>
                            <div class="fw-600">{{ $row->nama_pengguna ?: ($row->username ?: 'Tamu / Anonim') }}</div>
                            <div class="text-xs text-muted">
                                <span class="mono">{{ $row->username ?: '-' }}</span>
                                @if($row->role) · <span class="badge">{{ $row->role }}</span> @endif
                            </div>
                            @if($row->impersonator)
                                <div class="text-xs text-yellow fw-600"><i class="ri-user-shared-line"></i> via {{ $row->impersonator->name }}</div>
                            @endif
                        </td>
                        <td>
                            <div class="flex gap-1 wrap mb-1">
                                <span class="badge {{ $lvlCls }}">{{ strtoupper($row->level) }}</span>
                                <span class="badge">{{ $kategoriList[$row->kategori] ?? $row->kategori }}</span>
                                @if($row->status_code)
                                    <span class="badge mono">{{ $row->method }} {{ $row->status_code }}</span>
                                @endif
                            </div>
                            <div class="text-sm">{{ $row->deskripsi }}</div>
                            <div class="text-xs text-muted mono">{{ $row->aksi }}</div>
                        </td>
                        <td class="text-xs">
                            <div class="fw-700 mono">
                                {{ $row->ip_address ?: '-' }}
                                @if($row->is_proxy)
                                    <span class="badge badge-red">Proxy/VPN</span>
                                @endif
                            </div>
                            <div><strong>ISP:</strong> {{ $row->isp ?: '-' }}</div>
                            @if($row->as_org && $row->as_org !== $row->isp)
                                <div class="text-muted">{{ $row->as_org }}</div>
                            @endif
                            <div class="text-muted"><i class="ri-map-pin-line"></i> {{ $row->lokasi ?: '-' }}</div>
                        </td>
                        <td class="text-xs">
                            <div class="fw-600"><i class="{{ $devIco }}"></i> {{ $row->perangkat ?: '-' }}</div>
                            <div>{{ $row->sistem_operasi ?: '-' }}</div>
                            <div class="text-muted">{{ $row->browser ?: '-' }}</div>
                        </td>
                        <td class="text-right">
                            <button type="button" class="btn btn-soft btn-sm"
                                onclick='bukaModalLogDetail(@json([
                                    "waktu" => $row->created_at?->format("d/m/Y H:i:s"),
                                    "pengguna" => ($row->nama_pengguna ?: "Tamu") . " (" . ($row->username ?: "-") . ")",
                                    "aksi" => $row->aksi . " [" . $row->level . "]",
                                    "deskripsi" => $row->deskripsi,
                                    "url" => $row->method . " " . $row->url,
                                    "ip" => $row->ip_address,
                                    "isp" => $row->isp,
                                    "as_org" => $row->as_org,
                                    "lokasi" => $row->lokasi,
                                    "perangkat" => $row->perangkat . " / " . $row->sistem_operasi . " / " . $row->browser,
                                    "user_agent" => $row->user_agent,
                                    "referer" => $row->referer,
                                    "metadata" => $row->metadata,
                                ]))'>
                                <i class="ri-eye-line"></i> Detail
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada catatan log yang sesuai filter.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            {{ $logs->links() }}
        @endif
    </div>

    <dialog class="modal modal-lg" id="modalLogDetail">
        <div class="modal-header">
            <h3><i class="ri-shield-keyhole-line"></i> Detail Teknis Log Keamanan</h3>
            <button type="button" class="btn-icon" onclick="document.getElementById('modalLogDetail').close()" aria-label="Tutup">&times;</button>
        </div>
        <div class="modal-body">
            <table class="table">
                <tbody id="modalLogDetailBody"></tbody>
            </table>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="document.getElementById('modalLogDetail').close()">Tutup</button>
        </div>
    </dialog>
@endsection

@push('scripts')
<script>
    /**
     * Nama Fungsi: bukaModalLogDetail
     * Algoritma: Mengisi tabel modal dengan rincian teknis (IP, ISP, ASN, Lokasi, User-Agent mentah, Referer, URL, dan Metadata JSON).
     */
    function bukaModalLogDetail(d) {
        const esc = v => String(v ?? '-').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
        const meta = d.metadata ? `<pre class="mono text-xs" style="white-space:pre-wrap;margin:0;">${esc(JSON.stringify(d.metadata, null, 2))}</pre>` : '-';
        document.getElementById('modalLogDetailBody').innerHTML = `
            <tr><th style="width:160px;">Waktu</th><td>${esc(d.waktu)}</td></tr>
            <tr><th>Pengguna</th><td>${esc(d.pengguna)}</td></tr>
            <tr><th>Aktivitas</th><td>${esc(d.aksi)} — ${esc(d.deskripsi)}</td></tr>
            <tr><th>URL Request</th><td class="mono text-xs">${esc(d.url)}</td></tr>
            <tr><th>IP / ISP / ASN</th><td><strong class="mono">${esc(d.ip)}</strong><br>ISP: ${esc(d.isp)}<br>ASN/Org: ${esc(d.as_org)}</td></tr>
            <tr><th>Lokasi</th><td>${esc(d.lokasi)}</td></tr>
            <tr><th>Perangkat</th><td>${esc(d.perangkat)}</td></tr>
            <tr><th>User-Agent Penuh</th><td class="mono text-xs" style="word-break:break-all;">${esc(d.user_agent)}</td></tr>
            <tr><th>Referer</th><td class="mono text-xs" style="word-break:break-all;">${esc(d.referer)}</td></tr>
            <tr><th>Metadata Perubahan</th><td>${meta}</td></tr>
        `;
        openModal('modalLogDetail');
    }
</script>
@endpush
