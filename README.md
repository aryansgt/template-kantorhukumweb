# Template Website Kantor Hukum

Repositori ini berisi WordPress, tema, dan plugin untuk memulai situs kantor hukum baru. Konten situs, media unggahan, komentar, pengaturan khusus perusahaan, serta dump database tidak disertakan.

## Memulai situs baru

1. Siapkan WordPress dan database kosong.
2. Salin `wp-config-sample.php` menjadi `wp-config.php`, lalu isi kredensial database baru.
3. Jalankan instalasi WordPress untuk membuat akun admin baru.
4. Aktifkan tema **Layanan Hukum** dan plugin Polylang dari wp-admin.
5. Dari folder WordPress, jalankan `wp eval-file tools/template-setup.php` menggunakan WP-CLI. Perintah ini menyiapkan bahasa Indonesia dan Inggris, halaman kerangka, menu utama/footer, dan halaman arsip Wawasan Hukum. Perintah ini juga menghapus hanya pos contoh bawaan WordPress **Hello world!** dan halaman **Sample Page**.
6. Aktifkan plugin lain yang diperlukan, lalu atur Judul Situs, logo, kontak, layanan, tim, testimoni, dan konten perusahaan.
7. Masukkan ulang kunci API atau kredensial plugin melalui halaman pengaturannya.

Setup dapat dijalankan kembali; halaman dan menu yang sudah ada tidak ditimpa. Folder `wp-content/uploads` dan file konfigurasi lokal diabaikan Git. Jangan menambahkan data klien, kredensial, backup, atau kunci API ke repositori.
