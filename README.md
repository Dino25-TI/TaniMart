<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Pengujian pembayaran TaniMart

Aktifkan ekstensi PHP `pdo_sqlite`, lalu jalankan tes dari direktori proyek.

```sh
php artisan test
```

Tes webhook memakai database SQLite di memori dan respons Midtrans tiruan. Tes mencakup signature yang salah, akses pembeli lain, settlement, kedaluwarsa, pengiriman ulang notifikasi, dan penandaan refund yang masih perlu diproses.

Untuk memeriksa webhook Sandbox tanpa polling, gunakan pesanan tes baru dan catat stok setelah checkout. Jeda scheduler dan tutup tab pembayaran setelah menyalin nomor VA. Selesaikan pembayaran di simulator, lalu cocokkan notifikasi settlement HTTP 200 dengan status `dikemas`, waktu pembayaran, dan stok yang tetap sama. Aktifkan kembali scheduler setelah selesai.

## Pemeriksaan deployment TaniMart

- Arahkan document root server ke direktori `public`. Pastikan server dapat menulis ke `storage`, `bootstrap/cache`, dan `public/uploads`. Simpan unggahan pada penyimpanan persisten.
- Gunakan HTTPS untuk endpoint `POST /midtrans/webhook`. Pastikan lingkungan, kredensial API, dan secret signature sesuai dengan akun Midtrans yang digunakan. Simpan nilai kredensial di konfigurasi server.
- Atur `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` ke alamat HTTPS server. Jika HTTPS berakhir di reverse proxy, atur Laravel agar mempercayai header dari proxy yang digunakan deployment.
- Jalankan `composer install --no-dev --optimize-autoloader`. Periksa `php artisan migrate:status`, ambil backup database, lalu jalankan `php artisan migrate --force` untuk migrasi yang sudah ditinjau. Setelah konfigurasi server siap, jalankan `php artisan config:cache` dan periksa `php artisan route:list --path=midtrans`.
- Jalankan `php artisan schedule:run` setiap menit dari penjadwal sistem. Jalankan `php artisan schedule:list` untuk memeriksa pendaftaran jadwal, lalu cari catatan eksekusi `Midtrans payment scheduler executed` dan `Midtrans cancellation scheduler executed` dengan `exit_code=0` di log deployment. Kedua command dijadwalkan setiap lima menit.
- Checkout, webhook, dan kedua command Midtrans berjalan langsung. Pisahkan pengaturan worker jika deployment menggunakan driver antrean asinkron untuk pekerjaan lain.
- Untuk investigasi, cocokkan waktu kejadian, ID pesanan, jenis error, dan status HTTP. Simpan token Snap, signature, dan kredensial di luar log dan tangkapan layar.
- Status `refund_status=pending` berarti pengembalian dana masih perlu diproses dan dikonfirmasi.

## Menyamakan skema database tim

Bandingkan hasil `php artisan migrate:status` dari branch yang sama. Database lama mungkin masih mencatat empat migrasi November 2026 untuk status produk, kolom pengguna, kolom produk, dan kategori opsional. Salinan audit lokal ada di stash bernama **Backup migration TaniMart sebelum pull**. Skema dasar sekarang sudah menyediakan kolom-kolom tersebut, jadi riwayat instalasi lama boleh berbeda.

Migrasi `2026_12_08_170000_align_mysql_product_price_and_stock_defaults` menyamakan tipe harga produk dan stok default di MySQL. Migrasi ini mempertahankan harga dan stok produk yang sudah tersimpan. Instalasi baru dan peningkatan skema sudah diuji di database MySQL terpisah. Untuk membandingkan laptop tim, jalankan `migrate:status` dari branch yang sama dan cocokkan juga definisi kolom `products.price` serta `products.stock`.

## Verifikasi penjual

Pengguna mengajukan verifikasi melalui `/verifikasi-penjual`. Admin meninjau pengajuan melalui menu **Verifikasi**. Persetujuan memberikan peran `seller` dan membuka akses menambah produk. Jika ditolak, pengguna dapat memperbaiki data dan mengajukan ulang. Produk yang sudah tayang tetap tersedia.

Foto KTP dienkripsi dan tersimpan di `storage/app/seller-verifications`. Simpan direktori ini di penyimpanan persisten, di luar document root publik. Data identitas dan rekening di database juga dienkripsi. Cadangkan database dan berkas privat beserta akses aman ke `APP_KEY` agar pengajuan tetap dapat dibaca setelah pemulihan. Gunakan HTTPS untuk pengajuan dan pemeriksaan dokumen pada deployment.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
