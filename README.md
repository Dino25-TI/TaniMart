<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Pengujian pembayaran TaniMart

### Pengujian browser otomatis

Prasyarat: Node.js 20.19+ atau 22.12+ (disarankan Node 24), Google Chrome, PHP dengan PDO SQLite, dan dependency Composer terpasang. Jalankan dari folder proyek:

```sh
npm ci
npm run test:browser
npm run test:browser:report
```

Runner Playwright menjalankan server khusus pada `127.0.0.1:18770` dengan database SQLite, sesi, cache tampilan, dan akun dummy sementara di folder temp. Server menolak memakai port yang sedang terpakai; server aplikasi lokal pada port 8000 tidak digunakan. `.env` proyek tidak dimuat oleh bootstrap browser, koneksi database hanya SQLite sementara, dan request layanan eksternal diblokir. CSRF tetap aktif karena lingkungan browser memakai `browser-testing`, bukan bypass PHPUnit. Jangan menjalankan `tests/Browser/setup.php` sebagai seeder database lokal.

Empat skenario dijalankan dalam dua konfigurasi Chrome: desktop dan emulasi Pixel 7. Skenario mencakup login salah/benar serta tiga role, pencarian → keranjang → perubahan jumlah → pembuatan pesanan, navigasi/filter admin serta keyboard modal, dan inbox admin/pribadi. Checkout berhenti pada pesanan berhasil dibuat; pembayaran Midtrans sungguhan tidak disimulasikan oleh browser suite ini. Tes backend webhook/refund tetap dijalankan melalui PHPUnit.

Pada Laragon, runner mendeteksi PHP 8.1.10 di lokasi yang digunakan proyek ini. Jika berbeda, isi `TANIMART_TEST_PHP` dengan path executable PHP yang sesuai. Chromium/Chrome yang dipakai adalah channel Chrome terpasang; tidak perlu mengunduh browser tambahan untuk konfigurasi bawaan. Hasil gagal menyimpan screenshot dan trace dalam `test-results`, laporan HTML dalam `playwright-report`; keduanya diabaikan Git. Ini belum pengujian Safari/Firefox atau perangkat fisik.

### Microinteractions

Pedoman warna, tipografi, jarak, komponen, animasi, dan aksesibilitas tersedia di [DESIGN.md](DESIGN.md). `public/css/accessibility.css` menyediakan fokus keyboard, target sentuh, dan perbaikan layout checkout. Dialog pencarian menahan fokus serta menonaktifkan interaksi latar selama terbuka; Escape mengembalikan fokus ke tombol pemicu. Tombol kata sandi memiliki nama dan status aksesibel, dan form utama memakai autocomplete sesuai kegunaan.

Audit awal mencakup beranda, detail produk, keranjang, checkout, login, registrasi, TaniAI, dan dashboard admin pada lebar 320/390/768/1366 px. Nama produk panjang pada ringkasan checkout kini membungkus tanpa membuat halaman melebar. Label kontrol dan alur fokus diuji melalui Chrome headless. Pemeriksaan pembaca layar, zoom lintas browser, perangkat fisik, dan keseluruhan kontras setiap komponen belum merupakan audit kepatuhan WCAG penuh.

Efek antarmuka bersama ada di `public/css/interactions.css` dan `public/js/interactions.js`, dimuat melalui `partials.interactions`. Tombol memiliki feedback tekan/fokus, kartu beranda memiliki hover ringan, bagian beranda memiliki reveal singkat, dan gambar produk menampilkan shimmer hanya ketika benar-benar memuat. Gambar gagal memakai pesan pengganti. Konten tetap terlihat jika JavaScript tidak berjalan.

Loading submit hanya memberi feedback pada login, registrasi, pemulihan password, dan penambahan keranjang. Tidak ada request AJAX tambahan atau perubahan mekanisme pembayaran, refund, pembatalan, maupun pencairan. Tombol tidak dinonaktifkan oleh skrip ini agar nilai submitter tetap ikut terkirim. Status dipulihkan saat kembali melalui riwayat browser. Pesan sukses memakai toast yang dapat ditutup, tanpa menggandakan toast lama. Pengaturan `prefers-reduced-motion` mematikan efek gerak dan smooth scrolling.

Uji manual: tekan tombol dengan mouse/keyboard, coba tambah keranjang, kembali melalui Back, periksa gambar pada koneksi lambat atau gagal, tutup notifikasi sukses, dan aktifkan Reduced motion di DevTools. Efek parallax, pinned scroll, magnetic button, serta library eksternal belum dipasang karena tidak diperlukan untuk perubahan ini.

### Setelah menarik pembaruan branch dino

Jalankan dari folder proyek:

```sh
git pull origin dino
php artisan migrate
php artisan optimize:clear
```

Konfigurasi `.env`, kata sandi aplikasi SMTP, kredensial Midtrans/Gemini, database, serta lampiran privat tidak ikut Git. Tiap anggota tim memakai konfigurasi lokalnya sendiri. Jalankan `php artisan schedule:work` di terminal terpisah untuk scheduler lokal.

Opsional, hanya untuk database demo lokal: `php artisan db:seed --class=LocalDemoSeeder` membuat akun dan produk contoh. Seeder ini juga mengatur ulang kata sandi akun demo menjadi `123456`, jadi jangan jalankan pada database berisi akun sungguhan. Seeder tidak dijalankan otomatis ketika pull atau migrasi.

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

## Saldo dan pencairan penjual

### Filter antrean admin

Halaman Pencairan, Refund, Verifikasi Penjual, dan Komplain menyediakan pencarian, status, admin terkait, umur, serta urutan. Antrean terbuka mendapat prioritas; urutan awal adalah pengajuan paling lama. Filter ikut terbawa saat berpindah halaman dan dapat dibersihkan dengan Reset. Pencairan dapat difilter berdasarkan admin pengambil; verifikasi/komplain berdasarkan admin peninjau, dan refund berdasarkan admin yang mengonfirmasi. Filter tersebut tidak menugaskan pekerjaan kepada admin baru.

Penanda umur memakai waktu pengajuan dibuat dan berhenti pada waktu keputusan untuk pengajuan yang sudah selesai. Untuk refund, yang ditampilkan adalah umur pesanan sejak dibuat, bukan waktu mulai antrean refund. Filter terbuka lama memakai ambang `marketplace.review_reminder_hours` (bawaan 48 jam). Refund tetap membuka antrean belum selesai secara bawaan; gunakan status Selesai atau Semua status untuk riwayat.

### Pemisahan notifikasi admin dan marketplace

`/admin/notifikasi` memakai layout admin dan hanya menampilkan notifikasi operasional milik admin yang login. `/notifikasi` hanya memuat aktivitas belanja/jualan pribadi. Badge dan lonceng admin menghitung notifikasi dengan scope `admin` yang belum dibaca. Status baca kedua inbox terpisah, termasuk bila satu akun menerima kejadian yang sama dalam dua peran. Migrasi `2026_12_10_000000_separate_admin_marketplace_notices` mengklasifikasikan data lama dan mempertahankan status baca yang sudah ada.

### Audit alur 9 Desember 2026

- Penjual dapat memberi satu tanggapan komplain melalui halaman **Pengiriman, komplain dan retur**. Tanggapan terlihat oleh pembeli, penjual terkait, dan admin. Keputusan akhir tetap dilakukan admin. Alur retur diterima menambah stok tepat sekali dan refund tetap antre sampai terkonfirmasi.
- Perubahan status pesanan/refund melalui model segera menghasilkan notifikasi per akun. Scheduler tetap memeriksa perubahan dari pembaruan langsung database. Pengajuan pembatalan memberi notifikasi kepada penjual dan penolakan memberi notifikasi kepada pembeli.
- **Aktivitas** menyimpan pelaksana, waktu, alasan keputusan, dan tautan ke detail/bukti. Tanggapan penjual disimpan sekali agar tidak dapat ditulis ulang sesudah ditinjau.
- Saldo yang kekurangan dana karena refund memblokir pencairan dan memberi pemberitahuan admin. Pengajuan pencairan ditolak hanya setelah admin memastikan belum mentransfer dana. Rekening yang masih ditinjau tidak menggantikan rekening yang sudah disetujui atau salinan rekening pada pengajuan lama.
- TaniAI memakai panduan aplikasi untuk verifikasi penjual, refund, komplain, COD, dan pencairan. Kegagalan Gemini ditandai sebagai jawaban panduan lokal. Sapaan tidak lagi menyisipkan produk acak.

Tes otomatis menggunakan database SQLite sementara, Midtrans tiruan, dan bukti transfer dummy. Pengujian transaksi Sandbox sungguhan, transfer bank, pelacakan kurir eksternal, serta konkurensi MySQL di deployment perlu diverifikasi terpisah. `schedule:list` hanya membuktikan jadwal terdaftar, bukan memastikan cron deployment aktif.

Untuk uji manual: buat pesanan Sandbox, bayar, periksa notifikasi penjual, proses dan masukkan resi, konfirmasi diterima sebagai pembeli, ajukan pencairan sebagai penjual, lalu tinjau sebagai admin. Pada pesanan lain, ajukan komplain saat dikirim, beri tanggapan sebagai penjual, tentukan retur/refund sebagai admin, dan cocokkan stok, saldo, progres serta bukti refund. Gunakan data dan transfer simulasi selama Sandbox.

### Penyelesaian transaksi dan tindak lanjut

Menu **Tindak lanjut** menampilkan pesanan berbayar yang belum dikirim setelah 48 jam, verifikasi dan komplain yang menunggu 48 jam, serta pencairan yang lama ditangani. Scheduler mengirim pengingat paling banyak sekali sehari per kasus kepada pihak yang perlu bertindak.

Admin yang menangani pencairan aktif tidak dapat dicabut perannya atau dihapus. Admin lain dapat mengambil alih setelah 24 jam, atau setelah penanggung jawab kehilangan akses admin, dengan alasan dan konfirmasi hasil pemeriksaan bahwa dana belum ditransfer. Riwayat pengalihan tercatat di **Aktivitas**.

Pengiriman wajib menyertakan nomor resi dari kurir. Validasi aplikasi memeriksa format dan kelengkapan; keabsahan resi tetap diperiksa ke kurir.

Penyelesaian transfer refund dan pencairan wajib menyertakan referensi, nominal, bukti gambar, dan konfirmasi pencocokan rekening tujuan. Menu **Catatan transfer** menyimpan salinan rekening serta referensi yang unik per lingkungan Sandbox atau produksi. Ini adalah pencatatan hasil pemeriksaan admin atas bank, belum merupakan verifikasi otomatis bank.

Checkout mempunyai batas pembayaran 30 menit. Jadwal `marketplace:maintain-orders` berjalan setiap menit. Pesanan tanpa sesi pembayaran dibatalkan secara lokal setelah batas waktu, dan reservasi stok dipulihkan sekali. Pesanan yang mempunyai sesi Midtrans melewati antrean pembatalan gateway sebelum stok dilepas.

Admin mencatat bukti barang tiba melalui halaman **Pengiriman dan komplain**. Setelah dua hari sejak pencatatan tersebut, pesanan diselesaikan otomatis jika tidak ada komplain terbuka atau refund. Pesanan yang dikirim tujuh hari tanpa bukti tiba masuk notifikasi tindak lanjut admin.

Pembeli mengajukan komplain sekali sebelum pesanan selesai. Admin menolak, meminta retur dengan petunjuk alamat, atau menyetujui refund tanpa retur. Pembeli mencatat resi retur dan penjual mengonfirmasi barang kembali untuk memulihkan stok sekali. Jika pengembalian macet, admin dapat memutuskan refund melalui halaman komplain; stok dipulihkan otomatis hanya setelah konfirmasi penerimaan retur oleh penjual.

Pencairan wajib diambil oleh satu admin sebelum transfer. Pengajuan yang sedang ditangani hanya dapat diselesaikan atau dilepas oleh admin tersebut. Pelepasan memerlukan alasan dan konfirmasi bahwa dana belum ditransfer. Hasil transfer yang belum pasti perlu dicocokkan dengan bank terlebih dahulu. Menu **Aktivitas** mencatat pelaksana dan waktu keputusan.

Penjual dapat mengajukan perubahan rekening dengan dokumen identitas baru. Rekening lama tetap digunakan sampai admin menyetujui perubahan. Pengajuan pencairan yang sudah tercatat mempertahankan salinan rekening tujuannya. Mutasi saldo mencatat perubahan per pesanan dan pencairan serta direkonsiliasi saat halaman saldo dibuka dan lewat scheduler.

Notifikasi tersedia dari menu akun dan panel admin. Status pesanan dan refund diperbarui lewat pemeriksaan berkala, sedangkan keputusan verifikasi, komplain, dan pencairan membuat notifikasi saat disimpan.

Tautan **Lupa kata sandi** menggunakan token sekali pakai dari password broker Laravel. Atur SMTP deployment agar email benar-benar terkirim. Pengujian otomatis memakai email tiruan dan tidak membuktikan koneksi SMTP di laptop tim.

Untuk Gmail SMTP lokal, gunakan `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, `MAIL_ENCRYPTION=tls`, dan `MAIL_MAILER=smtp`. Isi `MAIL_USERNAME` serta `MAIL_FROM_ADDRESS` dengan Gmail pengirim yang sama. Isi `MAIL_PASSWORD` dengan App Password akun Google yang mengaktifkan verifikasi dua langkah. Simpan kredensial hanya di `.env`. Setelah disimpan, jalankan `php artisan config:clear`, lalu uji menu **Lupa kata sandi** memakai email penerima yang dimiliki sendiri.

Penjual membuka `/saldo-penjual` dari menu akun. Pembayaran Midtrans tercatat masuk saldo tertahan dan tersedia setelah pesanan selesai tanpa refund. Pengajuan mencadangkan saldo sampai admin menolak atau mencatat transfer selesai melalui `/admin/withdrawals`. Transfer selesai wajib menyertakan referensi dan gambar bukti. Penjual hanya dapat membuka buktinya sendiri.

Rekening pencairan berasal dari pengajuan verifikasi yang disetujui admin. Penjual lama dapat mengajukan verifikasi rekening melalui halaman verifikasi penjual. Nominal memakai subtotal produk tanpa biaya platform. Saldo Sandbox dipisahkan dari produksi. Catatan pembayaran historis sebelum migrasi pencairan dianggap Sandbox sesuai lingkungan proyek saat migrasi dibuat.

## Pemrosesan refund

Pesanan berbayar yang dibatalkan otomatis masuk **Refund** di panel admin. Scheduler `midtrans:process-refunds` memverifikasi kanal pembayaran dari Midtrans setiap lima menit. Untuk BNI VA dan transfer bank lainnya yang dikenali sebagai `bank_transfer` atau `echannel`, admin melakukan transfer di luar aplikasi dan mencatat nominal serta referensi transfer yang sudah berhasil.

`MIDTRANS_AUTO_REFUNDS=false` adalah pengaturan bawaan. Untuk menguji jalur otomatis, aktifkan hanya pada lingkungan Sandbox dan gunakan transaksi QRIS atau e-wallet yang mendukung refund. Sistem memverifikasi transaksi dan nominal, mengirim permintaan dengan referensi yang sama jika perlu mengulang, dan menandai selesai setelah status Midtrans mengonfirmasi refund penuh dengan referensi yang cocok. Aktivasi produksi perlu pengujian di Sandbox dan konfirmasi kemampuan refund akun Midtrans.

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
