# Update Laporin V2
1. Backup database dan folder lama. Jangan menyalin backup ke folder web.
2. Ekstrak ZIP ke folder baru. Jangan import ulang laporin.sql pada database lama.
3. Dari folder baru: `sudo mysql < database/migrasi-v2.sql`.
4. Jalankan `read -rsp 'Password database: ' DB_PASS; echo; export DB_PASS` lalu `php -S localhost:8000 router.php`.
5. Buka localhost:8000. Uji login tiga role, laporan lama, disposisi, tanggapan, profil, rating, filter, CSV, cetak dan notifikasi.
6. Untuk instalasi kosong, import laporin.sql sebelum migrasi.

CSV dapat dibuka Excel; PDF melalui dialog cetak. Peta berupa tautan pencarian lokasi, bukan koordinat interaktif. Audit mencatat perubahan status saja. Notifikasi merupakan riwayat status, bukan push. Belum diuji dengan MariaDB langsung. Gunakan lokal saja sampai pengujian keamanan selesai.
