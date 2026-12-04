# Layanan Hukum — tema WordPress siap pakai ulang

Tema responsif berbahasa Indonesia untuk kantor hukum. Tidak membutuhkan plugin berbayar atau page builder. Konten utama dapat diperbarui dari dashboard WordPress.

## Instalasi

1. Pastikan situs memakai WordPress 6.4+ dan PHP 7.4+ (PHP 8.2+ disarankan).
2. Di **Tampilan → Tema → Tambah Tema → Unggah Tema**, unggah `firma-hukum.zip`, lalu aktifkan.
3. Atur nama perusahaan di **Pengaturan → Umum → Judul Situs**. Slogan, judul dan deskripsi hero, serta warna dapat diatur di **Tampilan → Sesuaikan → Identitas Kantor Hukum**.
4. Buka **Pengaturan → Permalink**, pilih **Nama tulisan**, lalu Simpan.
5. Siapkan halaman Tentang Kami, Kontak, Wawasan Hukum, dan Kebijakan Privasi. Gunakan permalink `/wawasan-hukum/` untuk Bahasa Indonesia dan `/en/legal-insights/` untuk English. Isi halaman Tentang Kami dikelola melalui formulir khusus di **Konten Website → Tentang Kami**.
6. Buat menu di **Tampilan → Menu** (atau **Editor → Navigasi**, tergantung versi WordPress), pilih lokasi Menu Utama dan Menu Footer.
7. Buka menu **Konten Website**. Tambahkan atau edit layanan, advokat, testimoni, dan dokumentasi dari formulir khusus; tidak perlu membuka editor Pos.

Halaman beranda mengambil konten dari Customizer; kontak dan peta dikelola melalui submenu **Kontak & Maps** di bawah **Konten Website**. Data konten lama tetap tersimpan dan bisa diedit dari formulir baru. Jika layanan atau tim belum diisi, akan tampil contoh pengganti; testimoni yang belum diisi tidak menampilkan kutipan contoh. Hapus konten contoh sebelum situs dipublikasikan. Beranda menggunakan `front-page.php` secara otomatis.

## Menyiapkan proyek baru

Untuk proyek baru, instal salinan tema yang sama di WordPress baru. Atur **Judul Situs** di **Pengaturan → Umum**, lalu sesuaikan logo, warna, menu, halaman, dan konten CPT. Hindari mengubah file tema untuk mengganti teks biasa; pembaruan konten melalui admin akan tetap tersimpan saat tema diperbarui. Untuk menyesuaikan layout secara khusus, gunakan child theme.

## Area admin

- **Dashboard**: widget **Input Konten Website** menyediakan pintasan ke formulir Tambah/Kelola.
- **Konten Website → Beranda**: ubah tulisan tetap halaman depan selain bagian Tentang Kami. Isian Bahasa Indonesia dan English tersedia berdampingan.
- **Konten Website → Tentang Kami**: ubah isi dan foto halaman Tentang Kami, serta judul, nilai, keterangan, dan tautan bagian Tentang Kami di Beranda. Tersedia hingga empat pasangan nilai/keterangan; pasangan tambahan tampil setelah keduanya diisi. Paragraf dari halaman Tentang Kami tidak ditampilkan sebagai ringkasan di Beranda.
- **Konten Website**: formulir khusus untuk Layanan Hukum, Tim Advokat, Testimoni, Dokumentasi, dan Kontak & Maps; alur input tidak memakai editor Pos.
- **Nama perusahaan**: Pengaturan → Umum → Judul Situs; nama ini digunakan otomatis di header teks, footer, dan judul chat WhatsApp.
- **Identitas situs dan warna**: Tampilan → Sesuaikan → Identitas Kantor Hukum.
- **Kontak, WhatsApp, jam operasional & Maps**: menu **Kontak & Maps**. Gunakan menu ini sebagai satu-satunya sumber untuk informasi kantor.
- **Logo**: Tampilan → Sesuaikan → Identitas Situs.
- **Layanan**: nama, ringkasan, uraian, foto, bahasa, urutan, dan status. Foto tampil di kartu layanan dan halaman detail.
- **Tim Advokat**: nama, jabatan/spesialisasi, biografi, foto potret rasio 4:5, bahasa, urutan, dan status. Beranda menampilkan seluruh advokat dalam carousel otomatis.
- **Testimoni**: data manual tetap tersimpan dan dapat dikelola di admin, tetapi tidak ditampilkan di website. Beranda hanya menampilkan widget Google Reviews yang cocok dengan Place ID di Kontak & Maps.
- **Dokumentasi**: judul, caption, foto, bahasa, urutan, dan status. Hanya item Terbit yang memiliki foto unggulan tampil di Beranda; carousel menonjolkan foto tengah dengan pratinjau blur di samping. Di ponsel, keterangan tampil di bawah foto agar tidak menutupinya.
- **Halaman lain/Artikel**: editor blok WordPress, termasuk gambar, judul, kolom, dan tautan. Halaman Tentang Kami dikelola dari menu khususnya.
- **Wawasan Hukum**: halaman ini menampilkan 9 pos WordPress berstatus Terbit per halaman dalam grid tiga kolom, memakai gambar unggulan pos seperti kartu artikel di Beranda. Kategori Artikel, Berita, dan Informasi tersedia dalam ID/EN dan dipasangkan lewat Polylang. Komentar tampil pada pos jika statusnya terbuka; komentar pos baru mengikuti **Pengaturan → Diskusi**.
- **Navigasi**: menu WordPress lokasi Menu Utama/Menu Footer.
- **Halaman Kontak**: tambahkan blok Shortcode berisi `[info_kontak_firma]` untuk menampilkan telepon, email, alamat, jam operasional, peta, dan tautan WhatsApp dari menu Kontak & Maps.

### Google Review

Plugin **Rich Showcase for Google Reviews** digunakan untuk mengambil dan menampilkan rating serta ulasan Google. Di **Konten Website → Kontak & Maps**, isi **Google Place ID (Ulasan)** untuk profil Google yang sama dengan lokasi peta. Setelah itu, buat widget dari menu **Google Reviews** dan hubungkan profil dengan Place ID yang sama. Beranda hanya menampilkan widget plugin yang cocok dengan Place ID tersebut.

Untuk pembaruan otomatis harian, aktifkan Places API dan billing di Google Cloud, lalu simpan API key di **Google Reviews → Settings** pada plugin. Tanpa key, plugin dapat mengambil ulasan awal melalui layanan RichPlugins, tetapi pembaruan harus dilakukan manual. Saat memilih lokasi di plugin, cari dengan nama/alamat bisnis dan pastikan Place ID-nya sama; tautan pendek Google Maps tidak diterima oleh pencarian plugin. Plugin menyimpan ulasan di situs, tetapi proses koneksi/pembaruan tanpa API key mengirim data lokasi dan URL situs ke layanan RichPlugins. Tinjau [kebijakan privasi RichPlugins](https://richplugins.com/privacy-policy) sebelum menggunakan mode tersebut.

## Keamanan dan batasan

- Nilai Customizer menggunakan sanitasi tipe teks/textarea/warna; output dinamis di-escape sesuai konteks.
- Meta box memakai nonce, pemeriksaan autosave dan kapabilitas, serta sanitasi input.
- Tautan WhatsApp eksternal memakai HTTPS dan `rel="noopener noreferrer"`; tidak ada skrip, font, atau gambar jarak jauh.
- Tema tidak menyimpan data perkara atau identitas klien. Plugin Google Reviews menyimpan konfigurasi API key dan ulasan untuk sinkronisasi; lihat bagian Google Review untuk detail layanan pihak ketiga.
- Keamanan instalasi WordPress tetap memerlukan pembaruan inti/plugin, HTTPS, akun admin dengan kata sandi kuat + MFA, backup, dan hosting yang terawat. Jangan menambahkan data perkara/identitas klien tanpa kebijakan privasi dan persetujuan yang sesuai.
- Teks testimoni dan statistik contoh adalah placeholder: ganti dengan materi yang sudah memperoleh izin. Tinjau semua klaim, informasi advokat, kebijakan privasi, dan kewajiban profesi sebelum publikasi.

## File tema

`style.css`, `functions.php`, templat PHP, dan aset statis. Tidak ada dependensi eksternal.
