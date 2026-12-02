## 1. RINGKASAN

Kedai Kopi Senja merupakan website yang dibuat untuk membantu pengelolaan toko Kak Rani. Sistem ini digunakan oleh dua jenis pengguna, yaitu Manajer dan Kasir.

Manajer dapat mengelola data bahan, menu, resep, stok, serta laporan. Sementara itu, Kasir dapat membuat pesanan, memilih metode pembayaran, dan memperbarui status pesanan.

Website ini dikembangkan menggunakan Laravel dan MySQL dengan tampilan berbasis web.

## 2. TEKNOLOGI YANG DIGUNAKAN

Teknologi yang digunakan dalam pengembangan website Kedai Kopi Senja adalah:

1. **PHP 8.3** — Bahasa pemrograman backend.
2. **Laravel 13** — Framework aplikasi.
3. **HTML** — Membuat struktur halaman web.
4. **CSS** — Mengatur tampilan halaman.
5. **Bootstrap 5** — Menyediakan komponen dan tata letak antarmuka.
6. **Bootstrap Icons** — Menyediakan ikon pada tampilan.
7. **JavaScript** — Menambahkan interaksi pada halaman.
8. **MySQL** — Mengelola database.
9. **Vite dan NPM** — Mengelola aset frontend.

## 3. CARA MENJALANKAN APLIKASI

### A. Persiapan

Pastikan perangkat sudah memiliki aplikasi dan kebutuhan berikut:

1. Laragon.
2. PHP versi 8.3 atau lebih baru.
3. Composer.
4. Node.js dan NPM.
5. MySQL.

### B. Instalasi Proyek

1. Clone atau salin repository proyek ke dalam folder kerja.

2. Buka terminal pada folder proyek.

3. Pasang kebutuhan Laravel dengan perintah:

   ```bash
   composer install
   ```

4. Pasang kebutuhan frontend:

   ```bash
   npm install
   ```

5. Buat file `.env` berdasarkan `.env.example`:

   ```bash
   copy .env.example .env
   ```

   File `.env` digunakan untuk menyimpan konfigurasi aplikasi, seperti nama aplikasi dan koneksi database. File `.env.example` merupakan contoh konfigurasi yang disediakan dalam proyek.

6. Buat application key:

   ```bash
   php artisan key:generate
   ```

   Perintah tersebut membuat kunci keamanan aplikasi Laravel dan menyimpannya pada bagian `APP_KEY` di file `.env`.

### C. Konfigurasi Database

1. Buat database MySQL dengan nama `db_kedai_kopi_senja`.

2. Sesuaikan pengaturan database pada file `.env` dengan konfigurasi MySQL di perangkat:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3307
   DB_DATABASE=db_kedai_kopi_senja
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   Sesuaikan `DB_PORT`, `DB_USERNAME`, dan `DB_PASSWORD` dengan konfigurasi MySQL yang digunakan.

3. Jalankan migrasi database:

   ```bash
   php artisan migrate
   ```

   Perintah ini digunakan untuk membuat tabel-tabel yang dibutuhkan aplikasi berdasarkan file migration.

4. Jalankan seeder:

   ```bash
   php artisan db:seed
   ```

   Seeder digunakan untuk membuat data awal yang dibutuhkan aplikasi, termasuk akun Manajer dan Kasir untuk pengujian.

### D. Impor Data Awal CSV

Data awal tersedia pada folder `storage/app/csv/Data_Awal/`, yang terdiri dari:

- `bahan.csv`
- `menu.csv`
- `resep.csv`

Langkah-langkah impor data:

1. Jalankan aplikasi.
2. Login menggunakan akun Manajer.
3. Buka halaman impor CSV.
4. Impor file bahan terlebih dahulu.
5. Impor file menu.
6. Impor file resep.
7. Periksa hasil impor dan peringatan yang ditampilkan sistem.

Ketentuan impor:

- Kode bahan, menu, dan resep dibuat otomatis oleh sistem.
- Template bahan dan menu tidak memerlukan kolom kode.
- Template resep menggunakan nama menu, nama bahan, takaran, dan satuan.
- Kolom dikenali berdasarkan nama sehingga urutannya boleh berbeda.
- Unduh template untuk memastikan nama kolom yang digunakan.
- Beberapa nama umum seperti `Nama`, `Harga`, `Stock`, dan `Unit` juga dikenali oleh sistem.

### E. Konfigurasi Supplier API

Konfigurasikan Supplier API pada file `.env`:

```dotenv
LAYANAN_URL=https://ukksmkn1katapang.next-it.co.id/kafe
LAYANAN_API_KEY=
```

Aplikasi mengirim permintaan `GET /harga-bahan` dari backend dengan header `X-API-Key`.

Respons API yang digunakan memuat:

- `diperbarui`
- `data[]` yang berisi `nama`, `satuan_dasar`, dan `harga_per_satuan`

Nama bahan dicocokkan setelah normalisasi spasi dan huruf, sedangkan satuan harus sama (`g`, `ml`, atau `pcs`).

Jika terjadi HTTP 401, timeout, kegagalan koneksi, JSON atau schema tidak valid, maupun data tidak cocok, sistem tidak mengubah harga lama. Penyebab dan tanggal harga terakhir ditampilkan pada halaman Bahan & Stok.

**Catatan keamanan:** Jangan memasukkan API key ke source code atau mengunggah file `.env` ke GitHub.

### F. Konfigurasi Reset Password Staf

Fitur reset password Manajer dan Kasir menggunakan Mailpit lokal untuk pengujian.

Jalankan Mailpit dan sesuaikan konfigurasi SMTP berikut pada file `.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="no-reply@kedai.test"
```

Buka antarmuka Mailpit melalui alamat:

`http://127.0.0.1:8025`

Tautan reset password dapat dilihat melalui antarmuka tersebut. Manajer dan Kasir mengatur email pemulihan melalui halaman Profil & Password.

Fitur reset password ini menggunakan Mailpit lokal dan tidak mengirim email melalui layanan sungguhan.

### G. Pengujian dan Menjalankan Aplikasi

1. Jalankan pengujian aplikasi:

   ```bash
   php artisan test
   ```

2. Jalankan server Laravel:

   ```bash
   php artisan serve
   ```

3. Buka terminal baru pada folder proyek, kemudian jalankan:

   ```bash
   npm run dev
   ```

4. Buka alamat website yang muncul pada terminal melalui browser.

Untuk menyiapkan aset frontend tanpa mode development, jalankan:

```bash
npm run build
```

## 4. AKUN PENGUJIAN

Aplikasi menyediakan dua jenis akun untuk pengujian:

1. **Manajer** — Digunakan untuk mengelola data bahan, menu, resep, stok, laporan, dan fitur khusus Manajer lainnya.
2. **Kasir** — Digunakan untuk membuat pesanan, memilih metode pembayaran, dan mengelola status pesanan.

Akun pengujian dibuat melalui seeder yang tersedia pada proyek. Username dan password dapat dilihat pada file:

`database/seeders/UserSeeder.php`

## 5. LETAK BERKAS

Berikut merupakan beberapa folder dan file penting dalam proyek Kedai Kopi Senja.

### A. Folder Aplikasi

```text
app/
├── Models/              # Menyimpan model database.
├── Http/
│   └── Controllers/     # Mengatur proses dan permintaan pengguna.
└── Services/            # Menyimpan proses utama aplikasi.
```

### B. Folder Database

```text
database/
├── migrations/          # Menyimpan struktur tabel database.
└── seeders/             # Menyimpan proses pembuatan data awal.
```

### C. Folder Routing dan Tampilan

```text
routes/
└── web.php              # Mengatur alamat halaman website.

resources/
└── views/               # Menyimpan tampilan halaman website.

public/                  # Menyimpan aset yang dapat diakses melalui website.
```

### D. Folder Data dan Pengujian

```text
storage/
└── app/
    └── csv/
        └── Data_Awal/   # Menyimpan file CSV data awal.

tests/                   # Menyimpan file pengujian aplikasi.

config/
└── services.php         # Menyimpan konfigurasi layanan Supplier API.
```

## 6. KEPUTUSAN PENGEMBANGAN

Beberapa keputusan dalam pengembangan aplikasi Kedai Kopi Senja yang tidak dijelaskan secara terperinci dalam kebutuhan sistem adalah sebagai berikut:

1. Tampilan website dibuat menggunakan Bootstrap agar halaman lebih mudah digunakan dan memiliki tampilan yang konsisten.
2. Satuan dasar bahan menggunakan gram, mililiter, dan pcs sesuai jenis bahan.
3. Data awal bahan, menu, dan resep dimasukkan melalui file CSV yang telah disediakan.
4. Data akun pengujian dibuat menggunakan seeder dan dipisahkan dari proses impor data CSV.
5. Jika terdapat perbedaan penulisan nama bahan pada data CSV, sistem melakukan penyesuaian berdasarkan aturan yang telah ditentukan.
6. Data bahan yang tidak dapat dikenali akan ditangani sesuai aturan proses impor dan ditampilkan sebagai peringatan.
7. Stok minimum awal ditetapkan sebesar 0 jika tidak terdapat nilai yang ditentukan.
8. Jika layanan Supplier API tidak dapat diakses atau API key tidak valid, sistem menggunakan harga terakhir yang tersimpan di database.

## 7. LEMBAR SELF-CHECK

Berikut merupakan hasil pemeriksaan fitur pada aplikasi Kedai Kopi Senja:

1. CRUD bahan, menu, dan resep — **Teruji**
2. Pencatatan stok masuk, pengaturan batas minimum per bahan, dan daftar bahan menipis — **Teruji**
3. Pesanan dengan beberapa item, pengurangan stok sesuai resep × jumlah porsi, serta larangan memesan menu tanpa resep atau menu nonaktif — **Teruji**
4. Pesanan ditolak apabila stok bahan tidak mencukupi, termasuk perhitungan kebutuhan gabungan antaritem — **Teruji**
5. Menu otomatis berstatus Habis apabila bahan tidak mencukupi untuk satu porsi — **Teruji**
6. Pembatalan pesanan hanya oleh Kasir saat status Baru dan stok dikembalikan — **Teruji**
7. Perhitungan service charge 5%, pajak 10%, dan total pembayaran pada struk — **Teruji**
8. Struk transaksi lama tidak berubah ketika harga jual menu diperbarui — **Teruji**
9. Perhitungan HPP dan margin, laporan penjualan per menu, serta pembatasan hak akses Manajer dan Kasir — **Teruji**
10. Impor CSV, normalisasi satuan, pencocokan nama bahan, penanganan bahan tidak dikenal, dan batas minimum awal 0 — **Teruji**
11. Sinkronisasi Supplier dengan `X-API-Key`, pemetaan satuan dasar, dan fallback harga terakhir — **Teruji**
12. Ukuran Reguler/Large, tambahan harga Large, dan pemakaian resep g/ml × 1,5 untuk Large — **Teruji**
13. Happy Hour 20% untuk minuman pukul 14.00–16.00, dengan service charge dan pajak dihitung setelah diskon — **Teruji**
14. Penyesuaian stok oleh Manajer dengan alasan wajib, stok reservasi terlindungi, dan riwayat penyesuaian — **Teruji**
15. Laporan jumlah pesanan per jam khusus Manajer — **Teruji**
16. Reset password Manajer dan Kasir melalui Mailpit lokal — **Teruji**
17. Pendaftaran akun pelanggan, login, penggantian password, dan logout staf — **Teruji**

## 8. BELUM SELESAI / KETERBATASAN

Reset password hanya tersedia untuk akun web Manajer dan Kasir.

Reset password akun pelanggan dan aplikasi Android/APK tidak termasuk dalam cakupan proyek ini.

## 9. REFERENSI DAN BANTUAN

Referensi dan alat bantu yang digunakan dalam pengembangan website Kedai Kopi Senja:

1. Modul Soal UKK RPL 2026–2027 Varian C (Kafe).
2. Dokumentasi resmi Laravel.
3. ChatGPT digunakan sebagai alat bantu untuk memahami kode, mencari solusi ketika terjadi kesalahan, dan membantu penyusunan dokumentasi. Hasil bantuan disesuaikan kembali dengan kebutuhan dan kondisi proyek.
4. AI Agent digunakan sebagai alat bantu dalam pemeriksaan, penulisan, perbaikan kode program, serta pengujian fitur aplikasi.
5. Gemini digunakan sebagai alat bantu diskusi, mencari referensi, memahami konsep pemrograman, dan mendapatkan alternatif solusi selama pengembangan aplikasi.
