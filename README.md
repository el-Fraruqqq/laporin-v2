# Laporin
Prototipe full-stack PHP Native + MySQL.

1. Pasang PHP 8.1+, ekstensi pdo_mysql dan fileinfo, serta MySQL/MariaDB.
2. Buka folder ini di VS Code.
3. Jalankan `mysql -u root -p < database/laporin.sql` (sesuaikan akun).
4. Atur DB_USER dan DB_PASS sebagai environment variable atau sesuaikan backend/config.php.
5. Buat admin: `php backend/setup-admin.php admin@example.com 'GANTI_PASSWORD_UNIK_123'` (gunakan sandi sendiri; argumen CLI dapat tercatat di history).
6. Jalankan `php -S localhost:8000` dari folder proyek. Buka http://localhost:8000. Jangan gunakan Live Server untuk PHP.
7. Daftar masyarakat, buat laporan, masuk admin, buat petugas, buka laporan dan isi ID petugas serta status. Masuk petugas untuk menanggapi.

Fitur belum tersedia: notifikasi, rating, audit log, peta, ekspor Excel, revisi/reopen, pengelolaan akun penuh, integrasi instansi dengan disposisi, dan pengaturan dinamis. Statistik bersifat global. Kontak belum ditentukan. Semua laporan hanya dapat dibaca pemilik, admin atau petugas yang ditugaskan. Sebelum produksi perlu HTTPS, rate limiting, audit keamanan, backup, dan uji integrasi.
