# Aturan Pengembangan HilalSmart

- **Setiap perubahan fitur, menu, alur, atau peran WAJIB diikuti pembaruan halaman petunjuk**
  `resources/views/tentang.blade.php` (Tentang Aplikasi) di commit yang sama:
  - sesuaikan bagian Peran & Tugas, Alur, Panduan per Peran, dan Tanya Jawab;
  - tambahkan satu baris di "Riwayat Pembaruan" (tanggal + ringkasan).
- Fitur yang dihapus harus dihapus juga dari petunjuk, route, view, dan link yang menunjuk padanya.
- Setelah deploy: `php artisan migrate --force` lalu `php artisan optimize:clear`.
