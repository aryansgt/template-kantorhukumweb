# Template Website Kantor Hukum

Repositori ini berisi WordPress, tema, plugin, serta seed database sanitasi untuk memulai situs kantor hukum baru. Seed mempertahankan struktur bilingual, menu, konfigurasi plugin, dan pengaturan kontak/WhatsApp/peta dari situs demo. Seed tidak menyertakan akun, media, artikel, layanan, profil tim, testimoni, submission, komentar, atau kunci API.

## Memulai situs baru

1. Siapkan instalasi WordPress baru dengan prefix tabel `wp_` (prefix bawaan WordPress).
2. Salin `wp-config-sample.php` menjadi `wp-config.php`, isi kredensial database, lalu selesaikan instalasi WordPress untuk membuat akun admin.
3. Impor `tools/template-seed.sql` ke database instalasi baru. Seed mengganti konten, taksonomi, dan opsi WordPress/plugin, tetapi mempertahankan akun, URL situs, Judul Situs, dan email admin instalasi tersebut. **Jangan impor seed ke situs yang sudah digunakan.**
4. Jalankan `wp eval-file tools/template-setup.php` dari folder WordPress menggunakan WP-CLI. Pastikan Polylang aktif; setup akan menautkan halaman dan membuat menu utama/footer dalam bahasa Indonesia dan Inggris.
5. Periksa dan sesuaikan Judul Situs, logo, nomor WhatsApp, kontak, alamat/peta, serta pengaturan Google Reviews sebelum situs digunakan. Kunci API Google Reviews tidak disertakan dan harus dimasukkan melalui pengaturan plugin.
6. Tambahkan layanan, tim, testimoni, dokumentasi, artikel, dan konten perusahaan melalui wp-admin.

Setup dapat dijalankan kembali; halaman dan menu yang sudah ada tidak ditimpa. Folder `wp-content/uploads` dan file konfigurasi lokal diabaikan Git. Jangan menambahkan data klien, akun, kredensial, backup, atau kunci API ke repositori.
