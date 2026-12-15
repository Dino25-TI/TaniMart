# Audit dependency dan akses privat — 13 Desember 2026

## Temuan yang diperbaiki

- Vite 5 dan dependency esbuild lama memiliki advisori npm. Dependency diperbarui ke Vite 7.3.8 dan laravel-vite-plugin 2.1.0; lockfile mencatat versi yang diuji. Build produksi berhasil dan npm audit melaporkan 0 kerentanan pada saat pemeriksaan.
- Invoice pesanan lama dengan beberapa penjual menampilkan item semua toko kepada penjual peserta pesanan. Sekarang penjual hanya melihat item dan subtotal tokonya; pembeli dan admin tetap melihat invoice lengkap. Perubahan total hanya berlaku pada tampilan, tidak disimpan ke database.
- Respons invoice dan halaman admin diberi Cache-Control private, no-store untuk mengurangi penyimpanan data privat di cache.

## Cakupan pengujian akses

SecurityAccessTest menguji akun pemilik, akun lain, admin, dan tamu untuk invoice, dokumen identitas penjual, bukti refund, bukti pencairan, bukti komplain/pengiriman, dan lampiran TaniAI. Lampiran AI tetap hanya dapat diakses pemilik percakapan, termasuk ketika akun lain adalah admin. Berkas privat yang diuji tidak menunjukkan akses lintas akun yang tidak diizinkan.

Seluruh tes PHP: 67 tes, 939 assertion. Pengujian memakai database SQLite dan storage pengujian terisolasi.

## Batas pemeriksaan

Ini pemeriksaan terbatas, bukan sertifikasi keamanan seluruh aplikasi. Konfigurasi server deployment, HTTPS, izin filesystem, kredensial produksi, upload berbahaya, rate limit, dan layanan eksternal tetap perlu pemeriksaan tersendiri. Hasil npm audit mengikuti database advisori pada waktu pemeriksaan.

## Penguatan upload — 13 Desember 2026

SafeUpload diterapkan pada KTP, bukti refund/pencairan, bukti komplain/pengiriman, foto produk/profil, dan lampiran AI. Aturan membaca MIME dari isi file dengan fileinfo dan mencocokkannya dengan ekstensi asli, di samping daftar format serta batas MB yang sudah ada. Gambar dibatasi 8192 piksel per sisi dan 24 megapiksel agar file terkompresi kecil tidak memiliki dimensi berlebihan. Tidak ada perubahan pada file atau data lama.

Tes mencakup file normal, ekstensi yang tidak cocok, konten PHP berkedok PNG, HTML berkedok TXT, SVG, gambar berdimensi berlebihan, serta penolakan lampiran AI sebelum panggilan layanan eksternal. Seluruh suite PHP setelah perubahan: 70 tes, 952 assertion, lulus. Tes akses berkas privat dari bagian sebelumnya juga tetap lulus.

Validasi ini bukan pemindai antivirus dan tidak membuktikan PDF bebas malware. PDF/TXT AI tetap dikirim sebagai unduhan dengan nosniff dan CSP sandbox melalui endpoint pemilik. Konfigurasi server agar direktori upload publik tidak mengeksekusi skrip tetap perlu diverifikasi saat deployment.

## Login, pemulihan password, dan sesi — 13 Desember 2026

- Login dibatasi lima kegagalan per kombinasi email/IP selama 60 detik. Login berhasil menghapus hitungan kegagalan tersebut. Batas tambahan 30 permintaan per IP per menit mencegah pergantian email untuk melewati batas pertama. Pesan menunggu ditampilkan dalam bahasa Indonesia.
- Permintaan reset tetap memberi pesan yang sama untuk email dikenal, tidak dikenal, dan kegagalan pengiriman email. Kesalahan pengiriman dicatat hanya sebagai jenis exception tanpa alamat email atau kredensial. Ini menyamakan pesan, bukan menjamin kesamaan waktu respons.
- Token reset Laravel berlaku 60 menit, hanya dapat dipakai sekali, dan pengiriman ulang memiliki jeda 60 detik. Endpoint pengiriman/reset tetap dibatasi lima permintaan per menit. Tes membuktikan kedaluwarsa, pemakaian ulang ditolak, dan remember token berubah setelah reset berhasil.
- Middleware sesi membandingkan hash password sesi dengan akun pada permintaan berikutnya, termasuk cookie remember. Sesi dengan hash lama ditutup setelah password berubah. Login/registrasi baru langsung mencatat hash; sesi lama sebelum pembaruan mulai memiliki baseline pada kunjungan pertama. Perubahan password melalui profil mempertahankan sesi perangkat yang melakukan perubahan.

Belum ada status akun nonaktif/suspend di schema dan alur admin saat audit; karena itu penonaktifan akun bukan fitur yang telah diuji atau ditambahkan pada tahap ini. Rate limit menggunakan cache Laravel: deployment dengan beberapa instance perlu cache bersama dan konfigurasi proxy/IP yang benar.

Validasi: 78 tes PHP, 1018 assertion lulus; delapan tes browser desktop/mobile lulus pada perubahan autentikasi (sebelum tambahan pemeriksaan cookie remember yang kemudian diuji dalam suite PHP). Tidak mengirim email sungguhan atau mengubah database pengguna lokal.

Referensi advisori: https://github.com/advisories/GHSA-67mh-4wv8-2f99 dan https://github.com/advisories/GHSA-587h-7wmj-h5pm.
