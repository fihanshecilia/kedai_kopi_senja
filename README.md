1. RINGKASAN: Kedai Kopi Senja merupakan website yang dibuat untuk membantu pengelolaan toko Kak Rani. Sistem ini digunakan oleh manajer dan kasir. Website ini membantu manajer mengelola data bahan, menu, resep, stok, dan laporan. Kasir dapat membuat pesanan, memilih metode pembayaran, serta memperbarui status pesanan. Website ini dibuat menggunakan Laravel dan MySQL dengan tampilan berbasis web.

2. TEKNOLOGI: Teknologi yang digunakan dalam pembuatan website Kedai Kopi Senja adalah:
- PHP 8.3 sebagai bahasa pemrograman backend.
- Laravel 13 sebagai framework.
- HTML untuk struktur halaman web.
- CSS untuk mengatur tampilan halaman.
- Bootstrap 5 untuk komponen dan tata letak tampilan.
- Bootstrap Icons untuk ikon pada tampilan.
- JavaScript untuk interaksi halaman.
- MySQL sebagai database.
- Vite dan NPM untuk pengelolaan aset frontend.

3. CARA MENJALANKAN SERVER:
Pastikan perangkat sudah memiliki aplikasi dan kebutuhan berikut:
- Laragon.
- PHP versi 8.3 atau lebih baru.
- Composer.
- Node.js dan NPM.
- MySQL.
Langkah-langkah menjalankan aplikasi:
1. Clone atau salin repository proyek ke dalam folder kerja.
2. Buka terminal pada folder proyek.
3. Jalankan perintah berikut untuk memasang kebutuhan Laravel: composer install
4. Install kebutuhan frontend dengan perintah: npm install
5. Buat file `.env` dari `.env.example` dengan mengetik perintah berikut di terminal: copy .env.example .env
File `.env` digunakan untuk menyimpan konfigurasi aplikasi, seperti nama aplikasi dan koneksi database. File `.env.example` merupakan contoh konfigurasi yang disediakan dalam proyek.
6. Buat application key dengan perintah: php artisan key:generate
Perintah tersebut digunakan untuk membuat kunci keamanan aplikasi Laravel dan menyimpannya pada bagian `APP_KEY` di file `.env`.
7. Buat database MySQL dengan nama `db_kedai_kopi_senja`.
8. Sesuaikan pengaturan database pada file `.env` dengan konfigurasi MySQL pada perangkat:
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=db_kedai_kopi_senja
DB_USERNAME=root
DB_PASSWORD=
Sesuaikan `DB_PORT`, `DB_USERNAME`, dan `DB_PASSWORD` dengan konfigurasi MySQL yang digunakan.
9. Jalankan migrasi database melalui terminal: php artisan migrate
Perintah ini digunakan untuk membuat tabel-tabel yang dibutuhkan oleh aplikasi berdasarkan file migration.
10. Jalankan seeder dengan perintah: php artisan db:seed
Seeder digunakan untuk membuat data awal yang dibutuhkan aplikasi, termasuk akun manajer dan kasir untuk pengujian.
11. Lakukan impor data awal CSV yang tersedia pada folder `storage/app/csv/Data_Awal/`, yang terdiri dari:
    - `bahan.csv`
    - `menu.csv`
    - `resep.csv`
    Langkah mengimpor data:
    1. Jalankan aplikasi.
    2. Login menggunakan akun manajer.
    3. Buka halaman impor CSV.
    4. Impor file bahan terlebih dahulu.
    5. Impor file menu.
    6. Impor file resep.
    7. Periksa hasil impor dan peringatan yang ditampilkan sistem.
    Kode bahan, menu, dan resep dibuat otomatis oleh sistem. Template bahan/menu tidak memerlukan kolom kode; template resep menggunakan nama menu, nama bahan, takaran, dan satuan.
    8. Kolom dikenali berdasarkan nama, jadi urutannya boleh berbeda. Unduh template untuk memastikan nama kolom; beberapa nama umum seperti `Nama`, `Harga`, `Stock`, dan `Unit` juga dikenali.
12. Atur konfigurasi layanan supplier pada file `.env` jika fitur sinkronisasi harga supplier digunakan:
SUPPLIER_PRICE_ENDPOINT=alamat_endpoint_supplier
SUPPLIER_API_KEY=api_key_supplier
Ganti nilai tersebut sesuai alamat layanan dan API key supplier yang digunakan. Jika layanan supplier tidak dapat diakses atau API key tidak valid, sistem tetap menggunakan harga terakhir yang tersimpan.
13. Jalankan server Laravel dengan perintah: php artisan serve
14. Buka terminal baru pada folder proyek, kemudian jalankan: npm run dev
15. Buka alamat website yang muncul pada terminal melalui browser untuk menggunakan aplikasi.
Jika ingin menyiapkan aset frontend untuk penggunaan tanpa mode development, jalankan: npm run build

4. AKUN PENGUJIAN: Aplikasi menyediakan dua jenis akun untuk pengujian, yaitu:
- Manajer: digunakan untuk mengelola data bahan, menu, resep, stok, laporan, dan fitur manajer lainnya.
- Kasir: digunakan untuk membuat pesanan, memilih metode pembayaran, dan mengelola status pesanan.
Akun pengujian dibuat melalui seeder yang tersedia pada proyek. Username dan password dapat dilihat pada file `database/seeders/UserSeeder.php`.

5. LETAK BERKAS:
Beberapa folder dan file penting dalam proyek Kedai Kopi Senja:
| Lokasi | Keterangan |
| `app/Models/` | Menyimpan model yang berhubungan dengan database. |
| `app/Http/Controllers/` | Mengatur proses dan permintaan pengguna. |
| `app/Services/` | Menyimpan proses utama aplikasi. |
| `routes/web.php` | Mengatur alamat halaman website. |
| `database/migrations/` | Menyimpan struktur tabel database. |
| `database/seeders/` | Menyimpan proses pembuatan data awal. |
| `resources/views/` | Menyimpan tampilan halaman website. |
| `public/` | Menyimpan aset yang dapat diakses melalui website. |
| `storage/app/csv/Data_Awal/` | Menyimpan file CSV data awal. |
| `config/services.php` | Menyimpan konfigurasi layanan supplier. |
| `tests/` | Menyimpan file pengujian aplikasi. |

6. KEPUTUSAN SAYA:
Beberapa keputusan dalam pengembangan aplikasi Kedai Kopi Senja yang tidak dijelaskan secara terperinci dalam kebutuhan sistem adalah sebagai berikut:
1. Tampilan website dibuat menggunakan Bootstrap agar halaman lebih mudah digunakan dan memiliki tampilan yang konsisten.
2. Satuan dasar bahan menggunakan gram, mililiter, dan pcs sesuai jenis bahan.
3. Data awal bahan, menu, dan resep dimasukkan melalui file CSV yang telah disediakan.
4. Data akun pengujian dibuat menggunakan seeder dan dipisahkan dari proses impor data CSV.
5. Jika terdapat perbedaan penulisan nama bahan pada data CSV, sistem melakukan penyesuaian berdasarkan aturan yang telah ditentukan.
6. Data bahan yang tidak dapat dikenali akan ditangani sesuai aturan proses impor dan ditampilkan sebagai peringatan.
7. Stok minimum awal ditetapkan sebesar 0 jika tidak terdapat nilai yang ditentukan.
8. Jika layanan supplier tidak dapat diakses atau API key tidak valid, sistem menggunakan harga terakhir yang tersimpan di database.

## 7. LEMBAR SELF-CHECK

Berikut merupakan hasil pemeriksaan fitur pada aplikasi Kedai Kopi Senja:
| No. | Fitur yang Diperiksa | Status |
| 1 | CRUD bahan, menu, dan resep | Teruji |
| 2 | Pencatatan stok masuk, pengaturan batas minimum per bahan, dan daftar bahan menipis | Teruji |
| 3 | Pesanan dengan beberapa item, pengurangan stok sesuai resep × jumlah porsi, serta larangan memesan menu tanpa resep atau menu nonaktif | Teruji |
| 4 | Pesanan ditolak apabila stok bahan tidak mencukupi, termasuk perhitungan kebutuhan gabungan antaritem | Teruji |
| 5 | Menu otomatis berstatus Habis apabila bahan tidak mencukupi untuk satu porsi | Teruji |
| 6 | Pembatalan pesanan hanya oleh Kasir saat status Baru dan stok dikembalikan | Teruji |
| 7 | Perhitungan service charge 5%, pajak 10%, dan total pembayaran pada struk | Teruji |
| 8 | Struk transaksi lama tidak berubah ketika harga jual menu diperbarui | Teruji |
| 9 | Perhitungan HPP dan margin, laporan penjualan per menu, serta pembatasan hak akses Manajer dan Kasir | Teruji |
| 10 | Impor CSV, normalisasi satuan, pencocokan nama bahan, penanganan bahan tidak dikenal, dan batas minimum awal 0 | Teruji |
| 11 | Sinkronisasi harga Supplier dan penggunaan harga terakhir apabila layanan tidak dapat diakses | Teruji |
| 12 | Pendaftaran akun pelanggan, login, penggantian password, reset password oleh Kasir, dan logout | Belum sepenuhnya |

8. BELUM SELESAI / KETERBATASAN
fitur utama website Kedai Kopi Senja telah selesai dikembangkan dan diuji, fitur reset pelanggan tidak selesai.

9. REFERENSI DAN BANTUAN
Referensi yang digunakan dalam pengembangan website Kedai Kopi Senja:
1. Modul Soal UKK RPL 2026–2027 Varian C (Kafe).
2. Dokumentasi Laravel.
3. ChatGPT digunakan sebagai alat bantu untuk memahami kode, mencari solusi ketika terjadi kesalahan, dan membantu penyusunan dokumentasi. Hasil bantuan disesuaikan kembali dengan kebutuhan dan kondisi proyek.
4. AI Agent sebagai alat bantu dalam pemeriksaan, penulisan, perbaikan kode program, serta pengujian fitur aplikasi.
5. Gemini digunakan sebagai alat bantu diskusi, mencari referensi, memahami konsep pemrograman, dan mendapatkan alternatif solusi selama pengembangan aplikasi.