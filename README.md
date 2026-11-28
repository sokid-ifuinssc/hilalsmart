# HilalSmart — Platform LMS & Ujian Online SMK Plus Al Hilal

Sistem Ujian Berbasis Komputer (*Computer Based Test* / CBT) dan manajemen pelaksanaan ujian untuk **SMK Plus Al Hilal Arjawinangun**, dibangun dengan **Laravel 12** dan database MySQL (`db_hilalsmart`).

> *"Semangat Belajar, Maksimal Mengerjakan, Aktif Berpikir, Raih Prestasi, Tawadhu."*

---

## Fitur Berdasarkan Peran Pengguna

### 1. Superadmin & Admin (Panitia Ujian)
- **Data Pengguna** (`/admin/pengguna`):
  - Filter per kategori (**Semua**, **Guru**, **Tendik**, **Siswa**, **Admin**), kelas, atau status akun; penunjukan Guru/Tendik menjadi **Admin** (`is_admin`).
  - Menampilkan **username dan password terbaru** seluruh pengguna (termasuk saat pengguna non-siswa mengganti sendiri atau saat login).
  - Password **Siswa** maksimal **6 digit angka** (`0-9`); tersedia 3 mode reset acak otomatis (1 siswa, beberapa siswa terpilih lewat checkbox, maupun reset massal seluruh siswa / per kelas / per eskul).
  - Fitur Superadmin **Coba Tampilan Pengguna** (lihat sebagai Admin/Guru/Tendik/Siswa atau masuk langsung sebagai akun tertentu).
- **Kelola Eskul & Peserta Ujian Perorangan** (`/admin/eskul`):
  - Mengelola grup ekstrakurikuler dan mendaftarkan anggota siswa dari **berbagai kelas**; mapel juga dapat ditautkan ke eskul terkait.
  - Pada form ujian & Paket Ujian, target peserta mendukung **Per Kelas**, **Per Eskul (lintas kelas)**, maupun **Perorangan (Pilih Siswa)**. Mapel eskul tetap tergabung dalam Paket Ujian yang sama, memakai **1 Kartu Login Siswa**, dan **Cetak Jadwal menyatu**.
- **Paket Ujian, Ruangan, Pengawas & Kelola Ujian** (`/admin/paket-ujian`, `/admin/ruang-ujian`, `/ujian`):
  - **Paket Ujian** berfokus pada pembuatan paket kegiatan (PTS/PAS/PAT/Simulasi/dll.), pengaturan jam istirahat, penempatan ruang, jadwal pengawas, dan cetak dokumen (menghapus paket otomatis membersihkan jadwal ujian terkait tanpa menghapus Bank Soal).
  - **Kelola Ujian** menjadi satu tempat utama untuk membuat/mengatur ujian mapel (termasuk memilih masuk ke Paket Ujian mana), mengatur peserta (Kelas/Eskul/Perorangan), mengelola soal, serta **Aktifkan Semua / Aktifkan Terpilih / Nonaktifkan Terpilih**.
  - Mengelola ruangan ujian, penempatan kursi siswa, jadwal pengawas per hari, dan mencetak **Berita Acara** harian.
- **Cetak Kartu Ujian & Cetak Jadwal Ujian** (`/admin/kartu-ujian`, `/admin/cetak-jadwal`):
  - Satu kartu peserta per siswa untuk semua mapel dalam paket (ber-TTD dinamis **Panitia &lt;Jenis Ujian&gt; &lt;Semester&gt; &lt;Tahun Ajaran&gt;**).
  - Cetak jadwal matriks resmi sekolah per paket maupun per jenis ujian dengan tanggal surat, istirahat opsional, dan penandatangan Panitia.
- **Pembatasan Ujian & Pengaturan Sekolah** (`/admin/pembatasan-ujian`, `/admin/pengaturan`):
  - Pembatasan akses ujian siswa (1-klik maupun aturan khusus per jenis/mapel/tanggal).
  - Pengaturan Tahun Ajaran aktif, Semester (Ganjil/Genap), Nama & NIP Penandatangan Panitia, dan Kota Surat.
- **Monitoring Ruangan, Notifikasi & Log Keamanan** (`/admin/monitoring-ruangan`, `/notifikasi`, `/admin/log-keamanan`):
  - Pantauan langsung pengawas hadir/kosong/berhalangan, progres peserta ujian, lonceng notifikasi perubahan, dan log keamanan lengkap (IP, ISP, perangkat, browser, ekspor CSV).

### 2. Guru
- **Mapel Saya & Tugas Pengawasan** (`/guru/mapel`, `/guru/pengawasan`): mengelola deskripsi mapel yang diampu serta absen hadir, laporan berhalangan, dan pengisian berita acara ruang saat bertugas mengawas.
- **Kelola Ujian & Soal Ujian** (`/ujian`, `/soal`, `/nilai`):
  - Ujian resmi dari Panitia/Admin (**PTS, PAS, PAT, Paket Ujian**) langsung tampil sesuai mapel yang diampu &mdash; Guru langsung klik **Kelola Soal**, **Pratinjau**, dan **Hasil** tanpa perlu/bisa mengubah jadwalnya.
  - Dapat membuat & mengatur jadwal ujian mandiri (**UH, Tryout, Remedial, Lainnya**).
  - Di **Kelola Soal Ujian**: **Impor / Ekspor Excel** langsung, pilih atau **Edit / Hapus (satuan & massal)** dari panel Bank Soal, ambil soal acak, atur **Urutan Soal** (tarik-lepas & panah atas/bawah), serta **Gabung Soal 1 Halaman** (misal No. 1 s.d. 5 tampil bersamaan).
- **Profil Saya** (`/profil`): dapat memperbarui nama, kontak, **username**, dan **kata sandi** sendiri (otomatis tersinkron ke tampilan Data Pengguna Admin/Superadmin).

### 3. Tenaga Kependidikan (Tendik)
- Mengelola akun sendiri di **Profil Saya** (termasuk username & kata sandi), dapat ditunjuk sebagai pengawas, serta bila diberi hak **Admin** oleh Superadmin memperoleh akses kepanitiaan penuh.

### 4. Siswa
- **Akun Terkunci**: username & kata sandi (angka maks. 6 digit) diatur penuh oleh Admin/Superadmin; siswa tidak dapat mengubahnya sendiri.
- **Mata Pelajaran Saya, Jadwal, Kartu Cadangan, Ujian CBT & Riwayat Nilai** (`/siswa/mapel`, `/siswa/ujian`, `/siswa/jadwal`, `/siswa/kartu-ujian`, `/siswa/nilai`):
  - Menu *Mata Pelajaran* otomatis disaring khusus sesuai kelas, eskul, dan ujian yang diikuti siswa.
  - Melihat jadwal dan mencetak ulang kartu peserta cadangan.
  - Mengerjakan ujian CBT dengan *countdown* sinkron server, *autosave*, dukungan **banyak soal dalam satu halaman** sesuai pengaturan guru, penanda *Ragu-ragu*, dan deteksi perpindahan tab/jendela.

---

## Akun Bawaan (Seeder)

| Peran | Username | Kata Sandi | Nama | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| **Superadmin** | `superadmin` | `password123` | Superadmin HilalSmart | Akses penuh sistem |

---

## Menjalankan & Memperbarui Aplikasi

```bash
# Migrasi & isi data awal ke MySQL (db_hilalsmart)
php artisan migrate:fresh --seed

# Setelah tarik pembaruan di server (deploy)
git pull origin main && php artisan migrate --force && php artisan optimize:clear
```
