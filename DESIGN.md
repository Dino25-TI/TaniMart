# Pedoman desain TaniMart

Pedoman ini mengikuti antarmuka Blade yang sudah ada. Utamakan komponen tersedia dan konsistensi antarmuka. Perubahan visual tidak mengubah otorisasi, nominal, stok, atau status transaksi.

## Identitas dan warna

Marketplace pertanian yang tenang, jelas, dan membantu pengguna menyelesaikan pekerjaan.

| Peran | Warna | Pemakaian |
| --- | --- | --- |
| Hijau utama | `#064633` | Navigasi aktif dan tindakan utama |
| Hijau pendukung | `#256448` | Tombol dan indikator positif |
| Hijau lembut | `#e7f2e9` | Latar status dan pilihan |
| Latar admin | `#effbf0` | Kanvas dashboard |
| Permukaan | `#ffffff` | Form, tabel, kartu |
| Teks utama | `#183124` | Judul dan isi |
| Teks pendukung | `#52645a` | Penjelasan |
| Garis | `#d0dbd1` | Pemisah dan batas kartu |
| Peringatan | `#ffdfaa` / `#664300` | Latar / teks antrean tertunda |
| Error | `#fff0ee` / `#a22d2d` | Latar / teks kesalahan |

Status tidak disampaikan hanya lewat warna. Sertakan label Menunggu, Selesai, atau Ditolak. Target kontras teks biasa 4.5:1, teks besar 3:1. Hindari hijau muda untuk teks kecil di atas putih.

## Tipografi dan jarak

- Pertahankan Plus Jakarta Sans pada halaman yang sudah memakainya; fallback Segoe UI, Arial, sans-serif. Font eksternal bukan syarat untuk menavigasi aplikasi.
- Isi marketplace 14–16 px. Tabel admin boleh lebih ringkas, tetapi data penting harus terbaca. Judul halaman sekitar 24–32 px, hierarki h1 → h2 → h3.
- Jarak dasar 4, 8, 12, 16, 24, 32, 48 px. Padding kartu 16–24 px; jarak antarbagian 24–32 px.
- Teks panjang membungkus. Nominal tidak terpotong; tabel besar menggunakan scroll lokal.

## Tombol, form, dan navigasi

- Satu tindakan utama per kelompok. Primer hijau solid, sekunder putih bergaris. Tindakan berisiko memakai kata kerja dan konfirmasi yang jelas.
- Target minimum 24 × 24 px untuk kontrol mandiri; layar sentuh utamakan 44 × 44 px. Checkbox/radio memakai label klik yang lapang.
- Button untuk tindakan, a untuk navigasi. Tombol ikon wajib memiliki nama aksesibel. Fokus keyboard memakai outline yang terlihat.
- Input memiliki label; placeholder hanya contoh. Gunakan autocomplete nama, email, alamat, dan password sesuai kegunaan.
- Kelompok radio memakai fieldset/legend. Pilihan pembayaran menunjukkan fokus dan status terpilih.
- Error memakai bahasa Indonesia dan menjelaskan perbaikan. Pertahankan input aman, jangan mengisi ulang password atau data rekening sensitif.
- Escape menutup menu akun. Dialog pencarian menjaga Tab di dalam dialog dan mengembalikan fokus setelah ditutup. Sediakan tautan lewati navigasi.

## Kartu, tabel, dashboard

- Kartu produk memuat gambar dengan rasio tetap, nama, harga/satuan, stok/ketersediaan, penjual, dan tindakan yang jelas.
- Radius tombol 8–12 px, kartu admin 12–16 px. Kartu marketplace mengikuti desain saat ini. Hindari bayangan berat dan efek kaca pada informasi transaksi.
- Admin memakai sidebar berkelompok, topbar, ringkasan data asli, grafik, antrean, daftar, lalu detail untuk keputusan.
- Badge oranye menghitung pekerjaan belum selesai. Notifikasi admin dan marketplace terpisah.
- Tabel memakai th dan pembungkus scroll berlabel. Seluruh halaman tidak boleh ikut melebar.

## Animasi, loading, dan feedback

- Implementasi bersama: `public/css/interactions.css`, `public/js/interactions.js`, dan `partials.interactions`.
- Tekan/hover 150–220 ms, reveal beranda sekitar 420 ms. Konten tetap tersedia tanpa JavaScript. Tidak ada scroll hijacking.
- Shimmer hanya saat gambar memuat; kegagalan memakai fallback. Hindari loading palsu.
- Feedback submit tidak mengubah request atau menghapus nilai submitter. Pulihkan saat Back. Pembayaran/refund/pencairan tidak mendapat animasi dekoratif berat.
- Pesan sukses dapat ditutup, tidak mengambil fokus, dan tidak berganda. Error penting tetap tersedia. Keadaan kosong menjelaskan tindakan berikutnya.
- `prefers-reduced-motion` mematikan efek gerak dan smooth scrolling. Parallax, pinned scroll, magnetic button, dan 3D bukan komponen wajib.

## Responsif dan aksesibilitas

- Uji 320, 390, 768, dan 1366 px. Jangan memakai overflow hidden untuk menyembunyikan layout rusak.
- Kolom form menjadi satu bila perlu; input teks 16 px pada layar sentuh. Jangan menonaktifkan zoom browser.
- Pertahankan urutan DOM, label, alt gambar, dan target sentuh. Dialog serta menu harus bisa dipakai tanpa mouse.
- Periksa Tab/Shift+Tab/Enter/Escape, reduced motion, gambar gagal, error/sukses, dan tombol Back.
- Tes Laravel memakai database terisolasi. Catat keterbatasan; jangan menyebut patuh WCAG penuh tanpa audit yang sesuai.
