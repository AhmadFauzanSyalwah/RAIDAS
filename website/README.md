## Bagian Web (`se-website`) — Dashboard & Pemantauan Saluran Drainase

Branch se-website berisi aplikasi web utama RAIDAS (Laravel, Vite, dan PostgreSQL) untuk memantau kondisi saluran drainase cerdas di Jl. Bau Massepe, Kota Parepare, hasil kolaborasi dengan Ahmad Fauzan Syalwah pada repositori RAIDAS. Aplikasi ini mengintegrasikan data sensor lapangan, hasil klasifikasi CNN (Sistem Cerdas), sinkronisasi real-time Firebase, serta fitur kontrol perangkat.

### 1. Struktur Antarmuka, Halaman Web, dan Konfigurasi _Boot_

Di sisi `se-website`, pengembangan antarmuka difokuskan pada aplikasi web berbasis **Laravel**, **Vite**, **PostgreSQL**, dan **Firebase** agar seluruh data pemantauan saluran drainase dapat ditampilkan dan dikelola secara jelas:

- **Layout & Halaman Utama**
    - Menyiapkan serta merapikan _layout_ utama `resources/views/layouts/app.blade.php` sebagai kerangka bersama seluruh halaman web.
    - Mengembangkan dan menata `resources/views/beranda.blade.php` untuk menampilkan ringkasan utama sistem: status kondisi saluran, waktu pembaruan terakhir, ketinggian air, nilai serta tegangan sensor kekeruhan (ADC), penumpukan sampah beserta _confidence_ klasifikasi CNN (Sistem Cerdas), kondisi pencahayaan/lampu, hingga tabel riwayat aktivitas.
    - Menyiapkan dan memperbarui `resources/views/masuk.blade.php` sebagai halaman masuk aplikasi.
- **Konfigurasi _Boot_ Aplikasi (`window.RAIDAS`)**
    - Menyusun objek konfigurasi `window.RAIDAS` di _layout_ utama agar skrip sisi klien langsung memiliki data awal yang dibutuhkan: status konfigurasi Firebase, `deviceKey`, `timezone`, nilai `ambang`, `intervalMenit`, `tungguDetik`, stempel waktu pemantauan terakhir (`lastAt`), serta daftar _route_ kontrol perangkat.

### 2. Animasi Transisi & Navigasi

Untuk membuat perpindahan halaman terasa lebih halus dan terarah tanpa memperlambat interaksi lain, ditambahkan dua mekanisme _overlay_ transisi dengan durasi sekitar **500 ms**:

- **Transisi Menu Utama (`nav.rail`)**
    - Menambahkan aset logo `public/images/raidas-logo2.png` untuk ditampilkan pada _overlay loading_ saat berpindah antar menu utama di _sidebar_ (`nav.rail`).
    - Mengatur durasi transisi sekitar **500 ms**, sekaligus menjaga agar klik pada submenu, _submit form_, _refresh_, maupun tautan eksternal/tab baru tetap berjalan normal tanpa terganggu.
- **Transisi Submenu (`.sub-water-loader`)**
    - Menambahkan _overlay_ animasi tetesan air jatuh lengkap dengan efek riak berdurasi sekitar **500 ms** ketika berpindah melalui tautan di submenu (`aside.sub a[href]`), seperti _Kondisi Saluran_, _Pratinjau Visual_, _Visual Terkini_, _Peringatan Dini_, dan submenu lainnya.
    - Menyusun seluruh gaya visual, _layout overlay_, serta _keyframes_ animasinya di `resources/css/raidas.css`, termasuk dukungan `prefers-reduced-motion: reduce` dan pembersihan _overlay_ saat halaman selesai dimuat atau dikembalikan lewat _history_ browser (`pageshow`).

### 3. Kebersihan Antarmuka & Pemindahan Kontrol di Beranda

Beberapa penyesuaian antarmuka dilakukan untuk menghilangkan gangguan visual dan menata ulang akses kontrol agar lebih ergonomis:

- **Penyembunyian Banner Peringatan Firebase**
    - Menyembunyikan _banner_ peringatan _"Koneksi ke Firebase terputus..."_ (`.banner.err`) melalui aturan CSS (`display: none !important;`) serta pengamanan di _layout_ agar tampilan dashboard tetap bersih dan tidak terpotong oleh _banner_ galat koneksi.
- **Pemindahan Kontrol Ganti Tema ke Pojok Kanan Bawah Beranda**
    - Menghapus kontrol ganti tema dari bagian fitur pengguna (`pengaturan.pengguna`) dan menyiapkan penempatannya di pojok kanan bawah halaman Beranda (`resources/views/beranda.blade.php`) agar berdampingan dengan tombol air di area tersebut, lengkap dengan penyimpanan preferensi tema (`light` / `dark`) ke `localStorage` (`raidas-tema`) dan atribut `data-theme`.

### 4. Integrasi Basis Data, _Real-Time_, dan Konektivitas Pengujian Perangkat

Dari sisi data dan lingkungan pengujian, alur kerja diselaraskan agar sesuai dengan kondisi pengembangan dan lapangan:

- **Integrasi PostgreSQL & Firebase**
    - Menghubungkan tampilan web dengan data pemantauan yang tersimpan di basis data PostgreSQL (melalui model `Pemantauan` dan skema `database_raidasSQL/raidas.sql`), berdampingan dengan sinkronisasi data dan kontrol _real-time_ melalui Firebase.
- **Konektivitas & Lingkungan Pengujian**
    - Seluruh pengujian dan koneksi perangkat dilakukan langsung menggunakan jaringan nyata—memanfaatkan _hotspot_ Wi-Fi pribadi dari **POCO X7 Pro** untuk pengujian perangkat, tanpa memakai Wokwi.
    - Setiap perubahan aset CSS/JS dan _view_ dikompilasi dan diverifikasi melalui _build_ aset (`npm run build`), _hard refresh_ browser (`Ctrl + F5`), serta pencatatan riwayat perubahan lewat Git (`git commit -m "..."`).

### 5. Menjalankan (`se-website`)

```bash
git clone [https://github.com/AhmadFauzanSyalwah/RAIDAS.git](https://github.com/AhmadFauzanSyalwah/RAIDAS.git)
cd RAIDAS
git checkout se-website

composer install
npm install
cp .env.example .env
php artisan key:generate
Siapkan:

- Database PostgreSQL raidas menggunakan skema di database_raidasSQL/raidas.sql (dan jalankan migrasi/seeder jika diperlukan).
- Konfigurasi koneksi PostgreSQL dan Firebase di berkas .env.

Jalankan server pengembangan dan build aset:
- npm run build
- php artisan serve

6. Kesimpulan
Pengembangan bagian web (se-website) pada proyek RAIDAS menghasilkan aplikasi pemantauan saluran drainase cerdas berbasis Laravel, Vite, PostgreSQL, dan Firebase yang terintegrasi penuh dengan data sensor lapangan di Jl. Bau Massepe, Kota Parepare serta hasil klasifikasi CNN (Sistem Cerdas). Peningkatan pada struktur layout utama, konfigurasi boot (window.RAIDAS), animasi transisi navigasi 500 ms, serta penyederhanaan elemen antarmuka—seperti penyembunyian banner peringatan Firebase dan pemindahan kontrol tema ke pojok kanan bawah—menjadikan tampilan dashboard lebih bersih, responsif, dan nyaman digunakan. Seluruh fitur tersebut telah melalui proses build aset dan pengujian langsung menggunakan jaringan nyata untuk memastikan keandalan pemantauan maupun kendali perangkat secara real-time.