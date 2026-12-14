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
            mengatur ruang &amp; pengawas, memantau pelaksanaan secara langsung, sampai menilai dan merekap hasil.
        </p>
        <ul class="text-sm">
            <li><strong>Satu kegiatan ujian = satu Paket Ujian</strong> (misal PTS Ganjil 2026/2027) yang berisi banyak mata pelajaran.</li>
            <li><strong>Satu kartu ujian per siswa</strong> untuk semua mata pelajaran (termasuk mapel reguler maupun mapel Eskul lintas kelas) dalam satu Paket Ujian, lengkap dengan NISN/NIS, ruang, username, password, dan tanda tangan <strong>Panitia</strong>. Cetak jadwalnya pun tetap menyatu dalam satu tabel resmi.</li>
            <li><strong>Akun siswa terkunci &amp; sandi angka 6 digit</strong>: username &amp; password siswa (maksimal 6 digit angka acak) diatur penuh oleh <strong>Admin/Superadmin</strong> (siswa tidak bisa mengubahnya sendiri). Pengguna non-siswa (Guru, Tendik, Admin, Superadmin) dapat mengganti username maupun kata sandi di <em>Profil Saya</em> dan data terbarunya selalu tampil di <em>Data Pengguna</em>.</li>
            <li><strong>Soal fleksibel</strong>: mendukung Pilihan Ganda (penilaian otomatis), Esai (penilaian manual oleh guru), gambar/wacana, pengurutan soal tarik-lepas, dan penggabungan beberapa soal dalam satu halaman.</li>
            <li><strong>Keamanan terjaga</strong>: pelanggaran pindah tab/aplikasi dicatat dan dibatasi, soal dapat diacak, serta akses ujian siswa dapat ditahan lewat menu <em>Pembatasan Ujian</em>.</li>
        </ul>
    </div></div>

    <div class="card card-accent mb-3"><div class="card-body">
        <h3><i class="ri-team-line"></i> Peran &amp; Tugas</h3>

        <div class="role-box {{ $u->isSuperadmin() ? 'me' : '' }}">
            <h4>Superadmin @if($u->isSuperadmin())<span class="tag">Anda</span>@endif</h4>
            <ul class="text-sm">
                <li>Memiliki seluruh akses Admin, ditambah mengelola akun dan hak akses Admin/Superadmin lainnya.</li>
                <li>Dapat melihat username &amp; password terbaru semua akun di <strong>Data Pengguna</strong> serta menggunakan menu <em>Coba Tampilan Pengguna</em> untuk melihat aplikasi sebagai Admin, Guru, Tendik, atau Siswa.</li>
            </ul>
        </div>

        <div class="role-box {{ ($u->isAdmin() && ! $u->isSuperadmin()) ? 'me' : '' }}">
            <h4>Admin (Panitia Ujian) @if($u->isAdmin() && ! $u->isSuperadmin())<span class="tag">Anda</span>@endif</h4>
            <ul class="text-sm">
                <li>Mengelola data master: <strong>Data Pengguna</strong> (guru, tendik, siswa), <strong>Jurusan, Kelas, Mapel</strong>, dan <strong>Pengaturan Sekolah</strong> (Tahun Ajaran, Semester, Nama Penandatangan Panitia).</li>
                <li>Melihat <strong>username &amp; password terbaru</strong> pengguna, membuat akun &amp; password siswa (manual, impor Excel, maupun <em>Buat Password Otomatis</em> sekaligus).</li>
                <li>Membuat, mengedit, maupun menghapus <strong>Paket Ujian</strong>, menambah mapel ke paket, menyimpan jadwal <strong>per baris mapel</strong> atau serempak, serta mengatur jam istirahat.</li>
                <li>Mengatur <strong>Kelola Ruangan</strong>, menempatkan siswa ke ruang/kursi, serta menetapkan atau mengganti <strong>Pengawas</strong> per hari.</li>
                <li>Mereset ujian siswa satu per satu atau <strong>massal dengan centang</strong> di <strong>Hasil &amp; Monitoring Peserta</strong>. Mencetak seluruh berkas ujian secara terpusat di menu <strong>Cetak Dokumen</strong>: <strong>Jadwal Ujian</strong>, <strong>Daftar Hadir Siswa</strong>, <strong>Berita Acara Ujian</strong>, <strong>Jadwal Pengawas</strong>, <strong>Daftar Hadir Pengawas</strong>, dan <strong>Kartu Ujian Peserta</strong>.</li>
                <li>Memantau pelaksanaan lewat <strong>Monitoring Ruangan</strong> (status pengawas hijau/merah, ruangan kosong, peserta hadir/mengerjakan/selesai), memeriksa <strong>Notifikasi Sistem</strong>, <strong>Log Keamanan</strong>, serta mengatur <strong>Pembatasan Ujian</strong>.</li>
                <li>Melakukan <strong>Backup Database</strong> (ekspor ke arsip server/unduh <code>.sql.gz</code> dan impor/pulihkan data) lengkap dengan info <strong>waktu terakhir dibackup</strong> dan <strong>terakhir diimport</strong> sebagai cadangan setelah ujian selesai.</li>
            </ul>
        </div>

        <div class="role-box {{ $u->isGuru() ? 'me' : '' }}">
            <h4>Guru @if($u->isGuru())<span class="tag">Anda</span>@endif</h4>
            <ul class="text-sm">
                <li>Mengelola <strong>Mapel Saya</strong> (mapel yang ditugaskan kepadanya).</li>
                <li>Membuat <strong>Bank Soal</strong> (pilihan ganda &amp; esai, dengan gambar/video/bacaan) serta mengimpor/mengekspor Excel.</li>
                <li>Untuk ujian resmi dari Admin/Panitia (<strong>PTS, PAS, PAT, Paket Ujian</strong>), ujian langsung tampil di <strong>Kelola Ujian</strong> sesuai mapel yang diampu &mdash; Guru tinggal klik <strong>Kelola Soal</strong>, <strong>Pratinjau</strong>, atau <strong>Hasil</strong> tanpa mengubah jadwal maupun pengaturan panitia.</li>
                <li>Dapat membuat &amp; mengatur jadwal ujian mandiri (<strong>UH, Tryout, Remedial, Lainnya</strong>) khusus untuk mapel yang ditugaskan.</li>
                <li>Di <strong>Kelola Soal Ujian</strong>: langsung Impor/Ekspor Excel, memilih, mengedit, atau menghapus soal Bank Soal, mengatur <strong>Urutan Soal</strong> (tarik-lepas / tombol panah), serta <strong>Gabung Soal 1 Halaman</strong> (misal No. 1 s.d. 5 tampil bersamaan).</li>
                <li>Bila ditunjuk sebagai pengawas: membuka <strong>Tugas Pengawasan</strong>, <strong>absen hadir</strong> pada hari-H, memantau <strong>kehadiran &amp; status pengerjaan peserta</strong> di ruang yang diawasi, menyesuaikan status (<em>Hadir / Sakit / Izin / Alfa</em>), melihat <strong>detail pelanggaran peserta</strong>, mencetak <strong>Daftar Hadir Ruangan</strong>, mengisi <strong>berita acara</strong>, atau menyatakan berhalangan.</li>
                <li>Dapat memperbarui profil, <strong>username</strong>, dan kata sandi sendiri di menu <strong>Profil Saya</strong>.</li>
            </ul>
        </div>

        <div class="role-box {{ $u->isTendik() ? 'me' : '' }}">
            <h4>Tendik @if($u->isTendik())<span class="tag">Anda</span>@endif</h4>
            <ul class="text-sm"><li>Tenaga kependidikan. Dapat mengelola profil, username, dan kata sandinya di <em>Profil Saya</em>, ditunjuk sebagai pengawas ruang, atau diberi hak <strong>Admin</strong> oleh Superadmin untuk membantu kepanitiaan ujian.</li></ul>
        </div>

        <div class="role-box {{ $u->isSiswa() ? 'me' : '' }}">
            <h4>Siswa @if($u->isSiswa())<span class="tag">Anda</span>@endif</h4>
            <ul class="text-sm">
                <li>Masuk memakai username &amp; password dari kartu ujian (tidak dapat mengubah username maupun password sendiri).</li>
                <li>Melihat <strong>Jadwal Ujian</strong> dan mengerjakan ujian saat jadwal berlangsung (mendukung tampilan beberapa soal sekaligus dalam satu halaman sesuai pengaturan guru).</li>
                <li>Mencetak <strong>Kartu Ujian</strong> dan <strong>Jadwal</strong> cadangan, melihat <strong>Mata Pelajaran</strong> serta <strong>Riwayat Nilai</strong>.</li>
                <li>Dilarang berpindah tab/aplikasi saat ujian; pelanggaran melebihi batas membuat ujian otomatis diakhiri.</li>
            </ul>
        </div>
    </div></div>

    <div class="card card-accent mb-3"><div class="card-body">
        <h3><i class="ri-route-line"></i> Alur Menyelenggarakan PTS / PAS / PAT (Admin &amp; Guru)</h3>
        <ol class="text-sm">
            <li><strong>Atur Tahun Ajaran &amp; Panitia</strong>: buka <em>Pengaturan Sekolah</em> → sesuaikan Tahun Ajaran, Semester aktif (Ganjil/Genap), Nama &amp; NIP Penandatangan Panitia, dan Kota Surat.</li>
            <li><strong>Siapkan data master</strong>: pastikan Jurusan, Kelas, Mapel, dan Pengguna (guru &amp; siswa, termasuk penugasan guru mapel) sudah lengkap.</li>
            <li><strong>Buat Paket Ujian</strong>: buka <em>Paket Ujian</em> → isi nama (mis. &ldquo;PTS Ganjil 2026/2027&rdquo;), pilih jenis &amp; semester, tahun ajaran → klik <em>Buat Paket</em>. (Bila perlu ubah info atau jam istirahat paket, klik <strong>Edit / Pengaturan</strong> pada daftar paket.)</li>
            <li><strong>Buat Ujian &amp; Masukkan ke Paket di Kelola Ujian</strong>: pada halaman <em>Kelola Ujian → Buat Ujian</em>, pilih <strong>Masukkan ke Paket Ujian</strong>, centang 1 atau banyak mapel sekaligus, pilih target peserta (Kelas / Eskul / Siswa Perorangan), serta atur waktu awal &amp; durasi. (Aturan jadwal per mapel juga dapat disesuaikan di <em>Pengaturan Jadwal</em> maupun tabel ringkasan <em>Paket Ujian</em>.)</li>
            <li><strong>Guru mengisi soal</strong>: ujian langsung muncul otomatis di menu <em>Kelola Ujian</em> guru mapel. Guru klik <em>Kelola Soal</em> untuk impor Excel, pilih/edit/hapus dari Bank Soal, atur urutan, gabung soal per halaman, lalu cek lewat <em>Pratinjau</em>.</li>
            <li><strong>Atur Ruangan &amp; Pengawas</strong>: buka <em>Kelola Ruangan</em> untuk membuat ruang dan menempatkan siswa; lalu buka <em>Pengawas</em> pada paket untuk menugaskan guru pengawas per hari &amp; ruang.</li>
            <li><strong>Siapkan akun &amp; cetak dokumen</strong>: gunakan <em>Buat Password Otomatis</em> bila diperlukan, cek status siswa di <em>Pembatasan Ujian</em>, lalu buka menu <strong>Cetak Dokumen</strong> untuk mencetak <strong>Jadwal Ujian</strong>, <strong>Daftar Hadir Siswa</strong>, <strong>Berita Acara</strong>, <strong>Jadwal Pengawas</strong>, <strong>Daftar Hadir Pengawas</strong>, dan <strong>Kartu Ujian Peserta</strong>.</li>
            <li><strong>Hari pelaksanaan</strong>: pengawas absen &amp; mengisi berita acara lewat <em>Tugas Pengawasan</em>; Admin memantau lewat <em>Monitoring Ruangan</em> (kotak hijau/merah &amp; progres peserta) dan <em>Notifikasi</em>, serta mencetak <em>Berita Acara</em> harian.</li>
            <li><strong>Setelah ujian</strong>: guru menilai jawaban esai di menu <em>Hasil</em> ujian, lalu lihat rekap keseluruhan di <em>Rekap Nilai</em> / ekspor Excel. Admin disarankan melakukan <strong>Backup Database</strong> sebagai arsip pengaman setelah ujian selesai.</li>
        </ol>
    </div></div>

    <div class="card card-accent mb-3"><div class="card-body">
        <h3><i class="ri-book-open-line"></i> Panduan Singkat per Peran</h3>

        <details @if($u->isAdmin()) open @endif>
            <summary>Admin / Superadmin</summary>
            <ul class="text-sm">
                <li><strong>Pengaturan Sekolah</strong>: atur <strong>Tahun Ajaran aktif</strong>, <strong>Semester (Ganjil / Genap)</strong>, serta <strong>Nama &amp; NIP Penandatangan Panitia</strong>. Judul Kartu Ujian, Judul Jadwal, label <em>Panitia &lt;Jenis&gt; &lt;Semester&gt; &lt;Tahun Ajaran&gt;</em>, dan penandatangan pada kartu, jadwal, maupun berita acara otomatis mengikuti pengaturan ini.</li>
                <li><strong>Data Pengguna</strong>: kolom <em>Akun Login</em> menampilkan <strong>username dan password terbaru</strong> setiap pengguna (baik diubah oleh Admin/Superadmin maupun diubah sendiri oleh pengguna non-siswa di Profil Saya; untuk akun lama yang belum tercatat, password otomatis terekam saat pengguna login). Password <strong>Siswa</strong> dibatasi angka maksimal <strong>6 digit</strong>, lengkap dengan 3 cara reset acak otomatis: 1 siswa, beberapa siswa terpilih (centang lalu klik <em>Reset Acak Siswa Terpilih</em>), dan reset massal semua siswa / per kelas / per eskul.</li>
                <li><strong>Kelola Eskul &amp; Peserta Perorangan</strong>: daftarkan ekstrakurikuler lintas kelas lewat menu <em>Kelola Eskul</em> (dan kaitkan ke mapel bila perlu di <em>Data Mapel</em>). Pada form <em>Buat/Edit Ujian</em> maupun <em>Paket Ujian</em>, peserta ujian bisa dipilih per <strong>Kelas</strong>, per <strong>Eskul</strong>, maupun per <strong>Siswa Perorangan</strong>. Mapel eskul tetap tergabung dalam Paket Ujian yang sama, siswa tetap memakai <strong>1 kartu login</strong>, dan jadwal tetap <strong>menyatu</strong> saat dicetak.</li>
                <li><strong>Paket Ujian</strong>: berfokus pada pembuatan wadah paket kegiatan (<strong>Buat / Edit / Pengaturan Istirahat / Hapus</strong> paket, atur <strong>Ruang</strong>, atur <strong>Pengawas</strong>, cetak <strong>Kartu</strong> &amp; <strong>Jadwal</strong>). Menghapus paket otomatis membersihkan jadwal ujian terkait di <em>Kelola Ujian</em> tanpa menghapus Bank Soal.</li>
                <li><strong>Kelola Ujian</strong>: satu tempat utama untuk membuat &amp; mengatur ujian mapel (termasuk memilih <strong>Masukkan ke Paket Ujian</strong> agar tidak tumpang tindih), mengatur peserta (Kelas/Eskul/Perorangan), kelola soal, pratinjau, hasil, tombol <strong>Aktifkan Semua</strong> / <strong>Nonaktifkan Semua</strong>, tombol aktif/nonaktif <strong>per mapel</strong>, maupun centang beberapa mapel untuk <strong>Aktifkan / Nonaktifkan / Hapus Terpilih</strong> (tersedia di mode <em>Daftar Lengkap</em> maupun <em>Pengaturan Jadwal</em>).</li>
                <li><strong>Cetak Dokumen Panitia</strong>: buka satu menu <strong>Cetak Dokumen</strong> di sidebar untuk memilih Paket Ujian lalu mencetak ke-6 berkas resmi: <strong>1. Jadwal Ujian</strong>, <strong>2. Daftar Hadir Siswa</strong> (kolom per mata pelajaran — tersedia mode <em>1 Lembar Per Ruangan</em> maupun <em>Rekapan Semua Ruangan</em> di Admin/Superadmin), <strong>3. Berita Acara Ujian</strong> (termasuk formulir kosong tiap ruang), <strong>4. Jadwal Pengawas</strong> (rencana tugas sebelum ujian: Matriks Hari &times; Ruang atau Rincian Per Hari + rekap penjadwalan), <strong>5. Daftar Hadir Pengawas</strong> (khusus pengawas yang sudah absen/menyimpan daftar hadir + rekap kehadiran terpisah), dan <strong>6. Cetak Kartu Ujian Peserta</strong>.</li>
                <li><strong>Pembatasan Ujian</strong>: tampilkan seluruh siswa, filter kelas atau cari nama/NIS, lalu klik <strong>Batasi / Izinkan</strong> (1-klik atau massal) serta aturan khusus per jenis/mapel/tanggal.</li>
                <li><strong>Monitoring Ruangan, Notifikasi &amp; Log Keamanan</strong>: pantau kehadiran pengawas (<span class="text-green fw-600">hijau</span> = hadir/ditetapkan, <span class="text-red fw-600">merah</span> = kosong/berhalangan), progres peserta, lonceng notifikasi perubahan data, dan log aktivitas keamanan lengkap.</li>
                <li><strong>Backup Database</strong>: ekspor seluruh data (pengguna, bank soal, jadwal, jawaban, nilai) setelah ujian selesai ke server atau unduh langsung (<code>.sql.gz</code>/<code>.sql</code>), lihat <strong>waktu terakhir dibackup &amp; terakhir diimport</strong>, serta pulihkan dari arsip atau unggahan komputer (otomatis membuat backup pengaman sebelum menimpa data).</li>
            </ul>
        </details>

        <details @if($u->isGuru()) open @endif>
            <summary>Guru</summary>
            <ul class="text-sm">
                <li><strong>Bank Soal</strong>: tambah soal manual (PG/Esai, gambar, video YouTube, wacana) atau impor/ekspor Excel; unduh template pada halaman Bank Soal atau langsung di dalam ujian.</li>
                <li><strong>Kelola Ujian</strong>: menampilkan ujian untuk mapel yang ditugaskan kepada Anda. Untuk ujian resmi dari Admin/Panitia (<strong>PTS, PAS, PAT, Paket Ujian</strong>), jadwal &amp; pengaturannya dikunci panitia sehingga Anda langsung klik <strong>Kelola Soal</strong>, <strong>Pratinjau</strong>, atau <strong>Hasil</strong>. Untuk ujian mandiri (UH, Tryout, Remedial, Lainnya), Anda leluasa membuat, mengatur target peserta (<strong>Kelas, Eskul, maupun Siswa Perorangan</strong>), mengatur jadwal/durasi/KKM, mengaktifkan, dan menghapus ujian.</li>
                <li><strong>Kelola Soal Ujian</strong>: tersedia tombol <strong>Impor / Ekspor Excel</strong> langsung di halaman ujian, <strong>Ambil Soal Acak</strong>, <strong>Buat Soal Baru</strong>, serta panel <em>Pilih dari Bank Soal</em> yang dilengkapi tombol <strong>Edit</strong>, <strong>Hapus</strong> satuan, dan <strong>Hapus Terpilih</strong> massal.</li>
                <li><strong>Urutan &amp; Penggabungan Halaman Soal</strong>: tarik kartu soal atau klik tombol panah atas/bawah untuk mengubah urutan secara otomatis. Untuk menampilkan beberapa soal sekaligus dalam satu halaman (misal No. 1 s.d. 5), centang soal-soal tersebut lalu klik <strong>Gabung 1 Halaman</strong> (gunakan <strong>Pisah Halaman</strong> bila ingin memisahkannya lagi).</li>
                <li><strong>Pratinjau &amp; Hasil</strong>: cek tampilan lembar ujian siswa (termasuk soal yang digabung 1 halaman) lewat <strong>Pratinjau</strong>, dan buka <strong>Hasil</strong> untuk menilai esai serta mengekspor nilai ke Excel.</li>
                <li><strong>Tugas Pengawasan &amp; Profil Saya</strong>: absen hadir saat bertugas mengawas, memantau peserta hadir/mengerjakan per kolom mapel khusus di ruangan Anda, menyimpan &amp; mencetak <strong>Daftar Hadir Ruangan</strong>, mengisi berita acara (termasuk isi otomatis siswa belum hadir), atau laporkan berhalangan. Anda juga bisa mengganti username &amp; password di <em>Profil Saya</em>.</li>
            </ul>
        </details>

        <details @if($u->isSiswa()) open @endif>
            <summary>Siswa</summary>
            <ul class="text-sm">
                <li>Masuk memakai username &amp; password (angka maks. 6 digit) pada kartu ujian. Satu kartu &amp; satu akun dipakai untuk semua mapel (baik mapel kelas maupun mapel Eskul/khusus). Username dan kata sandi siswa diatur oleh Admin/panitia dan tidak bisa diubah sendiri.</li>
                <li>Menu <em>Mata Pelajaran</em> menampilkan khusus mata pelajaran kelas, eskul, dan ujian yang Anda ikuti.</li>
                <li>Pada menu <em>Ujian</em>, tekan <em>Mulai</em> saat jadwal berlangsung, pastikan koneksi internet stabil dan jangan berpindah tab/aplikasi.</li>
                <li>Apabila guru mengelompokkan beberapa soal dalam satu halaman, seluruh soal pada halaman tersebut dapat dijawab langsung sebelum menekan <em>Selanjutnya</em>.</li>
                <li>Jawaban tersimpan otomatis; tekan <em>Selesai</em> setelah yakin semua soal sudah terjawab.</li>
                <li>Kartu atau jadwal hilang? Cetak ulang cadangannya di menu <em>Kartu Ujian Saya</em> atau <em>Jadwal Ujian</em>.</li>
            </ul>
        </details>
    </div></div>

    <div class="card card-accent mb-3"><div class="card-body">
        <h3><i class="ri-question-line"></i> Tanya Jawab</h3>
        <details><summary>Bagaimana cara menjadwalkan ujian mapel Eskul atau memilih peserta ujian perorangan lintas kelas?</summary>
            <p class="text-sm">Buka <em>Master Data → Kelola Eskul</em> untuk membuat grup eskul dan memilih siswa anggotanya dari berbagai kelas (atau kaitkan ke mapel di <em>Data Mapel</em>). Saat membuat/mengedit ujian maupun memasukkan mapel ke <em>Paket Ujian</em>, pilih <strong>Eskul</strong> dan/atau <strong>Siswa Perorangan</strong>. Siswa tetap login memakai 1 kartu ujian yang sama dan jadwal tetap tampil menyatu di Cetak Jadwal.</p></details>
        <details><summary>Bagaimana aturan &amp; cara reset acak password siswa secara cepat?</summary>
            <p class="text-sm">Password siswa wajib angka maksimal 6 digit (otomatis 6 digit acak berbeda tiap siswa). Di <em>Data Pengguna</em>, Admin/Superadmin bisa reset 1 siswa (ikon kunci), reset beberapa siswa sekaligus (centang siswa lalu klik <strong>Reset Acak Siswa Terpilih</strong>), atau reset massal seluruh siswa / per kelas / per eskul lewat tombol <strong>Reset Password Otomatis</strong>.</p></details>
        <details><summary>Bagaimana cara menampilkan beberapa soal sekaligus dalam satu halaman (misal No. 1 s.d. 5) atau mengatur urutannya?</summary>
            <p class="text-sm">Buka <em>Kelola Ujian → Kelola Soal</em>. Untuk mengubah urutan, tarik kartu soal ke posisi yang diinginkan atau klik tombol panah atas/bawah (urutan otomatis tersimpan). Untuk menggabungkan soal dalam 1 halaman, centang checkbox di sebelah kiri soal yang ingin digabung lalu klik <strong>Gabung 1 Halaman</strong>.</p></details>
        <details><summary>Mengapa Guru tidak bisa mengubah jadwal ujian PTS, PAS, atau PAT?</summary>
            <p class="text-sm">Jadwal dan pengaturan ujian resmi sekolah (PTS, PAS, PAT, dan ujian dalam Paket Ujian) dikunci oleh Admin/Panitia agar jadwal antar kelas seragam. Guru mapel langsung diarahkan pada tombol <em>Kelola Soal</em>, <em>Pratinjau</em>, dan <em>Hasil</em>. Guru tetap dapat mengatur jadwal secara penuh untuk UH, Tryout, Remedial, dan Lainnya.</p></details>
        <details><summary>Apakah menghapus Paket Ujian atau ujian di Kelola Ujian ikut menghapus soal di Bank Soal?</summary>
            <p class="text-sm">Tidak. Menghapus Paket Ujian hanya menghapus jadwal ujian yang terkait dengan paket tersebut, sedangkan seluruh butir soal di <strong>Bank Soal</strong> tetap tersimpan aman dan dapat dipakai ulang. Soal di Bank Soal hanya terhapus permanen jika Anda menghapusnya dari menu <em>Bank Soal</em> atau panel <em>Pilih dari Bank Soal</em>.</p></details>
        <details><summary>Bagaimana cara melihat username &amp; password terbaru pengguna, dan bisakah siswa menggantinya?</summary>
            <p class="text-sm">Admin dan Superadmin dapat melihat username &amp; password terbaru seluruh pengguna langsung di kolom <em>Akun Login</em> pada menu <em>Data Pengguna</em>. Siswa tidak diizinkan mengubah username maupun kata sandi sendiri; guru, tendik, dan admin yang mengganti kredensialnya di <em>Profil Saya</em> otomatis tersinkron ke Data Pengguna.</p></details>
        <details><summary>Bagaimana cara melihat pengawas ruangan yang kosong atau peserta yang sedang ujian?</summary>
            <p class="text-sm">Buka menu <em>Monitoring Ruangan</em>. Ruangan dengan kotak <strong>merah</strong> berarti belum memiliki pengawas atau pengawasnya berhalangan; kotak <strong>hijau</strong> berarti pengawas sudah ditetapkan. Pilihan mapel default <em>Otomatis sesuai jam ujian</em> (mapel ke-2 tampil begitu jamnya masuk). Klik <em>Lihat Peserta</em> pada kotak ruangan untuk melihat daftar nama yang hadir, sedang mengerjakan, sudah selesai, atau belum mulai.</p></details>
        <details><summary>Bagaimana mengecek keamanan &amp; siapa yang mengakses sistem?</summary>
            <p class="text-sm">Buka menu <em>Log Keamanan</em> untuk melihat waktu akses, pengguna, aktivitas, alamat IP, ISP jaringan, lokasi perkiraan, perangkat/OS/browser, serta riwayat gagal login atau pelanggaran ujian. Gunakan tombol <em>Ekspor CSV</em> untuk arsip audit.</p></details>
        <details><summary>Apa perbedaan Cetak Jadwal Pengawas dan Cetak Daftar Hadir Pengawas?</summary>
            <p class="text-sm"><strong>Cetak Jadwal Pengawas</strong> dipakai sebagai rencana tugas sebelum ujian (berisi Matriks Hari &times; Ruang atau Rincian Per Hari serta rekap penjadwalan tanpa mencampur status absen). Sementara <strong>Cetak Daftar Hadir Pengawas</strong> adalah dokumen bukti &amp; rekapitulasi kehadiran yang hanya mencetak dan merekap pengawas yang sudah absen/menyimpan daftar hadir (yang belum absen atau berhalangan tidak dimasukkan ke rekapan kehadiran).</p></details>
        <details><summary>Bagaimana cara backup &amp; memulihkan database setelah ujian selesai serta melihat riwayat backup/import terakhir?</summary>
            <p class="text-sm">Buka menu <em>Monitoring &amp; Keamanan → Backup Database</em> (Admin/Superadmin). Bagian atas halaman menampilkan kapan <strong>terakhir dibackup</strong> dan kapan <strong>terakhir diimport</strong> beserta pelaku dan berkasnya. Klik <strong>Backup &amp; Unduh</strong> atau <strong>Simpan Backup di Server</strong> untuk mengekspor cadangan data, dan gunakan <strong>Import / Pulihkan</strong> (unggah file <code>.sql</code>/<code>.sql.gz</code> atau pulihkan langsung dari daftar arsip server) bila terjadi kehilangan/perubahan data &mdash; sistem otomatis membuat backup pengaman <code>sebelum-import</code> terlebih dahulu.</p></details>
        <details><summary>Mapel tidak muncul di Paket Ujian atau Kartu Ujian siswa kosong?</summary>
            <p class="text-sm">Pastikan mapel sudah ada di <em>Data Mapel</em> (mapel yang sudah masuk paket ditandai &ldquo;sudah ada&rdquo;), kelas/eskul peserta pada jadwal ujian sudah sesuai dengan siswa, dan ujian berada di dalam Paket Ujian yang dicetak.</p></details>
        <details><summary>Siswa tidak bisa mulai ujian atau muncul halaman &ldquo;419 Halaman Kedaluwarsa&rdquo;?</summary>
            <p class="text-sm">Untuk mulai ujian pastikan status ujian sudah <em>aktif</em>, waktu sedang berlangsung, soal sudah terpasang, dan siswa tidak sedang dibatasi di menu <em>Pembatasan Ujian</em>. Bila muncul error 419, sesi halaman habis karena dibiarkan terlalu lama &mdash; muat ulang halaman lalu login kembali.</p></details>
    </div></div>

    <div class="card card-accent mb-3"><div class="card-body">
        <h3><i class="ri-history-line"></i> Riwayat Pembaruan</h3>
        <ul class="text-sm">
            <li><strong>14 Des 2026</strong> &mdash; Memisahkan <strong>Cetak Jadwal Pengawas</strong> (rencana penugasan sebelum ujian + rekap penjadwalan tanpa status absen) dan <strong>Cetak Daftar Hadir Pengawas</strong> (dokumen &amp; rekapitulasi khusus pengawas yang sudah absen hadir, terpisah dari yang belum absen/berhalangan) di pusat menu <em>Cetak Dokumen</em> &amp; halaman <em>Jadwal Pengawas</em>.</li>
            <li><strong>14 Des 2026</strong> &mdash; Menambahkan menu <strong>Backup Database</strong> (Admin &amp; Superadmin) untuk <strong>Export/Backup</strong> (simpan di server atau unduh <code>.sql.gz</code>/<code>.sql</code>) dan <strong>Import/Pulihkan</strong> database (unggah berkas atau pulihkan dari arsip server dengan backup pengaman otomatis <code>sebelum-import</code>), lengkap dengan informasi <strong>waktu terakhir dibackup</strong>, <strong>terakhir diimport</strong>, dan daftar riwayat aktivitas.</li>
            <li><strong>14 Des 2026</strong> &mdash; <em>Kelola Ujian</em>: pada Pengaturan Jadwal kini ada ikon <strong>simpan per baris</strong> (jadwal 1 mapel tanpa Edit Lengkap; ikon pensil tetap ada). Tombol <em>Buat Ujian</em> dari tab jenis (mis. PAS) <strong>mengunci jenis ujian</strong> tersebut, dan mapel yang sudah dijadwalkan pada jenis/paket itu <strong>disembunyikan</strong> dari daftar pilihan (dapat ditampilkan kembali lewat centang) agar tidak terbuat ganda.</li>
            <li><strong>8 Des 2026</strong> &mdash; <em>Kelola Pengawas</em>: sebelum hari pelaksanaan, pengawas dapat diubah bebas dan langsung tersimpan tanpa catatan "menggantikan"; pergantian baru dicatat bila hari ujian sudah berjalan atau pengawas menyatakan berhalangan.</li>
            <li><strong>8 Des 2026</strong> &mdash; (1) <em>Hasil &amp; Monitoring Peserta</em>: reset ujian kini bisa <strong>massal dengan centang</strong> beberapa siswa sekaligus; (2) <em>Monitoring Ruangan</em> default <strong>otomatis mengikuti jam ujian</strong> (mapel yang sedang berlangsung / sesi terakhir hari itu), dapat dipilih per mapel atau semua mapel; (3) perubahan soal saat ujian berlangsung <strong>otomatis tampil bagi siswa</strong> (jawaban tetap aman); (4) halaman <strong>Tugas Pengawasan</strong> menampilkan <strong>Detail Pelanggaran Peserta</strong> ruangan seperti di Log Keamanan.</li>
            <li><strong>29 Nov 2026</strong> &mdash; Peningkatan halaman <strong>Tugas Pengawasan</strong> (Guru Pengawas memantau langsung peserta yang hadir/mengerjakan per kolom mata pelajaran pada ruangan yang diawasi, dapat menyimpan penyesuaian <em>Hadir / Sakit / Izin / Alfa</em>, mengisi otomatis siswa tidak hadir ke Berita Acara, serta mencetak <strong>Daftar Hadir 1 Lembar Per Ruangan</strong>) dan penambahan <strong>Rekap Daftar Hadir Semua Ruangan</strong> untuk Admin &amp; Superadmin dengan format kolom mata pelajaran harian terpadu.</li>
            <li><strong>29 Nov 2026</strong> &mdash; Penambahan pusat menu <strong>Cetak Dokumen</strong> untuk Admin &amp; Superadmin (Panitia Ujian) yang menyatukan pencetakan 5 berkas resmi: <strong>1. Jadwal Ujian</strong>, <strong>2. Daftar Hadir Siswa</strong> (per Ruang Ujian / per Kelas beserta kop surat &amp; tanda tangan), <strong>3. Berita Acara Ujian</strong> (mendukung cetak seluruh ruang meski pengawas belum ditetapkan), <strong>4. Jadwal Pengawas</strong> (Matriks Hari &times; Ruang atau Rincian Harian + rekap tugas pengawas), dan <strong>5. Cetak Kartu Ujian Peserta</strong>.</li>
            <li><strong>29 Nov 2026</strong> &mdash; Pembaruan tata letak penuh (<em>full-width</em>) dan responsif di seluruh halaman: menghilangkan ruang kosong di sisi kanan layar lebar, memisahkan baris filter dan baris tombol aksi agar tidak menumpuk (<em>Kelola Ujian</em>, <em>Data Pengguna</em>, <em>Cetak Kartu Ujian</em>, <em>Monitoring Ruangan</em>), menata tombol aksi per baris tabel agar tetap rapi sejajar satu baris, merapikan kolom tabel jadwal serempak agar muat nyaman, serta menyesuaikan tampilan dua kolom <em>Kelola Soal</em> pada layar laptop/tablet.</li>
            <li><strong>29 Nov 2026</strong> &mdash; Melengkapi kontrol aktivasi pada halaman <em>Kelola Ujian</em> (baik mode <strong>Daftar Lengkap</strong> maupun <strong>Pengaturan Jadwal</strong>): menambahkan tombol <strong>Nonaktifkan Semua</strong> di sebelah <em>Aktifkan Semua</em>, mempertahankan tombol 1-klik <strong>Aktifkan / Nonaktifkan per mapel</strong> pada setiap baris, serta mendukung centang banyak/beberapa mapel untuk <strong>Aktifkan / Nonaktifkan Terpilih</strong>.</li>
            <li><strong>29 Nov 2026</strong> &mdash; Perbaikan bug filter paket pada <em>Kelola Ujian</em> (<code>?paket=ID</code>), serta pemisahan alur agar tidak tumpang tindih: <strong>Paket Ujian</strong> berfokus membuat paket kegiatan/istirahat/ruang/pengawas/cetak, sedangkan pembuatan dan penautan ujian mapel ke dalam paket dilakukan terpusat melalui pilihan <strong>Masukkan ke Paket Ujian</strong> di <em>Kelola Ujian</em>.</li>
            <li><strong>29 Nov 2026</strong> &mdash; Menampilkan seluruh ujian terjadwal pada halaman <strong>Jadwal Ujian</strong> siswa (termasuk yang masih <em>Menunggu Aktif</em> agar jadwal langsung terlihat), serta menambahkan pilihan <strong>Aktifkan Semua</strong> dan <strong>Aktifkan / Nonaktifkan Terpilih</strong> (per mapel atau banyak mapel) pada halaman <em>Kelola Ujian</em>.</li>
            <li><strong>29 Nov 2026</strong> &mdash; Menyaring menu <strong>Mata Pelajaran</strong> siswa agar otomatis hanya menampilkan mapel kelas, eskul, dan ujian yang diikutinya (tidak lagi menampilkan mapel kelas/jurusan lain).</li>
            <li><strong>29 Nov 2026</strong> &mdash; Penambahan menu <strong>Kelola Eskul</strong> (anggota lintas kelas), dukungan peserta ujian <strong>Per Kelas, Per Eskul, dan Perorangan (Pilih Siswa)</strong> yang tetap menyatu pada <em>Paket Ujian</em>, 1 <em>Kartu Login</em>, dan <em>Cetak Jadwal</em> terpadu; serta aturan password <strong>Siswa maksimal 6 digit angka</strong> lengkap dengan 3 mode reset acak (1 siswa, beberapa siswa terpilih lewat checkbox, dan reset massal semua/per kelas/per eskul).</li>
            <li><strong>28 Nov 2026</strong> &mdash; Pembersihan kode &amp; aset lama tidak terpakai (penghapusan rute lama yang tak dipakai, gambar tidak terpakai, serta cabang kode mati), perbaikan pengaman relasi kosong pada <em>Berita Acara</em> dan <em>Mapel Siswa</em>, pembaruan cakupan log notifikasi, pembaruan skenario pengujian, serta penyelarasan menyeluruh seluruh isi halaman petunjuk <em>Tentang Aplikasi</em> mengikuti alur sistem terbaru.</li>
            <li><strong>28 Nov 2026</strong> &mdash; Data Pengguna untuk Admin &amp; Superadmin kini selalu menampilkan <strong>username dan password terbaru</strong> setiap pengguna (baik saat diubah oleh Admin/Superadmin, diubah sendiri oleh Guru/Tendik/Admin di <em>Profil Saya</em>, maupun tersinkron otomatis saat login), sedangkan akun <strong>Siswa</strong> tetap terkunci dan tidak dapat mengubah username maupun password sendiri.</li>
            <li><strong>28 Nov 2026</strong> &mdash; Menambahkan tombol <strong>Hapus</strong> satuan, <strong>Hapus Terpilih</strong> massal, dan tombol <strong>Edit</strong> langsung di panel <em>Pilih dari Bank Soal</em> pada halaman <em>Kelola Soal Ujian</em>.</li>
            <li><strong>28 Nov 2026</strong> &mdash; Penambahan <strong>Impor / Ekspor Excel</strong> langsung di halaman <em>Kelola Soal Ujian</em>, fitur atur <strong>Urutan Soal</strong> (tarik-lepas &amp; tombol panah atas/bawah), serta fitur <strong>Gabung Soal 1 Halaman</strong> (misal No. 1 s.d. 5 tampil bersamaan di Pratinjau maupun Ujian Siswa).</li>
            <li><strong>28 Nov 2026</strong> &mdash; Menambahkan tombol <strong>Simpan</strong> per baris mata pelajaran pada jadwal <em>Paket Ujian</em> lengkap dengan penanda status (<em>Belum disimpan / Tersimpan</em>) agar bisa langsung menyimpan satu mapel tertentu tanpa mengganggu baris lain.</li>
            <li><strong>28 Nov 2026</strong> &mdash; Menghapus <strong>Paket Ujian</strong> atau mapel di dalam paket kini otomatis menghapus jadwal ujian terkait di <em>Kelola Ujian</em> (soal di Bank Soal tetap aman), serta penambahan fitur centang &amp; <strong>Hapus Terpilih</strong> massal pada halaman <em>Kelola Ujian</em>.</li>
            <li><strong>28 Nov 2026</strong> &mdash; Menambahkan tombol <strong>Edit</strong> (ubah nama, jenis, tahun ajaran, semester) dan tombol <strong>Hapus</strong> langsung di halaman daftar <em>Paket Ujian</em>.</li>
            <li><strong>27 Nov 2026</strong> &mdash; Penyempurnaan bahasa agar lebih mudah dipahami di seluruh peran (Admin, Superadmin, Guru, Tendik, Siswa), perbaikan alur tombol cepat di dashboard, penambahan pengecekan data kosong agar tidak memicu error, perbaikan filter cetak kartu per 1 siswa, tahun ajaran kelas otomatis mengikuti Pengaturan Sekolah, serta penghapusan file tes bawaan tidak terpakai.</li>
            <li><strong>27 Nov 2026</strong> &mdash; Perubahan label <strong>Pengaturan Jadwal</strong> (menggantikan istilah sebelumnya) serta pembaruan tanda tangan Kartu Ujian &amp; Cetak Jadwal menjadi <strong>Panitia &lt;Jenis Ujian&gt; &lt;Semester&gt; &lt;Tahun Ajaran&gt;</strong> dengan input <strong>Nama Penandatangan Panitia</strong> di Pengaturan Sekolah maupun toolbar Cetak Jadwal.</li>
            <li><strong>27 Nov 2026</strong> &mdash; Menambahkan menu langsung <strong>Cetak Jadwal Ujian</strong> di sidebar (Master Data) serta tombol akses cepat di <em>Paket Ujian</em> dan <em>Kelola Ujian</em>; mendukung cetak jadwal per Paket maupun per Jenis Ujian dengan filter kelas, tanggal surat, jam istirahat opsional, dan format resmi sekolah.</li>
            <li><strong>27 Nov 2026</strong> &mdash; Pembatasan halaman Guru pada ujian resmi (<strong>PTS, PAS, PAT, Paket Ujian</strong>, &amp; ujian buatan Admin/Superadmin): ujian otomatis tampil di daftar Guru sesuai mapel, jadwal &amp; pengaturannya dikunci oleh Panitia/Admin sehingga Guru langsung klik <strong>Kelola Soal</strong>, <strong>Pratinjau</strong>, dan <strong>Hasil</strong>. Guru tetap leluasa mengatur ujian mandiri (UH, Tryout, Remedial, Lainnya).</li>
            <li><strong>27 Nov 2026</strong> &mdash; Menambahkan menu <strong>Pengaturan Sekolah</strong>, penggabungan <strong>Kelola Ujian</strong> &amp; <strong>Pengaturan Jadwal</strong>, tombol <strong>Edit Ruang</strong>, menu langsung <strong>Kelola Ruangan</strong>, isian <strong>NISN / NIS</strong> siswa, <strong>Monitoring Ruangan</strong>, <strong>Notifikasi Sistem</strong>, dan <strong>Log Keamanan Lengkap</strong>.</li>
        </ul>
        <div class="text-xs text-muted">Halaman ini diperbarui setiap ada perubahan fitur atau alur aplikasi.</div>
    </div></div>

    <div class="text-xs text-muted" style="text-align:center;padding:.5rem;">
        HilalSmart · SMK Plus Al Hilal Arjawinangun
    </div>
</div>
@endsection
