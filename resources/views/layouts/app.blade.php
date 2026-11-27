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
                <div class="topbar-actions" style="display:flex;align-items:center;gap:.55rem;">
                    @if(\Illuminate\Support\Facades\Route::has('notifikasi.ringkas'))
                        <div class="notif-wrap" id="notifWrap">
                            <button type="button" class="notif-btn" id="notifBellBtn" onclick="toggleDropdownNotifikasi()" aria-label="Notifikasi sistem" title="Notifikasi perubahan &amp; keamanan">
                                <i class="ri-notification-3-line"></i>
                                <span class="notif-badge hidden" id="notifBadge">0</span>
                            </button>
                            <div class="notif-dropdown hidden" id="notifDropdown">
                                <div class="notif-dd-head">
                                    <strong>Notifikasi</strong>
                                    <button type="button" class="btn btn-ghost btn-sm" onclick="tandaiSemuaNotifikasiDibaca()" style="padding:.2rem .45rem;min-height:0;font-size:.73rem;">Tandai semua dibaca</button>
                                </div>
                                <div class="notif-dd-list" id="notifDropdownList">
                                    <div class="text-xs text-muted" style="padding:1rem;text-align:center;">Memuat notifikasi…</div>
                                </div>
                                @if(\Illuminate\Support\Facades\Route::has('notifikasi.index'))
                                    <a href="{{ route('notifikasi.index') }}" class="notif-dd-foot">Lihat semua notifikasi &rsaquo;</a>
                                @endif
                            </div>
                        </div>
                    @endif
                    <div class="clock" id="liveClock">--.--.--</div>
                </div>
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

        @if(\Illuminate\Support\Facades\Route::has('notifikasi.ringkas'))
        const NOTIF_RINGKAS_URL = @json(route('notifikasi.ringkas'));
        const NOTIF_BACA_SEMUA_URL = @json(route('notifikasi.baca-semua'));
        let notifLatestIdTerlihat = null;

        /**
         * Nama Fungsi: escapeHtmlNotif
         * Algoritma: Mengubah karakter khusus HTML menjadi entitas aman untuk mencegah XSS di dropdown/toast notifikasi.
         */
        function escapeHtmlNotif(str) {
            return String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
        }

        /**
         * Nama Fungsi: toggleDropdownNotifikasi
         * Algoritma: Membuka/menutup panel dropdown lonceng notifikasi dan memuat data terbaru saat dibuka.
         */
        function toggleDropdownNotifikasi() {
            const dd = document.getElementById('notifDropdown');
            if (!dd) return;
            const akanBuka = dd.classList.contains('hidden');
            dd.classList.toggle('hidden');
            if (akanBuka) muatRingkasanNotifikasi(false);
        }

        document.addEventListener('click', function (e) {
            const wrap = document.getElementById('notifWrap');
            const dd = document.getElementById('notifDropdown');
            if (wrap && dd && !wrap.contains(e.target)) dd.classList.add('hidden');
        });

        /**
         * Nama Fungsi: tampilkanToastNotifikasi
         * Algoritma: Membuat kartu toast mengambang di pojok kanan bawah selama 6 detik ketika ada notifikasi perubahan/keamanan baru.
         */
        function tampilkanToastNotifikasi(item) {
            const stack = document.getElementById('notifToastStack');
            if (!stack || !item) return;
            const toast = document.createElement('div');
            toast.className = `notif-toast notif-toast-${escapeHtmlNotif(item.tipe || 'info')}`;
            toast.innerHTML = `
                <div style="flex:1;min-width:0;">
                    <div class="fw-700 text-sm">${escapeHtmlNotif(item.judul)}</div>
                    <div class="text-xs text-muted">${escapeHtmlNotif(item.pesan)}</div>
                </div>
                <button type="button" class="btn-icon" style="width:24px;height:24px;font-size:.85rem;" onclick="this.parentElement.remove()">&times;</button>
            `;
            stack.appendChild(toast);
            setTimeout(() => toast.remove(), 6000);
        }

        /**
         * Nama Fungsi: renderDropdownNotifikasi
         * Algoritma: Memperbarui angka badge merah pada ikon lonceng dan mengisi daftar notifikasi terbaru di dropdown.
         */
        function renderDropdownNotifikasi(data) {
            const badge = document.getElementById('notifBadge');
            const list = document.getElementById('notifDropdownList');
            if (badge) {
                const cnt = Number(data.unread_count || 0);
                badge.textContent = cnt > 99 ? '99+' : String(cnt);
                badge.classList.toggle('hidden', cnt <= 0);
            }
            if (list) {
                const items = data.items || [];
                if (!items.length) {
                    list.innerHTML = '<div class="text-xs text-muted" style="padding:1rem;text-align:center;">Belum ada notifikasi.</div>';
                    return;
                }
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                list.innerHTML = items.map(it => `
                    <form method="POST" action="${escapeHtmlNotif(it.baca_url)}" class="notif-dd-item ${it.dibaca ? '' : 'unread'}">
                        <input type="hidden" name="_token" value="${escapeHtmlNotif(csrf)}">
                        <button type="submit" class="notif-dd-btn">
                            <div class="notif-dd-top">
                                <strong>${escapeHtmlNotif(it.judul)}</strong>
                                <span class="text-xs text-muted">${escapeHtmlNotif(it.waktu)}</span>
                            </div>
                            <div class="text-xs text-muted">${escapeHtmlNotif(it.pesan)}</div>
                        </button>
                    </form>
                `).join('');
            }
        }

        /**
         * Nama Fungsi: muatRingkasanNotifikasi
         * Algoritma:
         * 1. Ambil JSON ringkasan notifikasi dari endpoint `notifikasi.ringkas`.
         * 2. Perbarui badge & daftar dropdown lewat `renderDropdownNotifikasi()`.
         * 3. Jika polling mendeteksi `latest_id` lebih besar dari sebelumnya, tampilkan toast notifikasi baru.
         */
        async function muatRingkasanNotifikasi(izinkanToast = true) {
            try {
                const res = await fetch(NOTIF_RINGKAS_URL, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const d = await res.json();
                renderDropdownNotifikasi(d);

                const terbaruId = Number(d.latest_id || 0);
                if (notifLatestIdTerlihat !== null && izinkanToast && terbaruId > notifLatestIdTerlihat) {
                    const baru = (d.items || []).filter(i => Number(i.id) > notifLatestIdTerlihat && !i.dibaca).slice(0, 2);
                    baru.forEach(tampilkanToastNotifikasi);
                }
                if (terbaruId > 0 || notifLatestIdTerlihat === null) {
                    notifLatestIdTerlihat = terbaruId;
                }
            } catch (e) { /* abaikan saat offline */ }
        }

        /**
         * Nama Fungsi: tandaiSemuaNotifikasiDibaca
         * Algoritma: Mengirim POST JSON ke endpoint `notifikasi.baca-semua`, lalu memuat ulang badge menjadi 0.
         */
        async function tandaiSemuaNotifikasiDibaca() {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            try {
                await fetch(NOTIF_BACA_SEMUA_URL, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
                });
                muatRingkasanNotifikasi(false);
            } catch (e) {}
        }

        document.addEventListener('DOMContentLoaded', () => {
            muatRingkasanNotifikasi(false);
            setInterval(() => {
                if (document.visibilityState === 'visible') muatRingkasanNotifikasi(true);
            }, 20000);
        });
        @endif
    </script>
    @if(\Illuminate\Support\Facades\Route::has('notifikasi.ringkas'))
        <div class="notif-toast-stack" id="notifToastStack" aria-live="polite"></div>
    @endif

    @stack('scripts')
</body>
</html>

