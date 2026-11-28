@extends('layouts.app')

@section('title', 'Tentang Aplikasi')
@section('page-title', 'Tentang Aplikasi')
@section('page-subtitle', 'Penjelasan, tugas tiap peran & panduan penggunaan')

@php $u = auth()->user(); @endphp

@push('styles')
<style>
    .about h3 { margin: 0 0 .5rem; font-size: 1.05rem; }
    .about ol, .about ul { margin: .25rem 0 .5rem 1.2rem; padding: 0; }
    .about li { margin-bottom: .3rem; line-height: 1.5; }
    .about .role-box { border: 1px solid var(--gray-200); border-radius: 10px; padding: .9rem 1rem; margin-bottom: .75rem; }
    .about .role-box.me { border-color: var(--blue-600); background: #eff6ff; }
    .about .role-box h4 { margin: 0 0 .35rem; font-size: .95rem; }
    .about .tag { display: inline-block; font-size: .68rem; font-weight: 700; background: #1d4ed8; color: #fff; border-radius: 4px; padding: 1px 6px; margin-left: .35rem; }
    .about details { border: 1px solid var(--gray-200); border-radius: 8px; padding: .55rem .85rem; margin-bottom: .45rem; }
    .about summary { cursor: pointer; font-weight: 600; }
</style>
@endpush

@section('content')
<div class="about">

    <div class="card card-accent mb-3"><div class="card-body">
        <h3><i class="ri-graduation-cap-line"></i> Apa itu HilalSmart?</h3>
        <p class="text-sm">
            <strong>HilalSmart</strong> adalah aplikasi Ujian Berbasis Komputer (CBT) dan LMS ringan milik
            <strong>SMK Plus Al Hilal Arjawinangun</strong>. Aplikasi ini dipakai untuk mengelola data sekolah,
            membuat bank soal, menyelenggarakan ujian online (UH, PTS, PAS, PAT, Tryout, Remedial), mencetak kartu dan jadwal ujian,
            mengatur ruang &amp; pengawas, sampai menilai dan merekap hasil.
        </p>
        <ul class="text-sm">
            <li><strong>Satu kegiatan ujian = satu Paket Ujian</strong> (misal PTS Ganjil 2026/2027) yang berisi banyak mapel.</li>
            <li><strong>Satu kartu ujian per siswa</strong> untuk semua mapel dalam paket, bukan satu kartu per mapel.</li>
            <li>Username &amp; password siswa dibuat <strong>Admin/Superadmin</strong>; siswa tidak bisa mengubahnya.</li>
            <li>Penilaian pilihan ganda otomatis; esai dinilai manual oleh guru.</li>
            <li>Keamanan: pelanggaran ujian (pindah tab, dll.) dicatat dan dibatasi, soal dapat diacak, akses siswa dapat ditahan (pembatasan ujian).</li>
        </ul>
    </div></div>

    <div class="card card-accent mb-3"><div class="card-body">
        <h3><i class="ri-team-line"></i> Peran &amp; Tugas</h3>

        <div class="role-box {{ $u->isSuperadmin() ? 'me' : '' }}">
            <h4>Superadmin @if($u->isSuperadmin())<span class="tag">Anda</span>@endif</h4>
            <ul class="text-sm">
                <li>Memiliki seluruh akses Admin, ditambah mengelola akun dan hak akses Admin.</li>
                <li>Dapat menggunakan menu <em>Coba Tampilan Pengguna</em> untuk melihat tampilan sebagai Admin, Guru, Tendik, atau Siswa.</li>
            </ul>
        </div>

        <div class="role-box {{ ($u->isAdmin() && ! $u->isSuperadmin()) ? 'me' : '' }}">
            <h4>Admin (Panitia Ujian) @if($u->isAdmin() && ! $u->isSuperadmin())<span class="tag">Anda</span>@endif</h4>
            <ul class="text-sm">
                <li>Mengelola data master: <strong>Pengguna</strong> (guru, tendik, siswa), <strong>Jurusan, Kelas, Mapel</strong>.</li>
                <li>Membuat username &amp; password siswa, termasuk <em>Buat Password Otomatis</em> secara sekaligus.</li>
                <li>Membuat <strong>Paket Ujian</strong>, memilih mapel, mengatur jadwal &amp; jam istirahat.</li>
                <li>Mengatur <strong>Ruang</strong> dan penempatan siswa, menetapkan/mengganti <strong>Pengawas</strong> per hari.</li>
                <li>Mencetak <strong>Kartu Ujian</strong>, <strong>Jadwal</strong>, dan <strong>Berita Acara</strong> harian.</li>
                <li>Memantau pelaksanaan secara langsung lewat <strong>Monitoring Ruangan</strong> (status pengawas hijau/merah, ruangan kosong, peserta hadir/mengerjakan/selesai), menerima <strong>Notifikasi</strong> perubahan, serta memeriksa <strong>Log Keamanan</strong> (IP, penyedia internet/ISP, lokasi, perangkat).</li>
                <li>Mengatur <strong>Pembatasan Ujian</strong> (siswa yang belum boleh mengikuti ujian, misal kendala administrasi).</li>
            </ul>
        </div>

        <div class="role-box {{ $u->isGuru() ? 'me' : '' }}">
            <h4>Guru @if($u->isGuru())<span class="tag">Anda</span>@endif</h4>
            <ul class="text-sm">
                <li>Mengelola <strong>Mapel Saya</strong> (mapel yang ditugaskan kepadanya).</li>
                <li>Membuat <strong>Bank Soal</strong> (pilihan ganda &amp; esai, dengan gambar/bacaan) dan memasangnya ke ujian.</li>
                <li>Untuk ujian resmi yang diatur Admin/Panitia (<strong>PTS, PAS, PAT, Paket Ujian</strong>), ujian langsung tampil sesuai mapel yang diampu &mdash; Guru tinggal klik <strong>Kelola Soal</strong>, <strong>Pratinjau</strong>, serta menilai esai / mengekspor <strong>Hasil</strong> tanpa mengubah jadwal atau pengaturannya.</li>
                <li>Dapat membuat &amp; mengatur jadwal ujian mandiri (<strong>UH, Tryout, Remedial, Lainnya</strong>) khusus untuk mapel yang ditugaskan.</li>
                <li>Bila ditunjuk sebagai pengawas: membuka <strong>Tugas Pengawasan</strong>, <strong>absen hadir</strong> pada hari-H, mengisi <strong>berita acara</strong>, atau menyatakan berhalangan.</li>
            </ul>
        </div>

        <div class="role-box {{ $u->isTendik() ? 'me' : '' }}">
            <h4>Tendik @if($u->isTendik())<span class="tag">Anda</span>@endif</h4>
            <ul class="text-sm"><li>Tenaga kependidikan. Dapat diberi hak Admin oleh Superadmin untuk membantu kepanitiaan dan dapat ditunjuk sebagai pengawas.</li></ul>
        </div>

        <div class="role-box {{ $u->isSiswa() ? 'me' : '' }}">
            <h4>Siswa @if($u->isSiswa())<span class="tag">Anda</span>@endif</h4>
            <ul class="text-sm">
                <li>Login dengan username &amp; password dari kartu ujian (tidak dapat diubah sendiri).</li>
                <li>Melihat <strong>Jadwal Ujian</strong> dan mengerjakan ujian saat waktunya (tombol aktif hanya ketika ujian berlangsung).</li>
                <li>Mencetak <strong>Kartu Ujian</strong> dan <strong>Jadwal</strong> cadangan, melihat riwayat nilai.</li>
                <li>Dilarang berpindah tab/aplikasi saat ujian; pelanggaran melebihi batas membuat ujian otomatis diakhiri.</li>
            </ul>
        </div>
    </div></div>

    <div class="card card-accent mb-3"><div class="card-body">
        <h3><i class="ri-route-line"></i> Alur Menyelenggarakan PTS / PAS (Admin)</h3>
        <ol class="text-sm">
            <li><strong>Siapkan data master</strong>: Jurusan → Kelas → Mapel → Pengguna (guru &amp; siswa). Tugaskan mapel ke guru di Data Mapel / Pengguna.</li>
            <li><strong>Buat Paket Ujian</strong>: menu <em>Paket Ujian</em> → isi nama (mis. “PTS Ganjil 2026/2027”), pilih jenis, tahun ajaran → <em>Buat Paket</em>.</li>
            <li><strong>Tambah mapel</strong>: di halaman paket, bagian <em>Langkah 1: Pilih Mapel yang Diujikan</em> → centang mapel yang diujikan, centang kelas peserta, isi tanggal &amp; jam awal → <em>Tambahkan Mapel</em>. Ujian per mapel dibuat otomatis.</li>
            <li><strong>Atur jadwal</strong>: di tabel <em>Langkah 2: Atur Tanggal &amp; Jam Tiap Mapel</em> ubah tanggal/jam tiap mapel → <em>Simpan Jadwal</em>. Isi <em>jam istirahat</em> di bagian Langkah 3 (Pengaturan Paket).</li>
            <li><strong>Pasang soal &amp; aktifkan ujian</strong>: menu <em>Kelola Ujian</em> → pilih ujian mapel → pasang/ambil soal → aktifkan. (Guru mapel dapat langsung memasang soalnya.)</li>
            <li><strong>Atur Ruang</strong>: lewat menu sidebar <em>Kelola Ruangan</em> (atau tombol <em>Ruang</em> di halaman Paket) → tambah/edit nama &amp; kapasitas Ruang 01, 02, … → <em>Atur Siswa</em> (pilih kelas, centang siswa, masukkan ke ruang).</li>
            <li><strong>Atur Pengawas</strong>: tombol <em>Pengawas</em> → pilih tanggal → pilih guru untuk tiap ruang (satu pengawas hanya satu ruang per hari) → simpan. Ganti kapan saja bila berhalangan.</li>
            <li><strong>Siapkan akun siswa</strong>: menu <em>Cetak Kartu Ujian</em> → <em>Buat Password Otomatis</em> bila perlu.</li>
            <li><strong>Cetak</strong>: <em>Cetak Kartu</em> (satu kartu semua mapel), <em>Cetak Jadwal</em>, dan <em>Berita Acara</em> per hari.</li>
            <li><strong>Hari pelaksanaan</strong>: guru pengawas absen &amp; mengisi berita acara; Admin memantau lewat <strong>Monitoring Ruangan</strong> (kotak hijau bila sudah ada pengawas, merah bila belum/berhalangan), melihat peserta hadir/mengerjakan/selesai, dan segera mengganti pengawas bila ada notifikasi berhalangan.</li>
            <li><strong>Setelah ujian</strong>: guru menilai esai, lalu rekap di <em>Rekap Nilai</em> / ekspor Excel.</li>
        </ol>
    </div></div>

    <div class="card card-accent mb-3"><div class="card-body">
        <h3><i class="ri-book-open-line"></i> Panduan Singkat per Peran</h3>

        <details @if($u->isAdmin()) open @endif>
            <summary>Admin / Superadmin</summary>
            <ul class="text-sm">
                <li><strong>Pengaturan Sekolah</strong>: atur <strong>Tahun Ajaran aktif</strong>, <strong>Semester (Ganjil / Genap)</strong>, serta <strong>Nama &amp; NIP Penandatangan Panitia</strong>. Judul Kartu Ujian, Judul Jadwal (mis. <em>PTS Ganjil / PTS Genap</em>), label <em>Panitia &lt;Jenis&gt; &lt;Semester&gt; &lt;Tahun Ajaran&gt;</em>, dan penandatangan pada kartu maupun jadwal otomatis mengikuti pengaturan ini.</li>
                <li><strong>Data Pengguna</strong>: tambah manual atau impor Excel; siswa memiliki isian <strong>NISN / NIS</strong> tersendiri (terpisah dari username login); reset password; nonaktifkan akun; buat password otomatis sekaligus; atur izin ujian siswa.</li>
                <li><strong>Pembatasan Ujian</strong>: seluruh daftar siswa tampil langsung. Filter kelas atau cari nama/NIS lalu klik tombol <strong>Batasi</strong> / <strong>Izinkan</strong> langsung di kolom aksi (atau centang banyak siswa untuk batasi/izinkan massal). Tombol ikon pengaturan di baris siswa dapat dipakai untuk pembatasan khusus per jenis/mapel/tanggal.</li>
                <li><strong>Paket Ujian → Ruang / Pengawas</strong>: lihat alur di atas.</li>
                <li><strong>Kelola Ujian</strong> (daftar lengkap + pengaturan jadwal dalam satu menu): filter per jenis (tab atas), kelas, mapel, paket, atau status. Gunakan tombol mode <strong>Daftar Lengkap</strong> untuk pasang soal, pratinjau soal, aktifkan/nonaktifkan, atau koreksi hasil, serta mode <strong>Pengaturan Jadwal</strong> untuk ubah waktu mulai, selesai, durasi, dan aktivasi banyak ujian sekaligus.</li>
                <li><strong>Cetak Jadwal</strong>: dapat dibuka langsung dari menu sidebar <strong>Cetak Jadwal Ujian</strong>, halaman <em>Paket Ujian</em>, <em>Kelola Ujian</em>, atau <em>Cetak Kartu Ujian</em>. Mendukung cetak per Paket maupun per Jenis Ujian (PTS/PAS/PAT/dll.), ganti tanggal surat, jam istirahat cepat, label panitia, serta nama penandatangan langsung sebelum print.</li>
                <li><strong>Cetak Kartu Ujian</strong>: satu kartu ringkas per siswa berlogo SMK (nama, isian <strong>NISN / NIS</strong>, kelas/jurusan, ruang/kursi, username &amp; password) dengan judul mengikuti semester aktif (mis. <em>PTS Ganjil / Genap</em>) dan ditandatangani oleh <strong>Panitia</strong> (otomatis sesuai jenis ujian, semester, tahun ajaran &amp; nama yang diatur di Pengaturan Sekolah); jadwal dicetak terpisah.</li>
                <li><strong>Berita Acara</strong>: halaman <em>Pengawas</em> → tombol <em>Cetak Berita Acara</em> pada tanggal terpilih (semua ruang dalam satu hari).</li>
                <li><strong>Monitoring Ruangan</strong> (menu Monitoring &amp; Keamanan): pantau ruangan kosong atau terisi, status pengawas (<span class="text-green fw-600">kotak hijau</span> = ada pengawas, <span class="text-red fw-600">kotak merah</span> = belum ada pengawas / berhalangan), diagram persentase kehadiran &amp; progres, serta daftar nama peserta yang sedang mengerjakan, sudah selesai, dan belum mulai.</li>
                <li><strong>Notifikasi Perubahan &amp; Lonceng Topbar</strong>: setiap perubahan data, penugasan/berhalangan pengawas, atau pelanggaran ujian memunculkan notifikasi di lonceng kanan atas dan halaman <em>Notifikasi Sistem</em>.</li>
                <li><strong>Log Keamanan</strong>: merekam seluruh aktivitas pengguna, gagal masuk, dan akses halaman beserta alamat IP, penyedia internet/ISP, lokasi perkiraan, indikasi proxy/VPN, serta jenis perangkat, OS, dan browser (dapat diekspor CSV).</li>
            </ul>
        </details>

        <details @if($u->isGuru()) open @endif>
            <summary>Guru</summary>
            <ul class="text-sm">
                <li><strong>Bank Soal</strong>: tambah soal manual atau impor; unduh template pada menu Bank Soal.</li>
                <li><strong>Kelola Ujian</strong>: menampilkan ujian untuk mapel yang ditugaskan kepada Anda. Untuk ujian resmi dari Admin/Panitia (<strong>PTS, PAS, PAT, Paket Ujian</strong>), jadwal &amp; pengaturannya dikunci panitia sehingga Anda langsung klik <strong>Kelola Soal</strong>, <strong>Pratinjau</strong>, atau <strong>Hasil</strong>. Untuk ujian mandiri (UH, Tryout, Remedial, Lainnya), Anda bisa membuat, mengatur jadwal/durasi/KKM, dan mengaktifkannya sendiri.</li>
                <li><strong>Kelola Soal Ujian</strong>: pada halaman soal ujian, Anda bisa langsung <strong>Impor / Ekspor Excel</strong>, mengambil soal acak atau memilih dari Bank Soal (termasuk <strong>Edit</strong> maupun <strong>Hapus</strong> satuan/terpilih langsung di panel Bank Soal), <strong>mengatur urutan soal</strong> dengan menarik ke atas/bawah atau tombol panah, serta <strong>menggabungkan beberapa soal (misal No. 1 s.d. 5) agar tampil bersamaan dalam satu halaman</strong>.</li>
                <li><strong>Pratinjau &amp; Hasil</strong>: cek tampilan soal (termasuk grup halaman) sebelum ujian dimulai, serta lihat <strong>Hasil</strong> untuk menilai esai dan mengekspor nilai (opsi izinkan ulang ujian tersedia untuk ujian mandiri guru atau oleh Admin).</li>
                <li><strong>Tugas Pengawasan</strong>: tombol <em>Absen Hadir</em> aktif hanya pada tanggal tugas. Jika tidak bisa hadir, isi alasan lewat <em>Saya Berhalangan</em> agar Admin menunjuk pengganti. Isi berita acara setelah ujian selesai.</li>
            </ul>
        </details>

        <details @if($u->isSiswa()) open @endif>
            <summary>Siswa</summary>
            <ul class="text-sm">
                <li>Masuk memakai username &amp; password pada kartu ujian. Jika lupa, minta kepada Admin/panitia.</li>
                <li>Pada menu <em>Ujian</em>, tekan <em>Mulai</em> saat jadwal berlangsung, pastikan koneksi stabil dan jangan berpindah tab.</li>
                <li>Jawaban tersimpan otomatis; tekan <em>Selesai</em> setelah yakin.</li>
                <li>Kartu hilang? Cetak ulang di <em>Kartu Ujian Saya</em>; jadwal dapat dicetak di sana juga.</li>
            </ul>
        </details>
    </div></div>

    <div class="card card-accent mb-3"><div class="card-body">
        <h3><i class="ri-question-line"></i> Tanya Jawab</h3>
        <details><summary>Bagaimana cara melihat pengawas ruangan yang kosong atau peserta yang sedang ujian?</summary>
            <p class="text-sm">Buka menu <em>Monitoring Ruangan</em>. Ruangan dengan kotak <strong>merah</strong> berarti belum memiliki pengawas atau pengawasnya berhalangan; kotak <strong>hijau</strong> berarti pengawas sudah ditetapkan. Klik <em>Lihat Peserta</em> pada kotak ruangan untuk melihat daftar nama yang hadir, sedang mengerjakan, sudah selesai, atau belum mulai.</p></details>
        <details><summary>Bagaimana mengecek keamanan &amp; siapa yang mengakses sistem?</summary>
            <p class="text-sm">Buka menu <em>Log Keamanan</em> untuk melihat waktu akses, pengguna, aktivitas, alamat IP, ISP jaringan, lokasi perkiraan, perangkat/OS/browser, serta riwayat gagal login atau pelanggaran ujian. Gunakan tombol <em>Ekspor CSV</em> untuk arsip audit.</p></details>
        <details><summary>Mapel tidak muncul di Paket Ujian?</summary>
            <p class="text-sm">Pastikan mapel sudah ada di <em>Data Mapel</em>. Mapel yang sudah masuk paket ditandai “sudah ada” dan tidak bisa ditambahkan dua kali.</p></details>
        <details><summary>Kartu ujian kosong / tidak ada mapel?</summary>
            <p class="text-sm">Kartu hanya menampilkan mapel yang kelas tujuannya sama dengan kelas siswa. Cek kelas peserta pada mapel di paket tersebut.</p></details>
        <details><summary>Siswa tidak bisa mulai ujian?</summary>
            <p class="text-sm">Periksa: ujian sudah <em>aktif</em>, waktu sedang berlangsung, soal sudah terpasang, dan siswa tidak sedang dibatasi di menu Pembatasan Ujian.</p></details>
        <details><summary>Muncul halaman “419 Halaman Kedaluwarsa”?</summary>
            <p class="text-sm">Sesi habis karena halaman dibiarkan terlalu lama. Muat ulang halaman lalu login kembali.</p></details>
        <details><summary>Pengawas berhalangan mendadak?</summary>
            <p class="text-sm">Admin membuka <em>Paket Ujian → Pengawas</em>, memilih tanggal, mengganti nama pengawas pada ruang itu, lalu menyimpan. Absen pengganti dimulai dari awal.</p></details>
    </div></div>

    <div class="card card-accent mb-3"><div class="card-body">
        <h3><i class="ri-history-line"></i> Riwayat Pembaruan</h3>
        <ul class="text-sm">
            <li><strong>28 Nov 2026</strong> &mdash; Data Pengguna untuk Admin &amp; Superadmin kini selalu menampilkan <strong>username dan password terbaru</strong> setiap pengguna (baik saat diubah oleh Admin/Superadmin, diubah sendiri oleh Guru/Tendik/Admin di <em>Profil Saya</em>, maupun tersinkron otomatis saat login), sedangkan akun <strong>Siswa</strong> tetap terkunci dan tidak dapat mengubah username maupun password sendiri.</li>
            <li><strong>28 Nov 2026</strong> &mdash; Menambahkan tombol <strong>Hapus</strong> satuan, <strong>Hapus Terpilih</strong> massal, dan tombol <strong>Edit</strong> langsung di panel <em>Pilih dari Bank Soal</em> pada halaman <em>Kelola Soal Ujian</em>.</li>
            <li><strong>28 Nov 2026</strong> &mdash; Penambahan <strong>Impor / Ekspor Excel</strong> langsung di halaman <em>Kelola Soal Ujian</em>, fitur atur <strong>Urutan Soal</strong> (tarik-lepas &amp; tombol panah atas/bawah), serta fitur <strong>Gabung Soal 1 Halaman</strong> (misal No. 1 s.d. 5 tampil bersamaan di Pratinjau maupun Ujian Siswa).</li>
            <li><strong>28 Nov 2026</strong> &mdash; Menambahkan tombol <strong>Simpan</strong> per baris mata pelajaran pada jadwal <em>Paket Ujian</em> lengkap dengan penanda status (<em>Belum disimpan / Tersimpan</em>) agar bisa langsung menyimpan satu mapel tertentu tanpa mengganggu baris lain.</li>
            <li><strong>28 Nov 2026</strong> &mdash; Menghapus <strong>Paket Ujian</strong> atau mapel di dalam paket kini otomatis menghapus jadwal ujian terkait di <em>Kelola Ujian</em> (soal di Bank Soal tetap aman), serta penambahan fitur centang &amp; <strong>Hapus Terpilih</strong> massal pada halaman <em>Kelola Ujian</em>.</li>
            <li><strong>28 Nov 2026</strong> &mdash; Menambahkan tombol <strong>Edit</strong> (ubah nama, jenis, tahun ajaran, semester) dan tombol <strong>Hapus</strong> langsung di halaman daftar <em>Paket Ujian</em>.</li>
            <li><strong>27 Nov 2026</strong> &mdash; Penyempurnaan bahasa agar lebih mudah dipahami di seluruh peran (Admin, Superadmin, Guru, Tendik, Siswa), perbaikan alur tombol cepat di dashboard, penambahan pengecekan data kosong agar tidak memicu error, perbaikan filter cetak kartu per 1 siswa, tahun ajaran kelas otomatis mengikuti Pengaturan Sekolah, serta penghapusan file tes bawaan tidak terpakai.</li>
            <li><strong>27 Nov 2026</strong> &mdash; Perubahan label <strong>Pengaturan Jadwal</strong> (menggantikan istilah "Atur Jadwal Serempak") serta pembaruan tanda tangan Kartu Ujian &amp; Cetak Jadwal menjadi <strong>Panitia &lt;Jenis Ujian&gt; &lt;Semester&gt; &lt;Tahun Ajaran&gt;</strong> dengan input <strong>Nama Penandatangan Panitia</strong> di Pengaturan Sekolah maupun toolbar Cetak Jadwal.</li>
            <li><strong>27 Nov 2026</strong> &mdash; Menambahkan menu langsung <strong>Cetak Jadwal Ujian</strong> di sidebar (Master Data) serta tombol akses cepat di <em>Paket Ujian</em> dan <em>Kelola Ujian</em>; mendukung cetak jadwal per Paket maupun per Jenis Ujian dengan filter kelas, tanggal surat, jam istirahat opsional, dan format resmi sekolah.</li>
            <li><strong>27 Nov 2026</strong> &mdash; Pembatasan halaman Guru pada ujian resmi (<strong>PTS, PAS, PAT, Paket Ujian</strong>, &amp; ujian buatan Admin/Superadmin): ujian otomatis tampil di daftar Guru sesuai mapel, jadwal &amp; pengaturannya dikunci oleh Panitia/Admin sehingga Guru langsung klik <strong>Kelola Soal</strong>, <strong>Preview</strong>, dan <strong>Hasil</strong>. Guru tetap leluasa mengatur ujian mandiri (UH, Tryout, Remedial, Lainnya).</li>
            <li><strong>27 Nov 2026</strong> — Audit &amp; pembersihan kode tidak terpakai (fungsi jadwal lama, CSS cetak lama, variabel kartu yang tak terpakai) serta perbaikan kompilasi tampilan pada halaman Mapel Guru &amp; Pengerjaan Ujian Siswa.</li>
            <li><strong>27 Nov 2026</strong> — Menambahkan menu <strong>Pengaturan Sekolah</strong> (Tahun Ajaran, Semester Ganjil/Genap, Nama &amp; NIP Kepala Sekolah, Kota Surat). Kartu Ujian &amp; Cetak Jadwal otomatis menyesuaikan label semester (mis. <em>PTS Ganjil / Genap</em>), tahun ajaran, dan tanda tangan <strong>Kepala Sekolah</strong> di kartu.</li>
            <li><strong>27 Nov 2026</strong> — Penggabungan menu <strong>Kelola Ujian</strong> dan <strong>Jadwal Serempak</strong> menjadi satu halaman terpadu (dilengkapi tab jenis, filter kelas/mapel/paket/status, serta switch mode Daftar Lengkap &amp; Atur Jadwal Serempak).</li>
            <li><strong>27 Nov 2026</strong> — Menambahkan tombol &amp; modal <strong>Edit Ruang</strong> (ubah nama &amp; kapasitas ruang yang sudah dibuat) beserta validasi kapasitas peserta.</li>
            <li><strong>27 Nov 2026</strong> — Menambahkan menu langsung <strong>Kelola Ruangan</strong> di sidebar (Master Data) + perbaikan bug Blade 500 pada halaman <em>Log Keamanan</em> dan <em>Monitoring Ruangan</em>.</li>
            <li><strong>27 Nov 2026</strong> — Penambahan isian <strong>NISN / NIS</strong> siswa (form, pencarian, impor/ekspor Excel); Kartu Ujian menampilkan isian NISN/NIS tersebut dan hanya memakai logo SMK.</li>
            <li><strong>27 Nov 2026</strong> — Kartu ujian dibuat ringkas (tanpa tabel jadwal di kartu); format <strong>Cetak Jadwal</strong> diperbarui mengikuti format resmi kop surat &amp; matriks tingkat/jurusan sekolah dengan baris istirahat kuning.</li>
            <li><strong>27 Nov 2026</strong> — Penyederhanaan menu <strong>Pembatasan Ujian</strong>: langsung menampilkan daftar seluruh siswa (filter kelas &amp; pencarian nama/NIS) dengan tombol 1-klik <em>Batasi / Izinkan</em> serta aksi massal.</li>
            <li><strong>27 Nov 2026</strong> — Menambahkan <strong>Monitoring Ruangan</strong> (diagram persentase, kotak hijau/merah pengawas, detail peserta), <strong>Notifikasi Perubahan</strong> otomatis di topbar &amp; halaman notifikasi, serta <strong>Log Keamanan Lengkap</strong> (IP, ISP, lokasi, perangkat, OS, browser, ekspor CSV).</li>
            <li><strong>27 Nov 2026</strong> — Halaman Tentang Aplikasi; tambah mapel langsung di Paket Ujian (banyak mapel sekaligus); pembersihan fitur lama (cetak jadwal per jenis dipindah ke Paket Ujian).</li>
            <li><strong>27 Nov 2026</strong> — Paket Ujian: satu kartu per siswa untuk semua mapel, cetak jadwal dengan istirahat, ruang &amp; penempatan siswa, jadwal pengawas, absen pengawas, berita acara harian.</li>
        </ul>
        <div class="text-xs text-muted">Halaman ini diperbarui setiap ada perubahan fitur atau alur aplikasi.</div>
    </div></div>

    <div class="text-xs text-muted" style="text-align:center;padding:.5rem;">
        HilalSmart · SMK Plus Al Hilal Arjawinangun
    </div>
</div>
@endsection
