@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Ringkasan')

@section('content')
    <div class="hero">
        <h2>Selamat datang, {{ $user->name }} 👋</h2>
        <p>Kelola data sekolah, jadwal &amp; kartu ujian, ruangan, serta pantau pelaksanaan ujian dari satu tempat.</p>
        <div class="hero-actions">
            <a href="{{ route('admin.paket-ujian.index') }}" class="btn btn-yellow"><i class="ri-stack-line"></i> Paket Ujian</a>
            <a href="{{ route('admin.cetak-jadwal.index') }}" target="_blank" class="btn btn-outline" style="border-color: rgba(255,255,255,.5); background: transparent; color: #fff;"><i class="ri-calendar-event-line"></i> Cetak Jadwal</a>
            <a href="{{ route('admin.kartu-ujian.index') }}" class="btn btn-outline" style="border-color: rgba(255,255,255,.5); background: transparent; color: #fff;"><i class="ri-id-card-line"></i> Cetak Kartu</a>
            <a href="{{ route('admin.monitoring-ruangan.index') }}" class="btn btn-outline" style="border-color: rgba(255,255,255,.5); background: transparent; color: #fff;"><i class="ri-radar-line"></i> Monitoring Ruangan</a>
            <a href="{{ route('ujian.create') }}" class="btn btn-outline" style="border-color: rgba(255,255,255,.5); background: transparent; color: #fff;"><i class="ri-add-circle-line"></i> Buat Ujian</a>
            <a href="{{ route('admin.pengguna.create') }}" class="btn btn-outline" style="border-color: rgba(255,255,255,.5); background: transparent; color: #fff;"><i class="ri-user-add-line"></i> Tambah Pengguna</a>
        </div>
    </div>

    <div class="grid grid-4 mb-3">
        <a href="{{ route('admin.pengguna.index', ['role' => 'siswa']) }}" class="stat"><div class="stat-icon"><i class="ri-graduation-cap-line"></i></div><div><div class="stat-value">{{ $stat['siswa'] }}</div><div class="stat-label">Siswa</div></div></a>
        <a href="{{ route('admin.pengguna.index', ['role' => 'guru']) }}" class="stat"><div class="stat-icon green"><i class="ri-user-star-line"></i></div><div><div class="stat-value">{{ $stat['guru'] }}</div><div class="stat-label">Guru</div></div></a>
        <a href="{{ route('admin.pengguna.index', ['role' => 'tendik']) }}" class="stat"><div class="stat-icon yellow"><i class="ri-briefcase-line"></i></div><div><div class="stat-value">{{ $stat['tendik'] }}</div><div class="stat-label">Tenaga Kependidikan</div></div></a>
        <a href="{{ route('admin.jurusan.index') }}" class="stat"><div class="stat-icon"><i class="ri-git-branch-line"></i></div><div><div class="stat-value">{{ $stat['jurusan'] }}</div><div class="stat-label">Jurusan</div></div></a>
        <a href="{{ route('admin.kelas.index') }}" class="stat"><div class="stat-icon green"><i class="ri-community-line"></i></div><div><div class="stat-value">{{ $stat['kelas'] }}</div><div class="stat-label">Kelas</div></div></a>
        <a href="{{ route('admin.mapel.index') }}" class="stat"><div class="stat-icon yellow"><i class="ri-book-read-line"></i></div><div><div class="stat-value">{{ $stat['mapel'] }}</div><div class="stat-label">Mata Pelajaran</div></div></a>
        <a href="{{ route('ujian.index') }}" class="stat"><div class="stat-icon"><i class="ri-file-list-3-line"></i></div><div><div class="stat-value">{{ $stat['ujian'] }}</div><div class="stat-label">Total Ujian</div></div></a>
        <a href="{{ route('ujian.index', ['status' => 'berlangsung']) }}" class="stat"><div class="stat-icon green"><i class="ri-broadcast-line"></i></div><div><div class="stat-value">{{ $stat['ujian_aktif'] }}</div><div class="stat-label">Ujian Berlangsung</div></div></a>
    </div>

    @if($user->isRealSuperadmin())
        @php
            $semuaPengguna = \App\Models\User::with('kelas')
                ->where('role', '!=', \App\Models\User::ROLE_SUPERADMIN)
                ->orderByRaw("CASE role WHEN 'guru' THEN 1 WHEN 'tendik' THEN 2 ELSE 3 END")
                ->orderBy('name')
                ->get(['id', 'name', 'username', 'role', 'is_admin', 'kelas_id']);
        @endphp
        <div class="card card-accent-yellow mb-3">
            <div class="card-header">
                <div>
                    <h2><i class="ri-user-shared-line"></i> Coba Tampilan Pengguna Lain</h2>
                    <div class="sub">Pilih langsung akun Guru, Tendik, Admin, atau Siswa untuk melihat tampilan persis seperti yang dilihat pengguna tersebut.</div>
                </div>
                @if($user->isSimulatingRole() || $user->isImpersonating())
                    <form action="{{ route('superadmin.simulasi-role') }}" method="POST">
                        @csrf
                        <input type="hidden" name="role" value="superadmin">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="ri-arrow-go-back-line"></i> Kembali ke Superadmin</button>
                    </form>
                @endif
            </div>
            <div class="card-body">
                <form action="{{ route('superadmin.simulasi-role') }}" method="POST" class="flex gap-2 wrap items-center mb-3" style="background: var(--gray-50); padding: .85rem 1rem; border-radius: 10px; border: 1px solid var(--gray-200);">
                    @csrf
                    <div style="flex: 1; min-width: 260px;">
                        <label class="form-label mb-1" for="pilih_user_simulasi"><i class="ri-user-search-line text-blue"></i> Pilih Akun Pengguna</label>
                        <select id="pilih_user_simulasi" name="user_id" class="form-select" required onchange="if(this.value) this.form.submit()">
                            <option value="">— Cari / Pilih Nama Pengguna (Guru, Tendik, Siswa) —</option>
                            @foreach($semuaPengguna->groupBy('role') as $grpRole => $items)
                                <optgroup label="{{ \App\Models\User::ROLES[$grpRole] ?? ucfirst($grpRole) }} ({{ $items->count() }})">
                                    @foreach($items as $usr)
                                        <option value="{{ $usr->id }}" @selected($user->isImpersonating() && $user->id === $usr->id)>
                                            {{ $usr->name }} — {{ $usr->username }}{{ $usr->kelas ? ' (' . $usr->kelas->nama . ')' : '' }}{{ $usr->is_admin ? ' [Admin]' : '' }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div style="align-self: flex-end;">
                        <button type="submit" class="btn btn-primary"><i class="ri-login-box-line"></i> Masuk Sebagai Pengguna Ini</button>
                    </div>
                </form>

                <div class="text-xs text-muted mb-2">Atau pilih cepat berdasarkan peran:</div>
                <form action="{{ route('superadmin.simulasi-role') }}" method="POST" class="role-switch-grid">
                    @csrf
                    <button type="submit" name="role" value="admin" class="role-switch-card {{ $user->simulatedRole() === 'admin' ? 'active' : '' }}">
                        <div class="rs-icon blue"><i class="ri-shield-user-line"></i></div>
                        <div class="rs-body">
                            <div class="rs-title">Lihat Sebagai Admin</div>
                            <div class="rs-desc">Tampilan panitia &amp; pengelola data ujian sekolah</div>
                        </div>
                        <i class="ri-arrow-right-s-line rs-arrow"></i>
                    </button>

                    <button type="submit" name="role" value="guru" class="role-switch-card {{ $user->simulatedRole() === 'guru' ? 'active' : '' }}">
                        <div class="rs-icon green"><i class="ri-user-star-line"></i></div>
                        <div class="rs-body">
                            <div class="rs-title">Lihat Sebagai Guru</div>
                            <div class="rs-desc">Tampilan pengampu mapel, bank soal, ujian &amp; rekap nilai</div>
                        </div>
                        <i class="ri-arrow-right-s-line rs-arrow"></i>
                    </button>

                    <button type="submit" name="role" value="tendik" class="role-switch-card {{ $user->simulatedRole() === 'tendik' ? 'active' : '' }}">
                        <div class="rs-icon yellow"><i class="ri-briefcase-line"></i></div>
                        <div class="rs-body">
                            <div class="rs-title">Lihat Sebagai Tendik</div>
                            <div class="rs-desc">Tampilan staf tata usaha / tenaga kependidikan</div>
                        </div>
                        <i class="ri-arrow-right-s-line rs-arrow"></i>
                    </button>

                    <button type="submit" name="role" value="siswa" class="role-switch-card {{ $user->simulatedRole() === 'siswa' ? 'active' : '' }}">
                        <div class="rs-icon blue"><i class="ri-graduation-cap-line"></i></div>
                        <div class="rs-body">
                            <div class="rs-title">Lihat Sebagai Siswa</div>
                            <div class="rs-desc">Tampilan peserta ujian, jadwal &amp; daftar nilai</div>
                        </div>
                        <i class="ri-arrow-right-s-line rs-arrow"></i>
                    </button>
                </form>
            </div>
        </div>
    @endif

    <div class="grid grid-2" style="align-items: start;">
        <div class="card card-accent">
            <div class="card-header"><h2><i class="ri-calendar-event-line"></i> Ujian Terdekat</h2><a href="{{ route('ujian.index') }}" class="btn btn-sm btn-outline">Semua Ujian</a></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Ujian</th><th>Jadwal</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse($ujianTerdekat as $u)
                        <tr>
                            <td><a href="{{ route('ujian.hasil', $u) }}" class="fw-600">{{ $u->judul }}</a><div class="text-xs text-muted">{{ $u->mapel?->nama ?? '-' }} · {{ $u->kelas->pluck('nama')->join(', ') ?: '-' }}</div></td>
                            <td class="nowrap text-sm">{{ $u->waktu_mulai->translatedFormat('d M Y') }}<div class="text-xs text-muted">{{ $u->waktu_mulai->format('H:i') }} – {{ $u->waktu_selesai->format('H:i') }}</div></td>
                            <td>@include('partials.status-ujian', ['ujian' => $u])</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty">Belum ada ujian terjadwal.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card-accent-green">
            <div class="card-header"><h2><i class="ri-award-line"></i> Hasil Ujian Terbaru</h2><a href="{{ route('nilai.index') }}" class="btn btn-sm btn-outline">Lihat Semua</a></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Siswa</th><th>Ujian</th><th class="num">Nilai</th></tr></thead>
                    <tbody>
                    @forelse($hasilTerbaru as $h)
                        <tr>
                            <td><div class="fw-600">{{ $h->user?->name ?? '-' }}</div><div class="text-xs text-muted">{{ $h->user?->kelas?->nama ?? '-' }}</div></td>
                            <td class="text-sm">{{ $h->ujian?->judul ?? '-' }}<div class="text-xs text-muted">{{ $h->ujian?->mapel?->nama ?? '-' }}</div></td>
                            <td class="num"><span class="nilai-chip {{ $h->isTuntas() ? 'ok' : 'no' }}">{{ rtrim(rtrim(number_format($h->nilai, 2, '.', ''), '0'), '.') }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty">Belum ada hasil ujian.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

