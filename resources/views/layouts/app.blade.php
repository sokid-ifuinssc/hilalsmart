@php $u = auth()->user(); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1f5fbf">
    <title>@yield('title', 'Dashboard') — HilalSmart</title>
    <link rel="icon" type="image/png" href="{{ asset('images/icon-hilalsmart.png') }}?v={{ @filemtime(public_path('images/icon-hilalsmart.png')) ?: 1 }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @stack('styles')
</head>
<body class="{{ $u->isSiswa() ? 'has-bottom-nav' : '' }}">
    <div class="app">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-brand">
                <x-brand tagline="LMS Ujian Online" />
            </div>

            <a href="{{ route('profil') }}" class="sidebar-user" style="color: inherit;">
                <div class="avatar">{{ $u->inisial }}</div>
                <div style="min-width: 0;">
                    <div class="name">{{ $u->name }}</div>
                    <div class="meta">{{ $u->label_nomor_induk }}: {{ $u->username }}</div>
                    @if($u->isSiswa() && $u->kelas)
                        <div class="meta">Kelas {{ $u->kelas->nama }}</div>
                    @endif
                    <span class="role-pill">{{ $u->role_label }}</span>
                </div>
            </a>

            @if($u->isRealSuperadmin())
                @php
                    $daftarAkunSimulasi = \App\Models\User::with('kelas')
                        ->where('role', '!=', \App\Models\User::ROLE_SUPERADMIN)
                        ->orderByRaw("CASE role WHEN 'guru' THEN 1 WHEN 'tendik' THEN 2 ELSE 3 END")
                        ->orderBy('name')
                        ->get(['id', 'name', 'username', 'role', 'is_admin', 'kelas_id']);
                @endphp
                <div class="sim-sidebar">
                    <div class="sim-sidebar-label"><i class="ri-user-shared-line"></i> Masuk Sebagai Pengguna</div>
                    <form action="{{ route('superadmin.simulasi-role') }}" method="POST" style="margin-bottom: .45rem;">
                        @csrf
                        <select name="user_id" class="form-select" style="min-height: 34px; font-size: .78rem; padding: .25rem .5rem;" onchange="if(this.value) this.form.submit()">
                            <option value="">— Pilih pengguna database ({{ $daftarAkunSimulasi->count() }}) —</option>
                            @foreach($daftarAkunSimulasi->groupBy('role') as $grpRole => $items)
                                <optgroup label="{{ \App\Models\User::ROLES[$grpRole] ?? ucfirst($grpRole) }}">
                                    @foreach($items as $usr)
                                        <option value="{{ $usr->id }}" @selected($u->isImpersonating() && $u->id === $usr->id)>
                                            {{ $usr->name }} ({{ $usr->username }}){{ $usr->kelas ? ' - ' . $usr->kelas->nama : '' }}{{ $usr->is_admin ? ' [Admin]' : '' }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </form>
                    <form action="{{ route('superadmin.simulasi-role') }}" method="POST" class="sim-sidebar-pills">
                        @csrf
                        <button type="submit" name="role" value="superadmin" class="sim-pill {{ ! $u->isSimulatingRole() && ! $u->isImpersonating() ? 'active' : '' }}">Superadmin</button>
                        @foreach(\App\Models\User::VIEW_AS_ROLES as $rKey => $rLabel)
                            <button type="submit" name="role" value="{{ $rKey }}" class="sim-pill {{ $u->simulatedRole() === $rKey ? 'active' : '' }}">
                                {{ $rKey === 'admin' ? 'Admin' : $rLabel }}
                            </button>
                        @endforeach
                    </form>
                </div>
            @endif

            <nav class="nav">
                @include('layouts.nav')
            </nav>

            <div class="sidebar-footer">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit"><i class="ri-logout-box-r-line"></i><span>Keluar</span></button>
                </form>
            </div>
        </aside>

        <div class="backdrop" id="backdrop" onclick="toggleSidebar()"></div>

        <div class="main">
            @if($u->isSimulatingRole() || $u->isImpersonating())
                <div class="sim-banner" role="region" aria-label="Mode Lihat Sebagai">
                    <div class="sim-banner-info">
                        <i class="ri-user-shared-fill"></i>
                        @if($u->isImpersonating())
                            <span>Anda sedang masuk sebagai: <strong>{{ $u->name }}</strong> ({{ $u->role_label }} &middot; {{ $u->username }}{{ $u->kelas ? ' &middot; ' . $u->kelas->nama : '' }})</span>
                        @else
                            <span>Mode Simulasi: Anda sedang melihat tampilan sebagai <strong>{{ \App\Models\User::VIEW_AS_ROLES[$u->simulatedRole()] }}</strong></span>
                        @endif
                    </div>
                    <div class="sim-banner-actions">
                        <form action="{{ route('superadmin.simulasi-role') }}" method="POST" style="display:inline-flex;">
                            @csrf
                            <select name="user_id" class="form-select" style="min-height: 30px; font-size: .76rem; padding: .15rem .5rem; width: auto; max-width: 240px;" onchange="if(this.value) this.form.submit()">
                                <option value="">Ganti pengguna…</option>
                                @foreach(($daftarAkunSimulasi ?? collect())->groupBy('role') as $grpRole => $items)
                                    <optgroup label="{{ \App\Models\User::ROLES[$grpRole] ?? ucfirst($grpRole) }}">
                                        @foreach($items as $usr)
                                            <option value="{{ $usr->id }}" @selected($u->isImpersonating() && $u->id === $usr->id)>
                                                {{ $usr->name }} ({{ $usr->username }})
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </form>
                        <form action="{{ route('superadmin.simulasi-role') }}" method="POST" style="display:inline-flex;">
                            @csrf
                            <button type="submit" name="role" value="superadmin" class="sim-top-back">
                                <i class="ri-arrow-go-back-line"></i> Kembali ke Superadmin
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            <header class="topbar">
                <button class="menu-toggle" id="menuToggle" onclick="toggleSidebar()" aria-label="Buka menu"><i class="ri-menu-2-line"></i></button>
                <div class="topbar-title">
                    <h1>@yield('page-title', 'Dashboard')</h1>
                    <div class="crumb">
                        <span>{{ $u->role_label }}</span>
                        @hasSection('page-subtitle')
                            <span> &rsaquo; </span><span>@yield('page-subtitle')</span>
                        @endif
                    </div>
                </div>
                <div class="clock" id="liveClock">--.--.--</div>
            </header>

            <main class="content">
                @include('partials.alerts')
                @yield('content')
            </main>

            <footer class="site-footer">
                <img src="{{ asset('images/icon-hilalsmart.png') }}" alt="">
                <img src="{{ asset('images/logo-smk.png') }}" alt="">
                <span>&copy; {{ date('Y') }} HilalSmart &middot; SMK Plus Al Hilal Arjawinangun</span>
            </footer>
        </div>
    </div>

    @if($u->isSiswa())
        <nav class="bottom-nav" aria-label="Navigasi siswa">
            <a href="{{ route('siswa.ujian.index') }}" class="{{ request()->routeIs('siswa.ujian.*', 'dashboard') ? 'active' : '' }}"><i class="ri-edit-box-line"></i>Ujian</a>
            <a href="{{ route('siswa.mapel') }}" class="{{ request()->routeIs('siswa.mapel') ? 'active' : '' }}"><i class="ri-book-read-line"></i>Mapel</a>
            <a href="{{ route('siswa.nilai') }}" class="{{ request()->routeIs('siswa.nilai') ? 'active' : '' }}"><i class="ri-award-line"></i>Nilai</a>
            <a href="{{ route('profil') }}" class="{{ request()->routeIs('profil*') ? 'active' : '' }}"><i class="ri-user-line"></i>Profil</a>
        </nav>
    @endif

    <script>
        function updateClock() {
            const n = new Date(), p = v => String(v).padStart(2, '0');
            const el = document.getElementById('liveClock');
            if (el) el.textContent = `${p(n.getHours())}.${p(n.getMinutes())}.${p(n.getSeconds())} WIB`;
        }
        setInterval(updateClock, 1000); updateClock();

        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('backdrop').classList.toggle('show');
        }

        // Dialog helpers
        function openModal(id) { const d = document.getElementById(id); if (d) d.showModal(); }
        document.addEventListener('click', function (e) {
            const d = e.target;
            if (d.tagName === 'DIALOG' && d.classList.contains('modal')) {
                const r = d.getBoundingClientRect();
                if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) d.close();
            }
        });

        // Pilih semua (checkbox tabel)
        document.addEventListener('change', function (e) {
            if (e.target.matches('[data-check-all]')) {
                document.querySelectorAll(e.target.dataset.checkAll).forEach(c => c.checked = e.target.checked);
                updateBulk();
            } else if (e.target.matches('.row-check')) { updateBulk(); }
        });
        function updateBulk() {
            const n = document.querySelectorAll('.row-check:checked').length;
            const bar = document.getElementById('bulkBar');
            if (bar) { bar.classList.toggle('hidden', n === 0); const c = bar.querySelector('[data-count]'); if (c) c.textContent = n; }
        }

        // Dropzone nama file
        document.addEventListener('change', function (e) {
            if (e.target.matches('.dropzone input[type=file]')) {
                const f = e.target.files[0]; const box = e.target.closest('.dropzone').querySelector('.fname');
                if (box) box.textContent = f ? f.name : '';
            }
        });
    </script>
    @stack('scripts')
</body>
</html>

