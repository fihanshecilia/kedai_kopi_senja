# Kedai Kopi Senja

Web application Laravel untuk operasional Manajer dan Kasir serta pemrosesan data CSV.

## Status hasil

| Bagian | Status |
|---|---|
| Web Manajer dan Kasir | Diimplementasikan |
| REST API pelanggan | Diimplementasikan |
| Migration dan database MySQL `db_kedai_kopi_senja` | Sudah dijalankan pada workspace ini |
| Seeder akun dan data demo | Diimplementasikan; sudah dijalankan dua kali |
| Sinkronisasi harga dan fallback supplier | Diimplementasikan dan diuji |
| Import CSV Data Awal | Tersedia untuk Manajer; data sumber sudah diimpor ke database target |
| Diagram ERD/UML | Source diagram tersedia; belum diverifikasi terhadap Lampiran A/B yang tidak disertakan |

## Teknologi dan arsitektur

- PHP 8.3, Laravel 13, Eloquent ORM.
- MySQL/MariaDB untuk data aplikasi.
- Blade, Vite, dan Bootstrap untuk Web.
- REST API JSON pelanggan menggunakan bearer token acak yang disimpan sebagai SHA-256 hash di database.

Web, API, dan perintah Artisan memakai koneksi default Laravel yang sama dari `.env`.

## Role

- **Manajer (Web):** menu, bahan, resep, pemrosesan CSV melalui phpMyAdmin dan Artisan, stok minimum, stok masuk, laporan penjualan/bahan menipis/HPP-margin, sinkronisasi harga, ganti password, logout.
- **Kasir (Web):** daftar menu, pembuatan pesanan, alur status, pembatalan pesanan baru, struk, reset password pelanggan, ganti password, logout.
- **Pelanggan (API):** registrasi/login nomor HP, melihat menu, membuat pesanan dengan nomor meja 1–10, status dan struk pesanan sendiri, ganti password, logout.

Route Web dipisahkan dengan middleware `role:manajer` dan `role:kasir`. API mengautentikasi pelanggan menggunakan bearer token dan mengikat akses pesanan ke `user_id` dari token.

## Persyaratan

- PHP 8.3 atau lebih baru dengan ekstensi PDO MySQL, Mbstring, OpenSSL, dan Ctype.
- Composer.
- MySQL/MariaDB.
- Node.js dan npm untuk build asset.

## Instalasi dan konfigurasi

1. Pasang dependency:

   ```sh
   composer install
   npm install
   ```

2. Salin `.env.example` menjadi `.env`, lalu atur `APP_KEY`, `APP_URL`, dan konfigurasi MySQL. Nama database yang digunakan adalah `db_kedai_kopi_senja`.
3. Buat database MySQL bila belum ada, kemudian jalankan:

   ```sh
   php artisan key:generate
   php artisan config:clear
   php artisan migrate --force
   php artisan db:seed --force
   npm run build
   ```

   Database baru tersebut sudah dibuat, dimigrasikan, dan di-seed pada workspace saat implementasi. File `.env` lokal tidak masuk Git.

4. Akun demo:

   | Role | Username | Password |
   |---|---|---|
   | Manajer | `manajer` | `manajerpunya` |
   | Kasir | `kasir` | `kasirpunya` |

   Ganti password demo sebelum deployment yang dapat diakses pihak lain. Pelanggan mendaftar sendiri melalui API.

## Menjalankan Web

```sh
php artisan serve --host=0.0.0.0 --port=8000
```

Login staf tersedia di `/login`. Web hanya untuk Manajer dan Kasir; akun Pelanggan tidak dapat login sebagai staf.

## REST API pelanggan

Semua endpoint mengembalikan JSON. Validasi gagal menggunakan status HTTP 422.

| Method | Path | Akses |
|---|---|---|
| `POST` | `/api/customer/register` | Publik |
| `POST` | `/api/customer/login` | Publik |
| `PATCH` | `/api/customer/password` | Bearer token |
| `POST` | `/api/customer/password` | Bearer token; kompatibilitas klien |
| `POST` | `/api/customer/logout` | Bearer token |
| `GET` | `/api/customer/menus` | Bearer token |
| `POST` | `/api/customer/orders` | Bearer token |
| `GET` | `/api/customer/orders` | Bearer token |
| `GET` | `/api/customer/orders/{id}` | Pemilik pesanan |
| `GET` | `/api/customer/orders/{id}/receipt` | Pemilik pesanan |

Nomor HP harus angka dan minimal 10 digit; password minimal 8 karakter. Reset oleh Kasir mencabut token lama dan mewajibkan ganti password pada login API berikutnya.

## Pesanan, harga, dan stok

- Status bergerak hanya `baru` → `diproses` → `selesai`. Kasir hanya dapat membatalkan status `baru`.
- Transaksi memvalidasi menu aktif, resep yang tidak kosong, dan gabungan kebutuhan semua item secara atomik.
- Saat pesanan dibuat, kebutuhan bahan disimpan pada `pesanan_bahans` dan mengurangi stok tersedia melalui `stok_direservasi`. Stok fisik tetap sama sampai Kasir mengubah status ke `diproses`; saat itu jumlah reservasi dikurangi dan stok fisik dipotong tepat sekali.
- Pembatalan status `baru` melepas reservasi tanpa mengubah stok fisik. Status selain `baru` tidak dapat dibatalkan. Ketersediaan bahan adalah stok fisik dikurangi reservasi.
- Subtotal menggunakan snapshot harga menu saat transaksi; service 5% dari subtotal; pajak 10% dari subtotal ditambah service. Nilai-nilai transaksi tersimpan dan struk lama tidak berubah ketika harga menu diedit.
- HPP per porsi adalah jumlah `takaran × harga_satuan` resep. HPP/margin tidak ditampilkan kepada Kasir. Jika harga salah satu bahan belum tersedia, HPP dan margin menu tersebut ditandai belum dapat dihitung.
- Bahan minimum dibandingkan dengan stok tersedia; nilai sama dengan batas minimum ditandai menipis.

## Supplier dan fallback harga

Konfigurasi environment:

```dotenv
SUPPLIER_PRICE_ENDPOINT=
SUPPLIER_API_KEY=
```

Endpoint dan kredensial Supplier untuk project ini belum diberikan. URL di atas sengaja kosong; contoh format respons berikut bukan bukti koneksi Supplier aktif. Setelah mendapat endpoint dan API key resmi, endpoint harus menerima bearer API key dan mengembalikan JSON seperti:

```json
{
  "data": [
    { "nama": "Kopi Senja Demo", "harga_satuan": 150 }
  ]
}
```

Nama bahan dicocokkan setelah spasi dirapikan dan huruf dijadikan lowercase. Request memiliki timeout 8 detik. Jika koneksi, autentikasi, atau respons gagal, harga database tidak diubah; aplikasi menampilkan pemberitahuan fallback dan mencatat detail kegagalan pada log aplikasi. Uji fallback dengan mengubah endpoint/API key menjadi tidak valid, jalankan sinkronisasi harga dari Web Manajer, lalu pastikan harga dan tanggal pembaruan terakhir tetap sama. Perilaku fallback diuji menggunakan HTTP fake.

Pada `.env` aktif saat audit ini, endpoint maupun API key belum dikonfigurasi. Karena itu belum ada sinkronisasi ke Supplier nyata; pengujian sukses, timeout/koneksi, API key ditolak, respons tidak valid, serta perhitungan HPP/margin menggunakan HTTP fake.

## Migration dan seeder

- Migration awal yang dipertahankan: `database/migrations/`.
- Migration pelengkap alur transaksi: `database/migrations/2026_11_17_000000_expand_kedai_kopi_workflow.php`.
- Migration staging/master ditambahkan terpisah di `database/migrations/2026_11_17_153500_create_csv_staging_tables.php`; pada database yang sudah ada jalankan hanya migration baru tersebut dengan `php artisan migrate --path=database/migrations/2026_11_17_153500_create_csv_staging_tables.php --force`.
- Seeder akun: `database/seeders/UserSeeder.php`.
- Seeder katalog demo: `database/seeders/DemoSeeder.php`.
- Master kategori: `php artisan db:seed --class=MasterKategoriMenuSeeder --force`. Letakkan CSV asli di `storage/app/csv/master_kategori_menu.csv`.
- Seeder stok demo: `php artisan db:seed --class=DemoStockSeeder --force`. Jalankan setelah Data_Awal selesai diproses; CSV asli dibaca dari `storage/app/csv/seed_stok_demo.csv`.

Seeder katalog demo menggunakan `firstOrCreate`, tidak menghapus data, dan tidak membuat pesanan. Seeder stok demo memperbarui hanya bahan yang tercantum di CSV, menolak stok yang sudah dipakai pada pesanan, dan mensyaratkan stok Susu UHT tepat 0,3 liter.

## Import CSV Data Awal

Halaman upload Web telah dihapus. Impor `bahan.csv`, `menu.csv`, dan `resep.csv` dari Data_Awal melalui phpMyAdmin ke tabel `staging_bahans`, `staging_menus`, dan `staging_reseps`. Pilih opsi agar baris pertama CSV dipakai sebagai nama kolom. Jangan mengimpor ulang file tersebut ke tabel utama; pemindahan dan validasi dilakukan dengan:

```sh
php artisan csv:process-staging --dry-run
php artisan csv:process-staging
```

Kategori harus dimuat terlebih dahulu melalui `MasterKategoriMenuSeeder`. Perintah staging mengonversi `kg` ke `g` dan `liter` ke `ml`, mempertahankan stok bahan yang sudah ada, menandai baris sukses, dan menyimpan alasan baris gagal pada kolom `error_message`. Perbaiki baris staging yang gagal di phpMyAdmin lalu jalankan perintah kembali. Jika satu resep menu tidak valid, semua resep menu tersebut ditahan agar tidak menjadi resep parsial.

`DemoStockSeeder` dijalankan secara terpisah setelah Data_Awal diproses; importer staging tidak membaca atau menerapkan `seed_stok_demo.csv`. Sumber master kategori dan seed stok resmi tidak tersedia pada folder CSV aktif saat audit, sehingga kedua seeder itu belum dijalankan pada database MySQL. Tiga referensi bahan yang tidak cocok pada Data_Awal adalah `Biji kopi arabica`, `Susu oat`, dan `Sirup vanila`; 16 baris resep terkait ditahan (tiga bahan tidak cocok dan resep lain pada menu yang sama) sampai data sumber diperbaiki.

## ERD dan UML

- ERD source: [`docs/erd/erd.mmd`](docs/erd/erd.mmd).
- UML Activity source: [`docs/uml/activity.puml`](docs/uml/activity.puml).
- Kedua sumber diagram dibuat dari skema dan alur pada prompt yang tersedia. Dokumen Use Case Scenario serta Lampiran A/B tidak ada pada file yang diterima; varian diagram dan lembar self-check resmi karenanya perlu dicocokkan saat lampiran tersebut tersedia.
- ERD/UML final masih harus dicocokkan dengan lampiran resmi.

## Pengujian

Jalankan:

```sh
php artisan test
npm run build
```

Pengujian mencakup API pelanggan dari registrasi/login sampai logout, reset/ganti password sementara, pemisahan role, fallback supplier, reservasi stok gabungan, pemotongan saat proses, pelepasan saat pembatalan, CRUD bahan/menu/resep, perlindungan data katalog yang sudah dipakai, pemrosesan staging berulang, serta seeder master/demo.

## Self-check

- [x] Database baru `db_kedai_kopi_senja` dibuat dan seluruh migration berhasil dijalankan.
- [x] Seeder demo idempotent dan menyediakan akun staf serta data katalog tanpa transaksi.
- [x] Web role Manajer/Kasir dan REST API Pelanggan terpisah oleh otorisasi server.
- [x] Status pesanan, snapshot harga, perhitungan transaksi, dan reservasi stok diuji.
- [x] Supplier fallback mempertahankan harga terakhir dan telah diuji.
- [x] README mencatat cara import CSV, konversi satuan, dan penanganan baris bermasalah.
- [x] Importer CSV untuk data awal dan laporan baris yang dilewati.
- [ ] Cocokkan ERD/UML dengan Use Case Scenario dan Lampiran A/B: lampiran tidak tersedia.
- [ ] Uji langsung seluruh halaman melalui browser dan deployment UKK: belum dilakukan.
