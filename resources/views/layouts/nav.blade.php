@php
    $u = auth()->user();
    $menu = [];

    $menu[] = ['label' => 'Utama', 'items' => [
        [$u->isSiswa() ? 'Beranda' : 'Dashboard', 'ri-dashboard-3-line', 'dashboard', 'dashboard'],
    ]];

    if ($u->isAdmin()) {
        $menu[] = ['label' => 'Master Data', 'items' => [
            ['Data Pengguna', 'ri-group-line', 'admin.pengguna.index', 'admin.pengguna.*'],
            ['Paket Ujian', 'ri-stack-line', 'admin.paket-ujian.index', ['admin.paket-ujian.index', 'admin.paket-ujian.show', 'admin.paket-ujian.pengawas.*']],
            ['Kelola Ruangan', 'ri-building-2-line', 'admin.ruang-ujian.index', ['admin.ruang-ujian.*', 'admin.paket-ujian.ruang.*']],
            ['Cetak Dokumen', 'ri-printer-line', 'admin.cetak-dokumen.index', ['admin.cetak-dokumen.*', 'admin.kartu-ujian.*', 'admin.cetak-jadwal.*', 'admin.paket-ujian.cetak-jadwal']],
            ['Pembatasan Ujian', 'ri-forbid-line', 'admin.pembatasan-ujian.index', 'admin.pembatasan-ujian.*'],
            ['Data Jurusan', 'ri-git-branch-line', 'admin.jurusan.index', 'admin.jurusan.*'],
            ['Data Kelas', 'ri-community-line', 'admin.kelas.index', 'admin.kelas.*'],
            ['Data Mapel', 'ri-book-read-line', 'admin.mapel.index', 'admin.mapel.*'],
            ['Kelola Eskul', 'ri-medal-line', 'admin.eskul.index', 'admin.eskul.*'],
            ['Pengaturan Sekolah', 'ri-settings-3-line', 'admin.pengaturan.index', 'admin.pengaturan.*'],
        ]];
        $menu[] = ['label' => 'Monitoring & Keamanan', 'items' => [
            ['Monitoring Ruangan', 'ri-radar-line', 'admin.monitoring-ruangan.index', 'admin.monitoring-ruangan.*'],
            ['Notifikasi Sistem', 'ri-notification-3-line', 'notifikasi.index', 'notifikasi.*'],
            ['Log Keamanan', 'ri-shield-keyhole-line', 'admin.log-keamanan.index', 'admin.log-keamanan.*'],
            ['Backup Database', 'ri-database-2-line', 'admin.backup-database.index', 'admin.backup-database.*'],
        ]];
    }

    if ($u->isPengajar()) {
        $mengajar = [];
        if ($u->isGuru()) {
            $mengajar[] = ['Mapel Saya', 'ri-book-open-line', 'guru.mapel.index', 'guru.mapel.*'];
        }
        if ($u->isGuru() || $u->isTendik()) {
            $mengajar[] = ['Tugas Pengawasan', 'ri-user-star-line', 'guru.pengawasan.index', 'guru.pengawasan.*'];
        }
        $mengajar[] = ['Kelola Ujian', 'ri-file-list-3-line', 'ujian.index', 'ujian.*'];
        $mengajar[] = ['Bank Soal', 'ri-questionnaire-line', 'soal.index', 'soal.*'];
        $mengajar[] = ['Rekap Nilai', 'ri-bar-chart-box-line', 'nilai.index', 'nilai.*'];
        $menu[] = ['label' => $u->isAdmin() ? 'Ujian & Penilaian' : 'Mengajar', 'items' => $mengajar];
    } elseif ($u->isTendik()) {
        $menu[] = ['label' => 'Pengawasan', 'items' => [
            ['Tugas Pengawasan', 'ri-user-star-line', 'guru.pengawasan.index', 'guru.pengawasan.*'],
        ]];
    }

    if ($u->isSiswa()) {
        $menu[] = ['label' => 'Belajar', 'items' => [
            ['Ujian', 'ri-edit-box-line', 'siswa.ujian.index', 'siswa.ujian.*'],
            ['Jadwal Ujian', 'ri-calendar-event-line', 'siswa.ujian.jadwal', 'siswa.ujian.jadwal*'],
            ['Mata Pelajaran', 'ri-book-read-line', 'siswa.mapel', 'siswa.mapel'],
            ['Riwayat Nilai', 'ri-award-line', 'siswa.nilai', 'siswa.nilai'],
            ['Kartu Ujian Saya', 'ri-id-card-line', 'siswa.kartu-ujian', 'siswa.kartu-ujian'],
        ]];
    }

    $menu[] = ['label' => 'Akun', 'items' => [
        ['Profil Saya', 'ri-user-settings-line', 'profil', 'profil*'],
        ['Tentang Aplikasi', 'ri-information-line', 'tentang', 'tentang'],
    ]];
@endphp
@foreach($menu as $group)
    <div class="nav-label">{{ $group['label'] }}</div>
    @foreach($group['items'] as [$label, $icon, $route, $pattern])
        @continue(! \Illuminate\Support\Facades\Route::has($route))
        <a href="{{ route($route) }}" class="{{ request()->routeIs(...(array) $pattern) ? 'active' : '' }}">
            <i class="{{ $icon }}"></i>
            <span>{{ $label }}</span>
        </a>
    @endforeach
@endforeach

