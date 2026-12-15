# Dompetin

Aplikasi pencatat keuangan pribadi berbasis PHP, MySQL, dan JavaScript.

## Menjalankan di XAMPP

1. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
2. Buka `http://localhost/kurdy_chandra/`.
3. Saat pertama kali dipakai, aplikasi membuat database `dompetin` beserta tabel transaksi dan anggaran. Pengguna MySQL perlu memiliki izin membuat database.

Secara default aplikasi memakai `127.0.0.1:3306`, pengguna `root`, tanpa kata sandi. Konfigurasi dapat diganti melalui variabel lingkungan `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASSWORD`.

## Fitur

- Catat dan hapus pemasukan atau pengeluaran per kategori.
- Lihat ringkasan bulanan, total per kategori, dan grafik pengeluaran.
- Atur anggaran bulanan per kategori dan pantau pemakaiannya.
- Ekspor transaksi bulan terpilih ke CSV atau cetak/simpan laporan sebagai PDF dari dialog cetak browser.

Grafik Chart.js dan font web dimuat dari CDN, sehingga memerlukan koneksi internet. Jika Chart.js tidak tersedia, ringkasan transaksi dan anggaran tetap dapat digunakan.
