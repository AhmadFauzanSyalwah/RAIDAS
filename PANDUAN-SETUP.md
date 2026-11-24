# Panduan setup RAIDAS (Laravel + PostgreSQL + Firebase)

## Alur data

```
ESP32-S3  --tulis-->  Firebase Realtime Database  --realtime-->  Browser operator (tampilan langsung)
                              |
                              +--php artisan raidas:sinkron (tiap menit)--> PostgreSQL (riwayat, grafik, peringatan)
Browser operator --Laravel (login)--> Firebase: perintah ambil data, kontrol LED, interval
```

Browser membaca data langsung dari Firebase supaya angka berubah tanpa reload. PostgreSQL menyimpan riwayat permanen. Perintah dari operator selalu lewat Laravel agar hanya operator yang sudah login yang bisa mengirimnya.

## 1. Database di pgAdmin4

1. Di pgAdmin4, klik kanan **Databases > Create > Database**, beri nama `raidas`.
2. Salin `.env.example` menjadi `.env`, lalu isi `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` sesuai PostgreSQL Anda.
3. Pastikan ekstensi `pdo_pgsql` aktif di `php.ini`.

## 2. Jalankan aplikasi

```bash
composer install
php artisan key:generate
php artisan migrate --seed          # membuat 8 tabel (sesuai SE/db_RAIDAS.sql) + daftar perangkat
php artisan storage:link            # agar gambar kamera bisa ditampilkan
php artisan raidas:operator operator "Operator RAIDAS"   # buat akun login, kata sandi diminta interaktif
npm install
npm run build                       # atau: npm run dev
php artisan serve
```

Buka http://localhost:8000 dan masuk dengan nama pengguna yang tadi dibuat.

Di terminal lain, jalankan sinkronisasi Firebase ke PostgreSQL:

```bash
php artisan schedule:work
```

Di server produksi, ganti dengan satu baris cron: `* * * * * cd /path/RAIDAS && php artisan schedule:run`.

## 3. Firebase

1. Buka https://console.firebase.google.com, buat proyek, lalu **Build > Realtime Database > Create database**.
2. Salin isi `firebase/database.rules.json` ke tab **Rules**, lalu ganti `esp32@raidas.local` dengan email akun Firebase Auth yang dipakai ESP32.
3. **Build > Authentication**: aktifkan Email/Password dan buat satu akun untuk ESP32.
4. **Project settings > General > Your apps > Web app**: salin `apiKey`, `authDomain`, `projectId`, `appId` ke `.env`. `FIREBASE_DATABASE_URL` ada di halaman Realtime Database.
5. **Project settings > Service accounts > Generate new private key**: simpan file JSON sebagai `storage/app/firebase-credentials.json`. File ini rahasia dan sudah masuk `.gitignore` lewat folder `storage/app`.
6. Isi `RAIDAS_DEVICE_KEY` (default `raidas-01`) dan pakai kunci yang sama di firmware.

Format data yang harus ditulis ESP32 ada di `IoT/KONTRAK-FIREBASE.md`.

## 4. Yang belum ada di repo ini

- Layanan YOLO (folder `SC`). Aplikasi menerima hasilnya lewat field `yolo` di Firebase. Tanpa itu, kolom sampah menampilkan "Belum dianalisis" dan status hanya dihitung dari air dan kekeruhan.
- Firmware ESP32 (folder `IoT`). Aplikasi sudah siap menerima data sesuai kontrak.

## 5. Ambang status

Batas Aman/Netral/Bahaya ada di `config/raidas.php`. Nilai awalnya dicocokkan dengan contoh di desain dan harus dikalibrasi dengan pengukuran di saluran Jl. Bau Massepe.

## 6. Tes

```bash
php artisan test
```
