# HilalSmart — Platform LMS Ujian SMK Plus Al Hilal

Sistem Ujian Berbasis Komputer (*Computer Based Test* / CBT) untuk **SMK Plus Al Hilal Arjawinangun**, dibangun dengan **Laravel 12** dan database MySQL (`db_hilalsmart`).

> *"Semangat Belajar, Maksimal Mengerjakan, Aktif Berpikir, Raih Prestasi, Tawadhu."*

---

## Fitur Berdasarkan Peran Pengguna

### 1. Superadmin & Admin (Guru / Tendik yang Ditunjuk Admin)
- **Kelola Data Pengguna** (`/admin/pengguna`):
  - Filter cepat per kategori: **Semua**, **Guru**, **Tendik**, **Siswa**, dan **Admin**.
  - Menunjuk **Guru** atau **Tendik** menjadi **Admin** (`is_admin`).
  - Tambah, edit, aktifkan/nonaktifkan akun, reset kata sandi, hapus massal (*bulk delete*), serta impor & ekspor Excel (`.xlsx`).
- **Kelola Data Jurusan** (`/admin/jurusan`): Kompetensi keahlian SMK (TKJ, TKRO, AKL, dll.).
- **Kelola Data Kelas** (`/admin/kelas`): Tingkat `X`, `XI`, `XII`, terhubung ke jurusan & tahun ajaran.
- **Kelola Data Mata Pelajaran** (`/admin/mapel`): Mapel muatan umum maupun kejuruan beserta penugasan **Guru Pengampu**.
- **Kelola Data Ujian & Bank Soal** (`/ujian`, `/soal`, `/nilai`): Jadwal ujian, bank soal PG (A–E) & Essay ber-kata kunci, monitoring hasil, koreksi essay, dan histori nilai seluruh ujian.

### 2. Guru
- **Kelola Mapel yang Ditugaskan** (`/guru/mapel`): Melihat daftar mapel yang diampu, memperbarui deskripsi mapel, serta pintasan ke bank soal dan ujian.
- **Kelola Bank Soal & Ujian** (`/soal`, `/ujian`): Membuat soal PG/Essay (manual maupun impor Excel), menyusun jadwal ujian, mengambil soal acak (*generate*), serta mengoreksi jawaban siswa pada mapel yang diampu.
- **Lihat Histori Nilai** (`/nilai`): Memantau dan mengekspor riwayat nilai seluruh ujian.

### 3. Tenaga Kependidikan (Tendik)
- Dapat masuk ke sistem dan mengelola profil; apabila ditunjuk sebagai **Admin** oleh Superadmin, otomatis memperoleh akses penuh seperti Admin.

### 4. Siswa
- **Lihat Semua Mata Pelajaran** (`/siswa/mapel`): Melihat seluruh mapel umum & jurusan beserta guru pengampu dan jumlah ujian aktif.
- **Kerjakan Ujian CBT** (`/siswa/ujian`):
  - Timer hitung mundur (*countdown*) tersinkronisasi server & kirim otomatis saat waktu habis.
  - Simpan jawaban otomatis (*autosave*) setiap memilih opsi PG atau mengetik jawaban Essay.
  - Penanda soal **Ragu-ragu** dan palet navigasi nomor soal responsif (panel samping di desktop, *bottom sheet* di HP).
  - **Sistem Anti-Kecurangan**: Deteksi perpindahan tab/jendela (`visibilitychange`), peringatan langsung, dan penghentian ujian otomatis bila melewati batas pelanggaran.
- **Lihat Histori Nilai Seluruh Ujian** (`/siswa/nilai`): Statistik rata-rata nilai, status ketuntasan terhadap KKM, dan riwayat nilai setiap ujian yang pernah diikuti.

---

## Akun Bawaan (Seeder)

| Peran | Username | Kata Sandi | Nama | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| **Superadmin** | `superadmin` | `password123` | Superadmin HilalSmart | Akses penuh sistem |

---

## Menjalankan Aplikasi

```bash
# Migrasi & isi data awal ke MySQL (db_hilalsmart)
C:\xampp\php\php.exe artisan migrate:fresh --seed

# Jalankan server lokal
C:\xampp\php\php.exe artisan serve
```
Buka `http://127.0.0.1:8000` di peramban.
