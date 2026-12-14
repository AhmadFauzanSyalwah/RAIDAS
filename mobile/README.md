# RAIDAS Mobile

**RAIDAS (Drainase Cerdas)** adalah aplikasi mobile berbasis Flutter yang dikembangkan untuk membantu masyarakat memantau kondisi saluran drainase secara real-time. Aplikasi menyediakan informasi kondisi drainase, pemantauan sensor, visualisasi hasil klasifikasi citra berbasis Convolutional Neural Network (CNN), notifikasi, serta pemantauan berbasis Augmented Reality (AR).

RAIDAS Mobile merupakan bagian dari ekosistem RAIDAS yang terintegrasi dengan Firebase, backend Laravel, layanan CNN, Python Notification Service, dan sistem IoT.

---

## Fitur Aplikasi

### 1. Autentikasi Pengguna

- Registrasi akun Warga.
- Login menggunakan Firebase Authentication.
- Verifikasi email pengguna.
- Pengelolaan sesi autentikasi.
- Profil pengguna.
- Akses aplikasi untuk pengguna umum atau Warga.

Aplikasi mobile difokuskan pada kebutuhan pemantauan masyarakat. Pengelolaan dan administrasi sistem dipusatkan pada website RAIDAS.

### 2. Dashboard Monitoring

- Menampilkan kondisi terkini saluran drainase.
- Menampilkan status kondisi drainase.
- Informasi ketinggian air dan sensor.
- Informasi pembaruan data pemantauan.
- Grafik pemantauan.
- Ringkasan hasil klasifikasi CNN.
- Riwayat pemantauan.

Dashboard mengintegrasikan data dari layanan backend dan Firebase sesuai sumber data masing-masing.

### 3. Monitoring Ketinggian Air

- Menampilkan informasi ketinggian air.
- Visualisasi data sensor.
- Grafik perubahan ketinggian air.
- Informasi kondisi pemantauan.

Fitur ini membantu pengguna mengetahui perubahan kondisi air pada saluran drainase.

### 4. Monitoring Pencahayaan

- Menampilkan informasi kondisi pencahayaan.
- Monitoring status lampu.
- Kontrol lampu secara manual.
- Informasi status pencahayaan perangkat.

### 5. Visual Terkini dan Klasifikasi CNN

- Menampilkan gambar terbaru saluran drainase.
- Menampilkan hasil klasifikasi citra.
- Menampilkan informasi kelas hasil prediksi.
- Menampilkan tingkat risiko dan confidence.
- Mengakses gambar hasil pemantauan melalui layanan CNN.

Hasil klasifikasi citra digunakan untuk membantu memberikan informasi visual mengenai kondisi saluran drainase.

### 6. Augmented Reality (AR)

- Pemindaian marker RAIDAS.
- Pengenalan marker menggunakan teknologi image tracking.
- Menampilkan informasi kondisi drainase pada tampilan AR.
- Menampilkan informasi ketinggian air.
- Menampilkan informasi kekeruhan.

Fitur AR dirancang untuk memberikan visualisasi informasi pemantauan melalui marker RAIDAS.

### 7. Riwayat Pemantauan

- Menampilkan data pemantauan sebelumnya.
- Membantu pengguna melihat perkembangan kondisi drainase.
- Menampilkan informasi historis pemantauan yang tersedia dari backend.

### 8. Notifikasi

- Integrasi Firebase Cloud Messaging (FCM).
- Pemrosesan dan pengiriman notifikasi melalui Python Notification Service.
- Integrasi Firebase Admin SDK untuk komunikasi layanan Python dengan Firebase.
- Pemberitahuan perubahan kondisi dan hasil pemantauan RAIDAS.
- Dukungan push notification ketika aplikasi berada di latar belakang, sesuai konfigurasi FCM dan Android.

Python Notification Service bertugas memproses pemicu notifikasi dan mengirim pesan melalui FCM ke perangkat pengguna yang terdaftar.

---

## Hak Akses

RAIDAS Mobile difokuskan untuk pengguna Warga.

| Fitur | Warga |
|---|---|
| Registrasi dan Login | ✓ |
| Dashboard Monitoring | ✓ |
| Monitoring Air | ✓ |
| Monitoring Pencahayaan | ✓ |
| Visual Terkini | ✓ |
| Melihat Hasil CNN | ✓ |
| Augmented Reality | ✓ |
| Riwayat Pemantauan | ✓ |
| Profil Pengguna | ✓ |

Pengelolaan administrasi dan operasional Admin dilakukan melalui website RAIDAS.

---

## Teknologi

| Teknologi | Kegunaan |
|---|---|
| Flutter | Framework pengembangan aplikasi mobile |
| Dart | Bahasa pemrograman |
| Firebase Authentication | Autentikasi pengguna |
| Firebase Realtime Database | Data monitoring dan komunikasi perangkat |
| Firebase Cloud Messaging | Infrastruktur push notification |
| Firebase Admin SDK | Integrasi layanan backend Python dengan Firebase |
| Python | Pemrosesan dan pengiriman notifikasi |
| Laravel | Backend API dan pengelolaan layanan RAIDAS |
| FastAPI | Layanan backend CNN |
| PostgreSQL | Penyimpanan data backend |
| ARCore | Teknologi AR pada perangkat Android kompatibel |
| fl_chart | Visualisasi grafik |
| Shared Preferences | Penyimpanan preferensi lokal |
| Google Fonts | Tipografi aplikasi |
| HTTP | Komunikasi API |

---

## Arsitektur Sistem

RAIDAS Mobile merupakan bagian dari sistem terintegrasi yang terdiri dari:

- **Mobile Application:** Antarmuka monitoring untuk pengguna Warga.
- **Firebase Authentication:** Autentikasi dan identitas pengguna.
- **Firebase Realtime Database:** Pertukaran data monitoring dengan sistem RAIDAS.
- **Laravel Backend:** API dan pengelolaan layanan sistem.
- **Python Notification Service:** Pemrosesan pemicu dan pengiriman notifikasi melalui Firebase Admin SDK.
- **Firebase Cloud Messaging:** Infrastruktur pengiriman push notification ke perangkat.
- **CNN Service:** Pemrosesan dan klasifikasi citra saluran drainase.
- **PostgreSQL:** Penyimpanan data hasil pemantauan dan prediksi.
- **IoT Device:** Perangkat sensor dan kamera yang melakukan pemantauan drainase.

### Alur Monitoring

```text
RAIDAS IoT
    |
    v
Firebase Realtime Database
    |
    +--------------------> RAIDAS Mobile
    |
    +--------------------> Backend / CNN
                                  |
                                  v
                             PostgreSQL
                                  |
                                  v
                             Laravel API
                                  |
                                  v
                             RAIDAS Mobile
```

### Alur Notifikasi

```text
Perubahan Kondisi / Event RAIDAS
                |
                v
     Python Notification Service
                |
                v
        Firebase Admin SDK
                |
                v
     Firebase Cloud Messaging
                |
                v
       Perangkat RAIDAS Mobile
             (Warga)
```

Python Notification Service berperan sebagai pemroses dan pengirim notifikasi. FCM menjadi infrastruktur yang mendistribusikan pesan push ke perangkat mobile yang telah terdaftar.

---

## Persyaratan Pengembangan

Perangkat pengembangan yang dibutuhkan:

- Flutter SDK.
- Dart SDK.
- Android Studio.
- Android SDK.
- Git.
- Perangkat Android atau emulator.
- Konfigurasi Firebase aplikasi RAIDAS.
- Akses backend RAIDAS untuk pengujian integrasi.

Versi Flutter dan Dart mengikuti batas kompatibilitas yang ditetapkan pada `pubspec.yaml`.

---

## Instalasi

### 1. Clone Repository

```bash
git clone https://github.com/AhmadFauzanSyalwah/RAIDAS.git
```

### 2. Masuk ke Direktori Mobile

```bash
cd RAIDAS/mobile
```

### 3. Install Dependencies

```bash
flutter pub get
```

### 4. Konfigurasi Firebase

Pastikan konfigurasi Firebase aplikasi telah disiapkan sesuai environment pengembangan.

Konfigurasi dapat menggunakan FlutterFire serta file konfigurasi Android yang sesuai.

Jangan menyimpan service account, private key, token autentikasi, atau kredensial sensitif di repository publik.

### 5. Konfigurasi Backend

Pastikan alamat API backend sesuai dengan jaringan tempat aplikasi dijalankan.

Untuk pengembangan jaringan lokal, gunakan alamat IP LAN komputer server, bukan `localhost` pada konfigurasi yang akan diakses oleh perangkat Android.

Pastikan layanan Laravel, Firebase, Python Notification Service, dan CNN dapat dijangkau sesuai kebutuhan sistem.

### 6. Jalankan Analisis

```bash
flutter analyze
```

### 7. Jalankan Aplikasi

```bash
flutter run
```

---

## Konfigurasi Jaringan Lokal

Pada pengembangan lokal, aplikasi mobile dan layanan backend harus berada pada jaringan yang dapat saling menjangkau.

Contoh layanan RAIDAS:

| Layanan | Port |
|---|---:|
| Laravel API | 8080 |
| CNN FastAPI | 8001 |
| PostgreSQL | 5432 |

Port tersebut merupakan contoh konfigurasi environment pengembangan RAIDAS dan dapat berbeda sesuai deployment.

### CNN Image Service

Layanan CNN menyediakan gambar hasil pemantauan melalui endpoint static files:

```text
/uploads/{nama_file}
```

Contoh alamat pada jaringan lokal:

```text
http://IP_SERVER:8001/uploads/nama_gambar.jpg
```

Pastikan:

- CNN service berjalan.
- Port CNN dapat diakses dari perangkat Android.
- URL gambar menggunakan alamat server yang dapat dijangkau perangkat.
- Firewall mengizinkan koneksi yang diperlukan.
- File gambar tersedia pada direktori upload CNN.

---

## Build Android

### Build APK Release

```bash
flutter build apk --release
```

Lokasi hasil build:

```text
build/app/outputs/flutter-apk/app-release.apk
```

### Build Android App Bundle

```bash
flutter build appbundle --release
```

Lokasi hasil build:

```text
build/app/outputs/bundle/release/app-release.aab
```

---

## Struktur Direktori

```text
mobile/
├── android/
├── assets/
│   ├── ar/
│   └── ...
├── lib/
│   ├── pages/
│   ├── services/
│   ├── widgets/
│   ├── theme/
│   └── main.dart
├── packages/
├── test/
├── pubspec.yaml
├── analysis_options.yaml
└── README.md
```

### Keterangan

| Direktori/File | Fungsi |
|---|---|
| `android/` | Konfigurasi native Android |
| `assets/` | Aset visual aplikasi |
| `assets/ar/` | Aset pendukung Augmented Reality |
| `lib/pages/` | Halaman aplikasi |
| `lib/services/` | Integrasi API dan layanan |
| `lib/widgets/` | Komponen UI yang dapat digunakan kembali |
| `lib/theme/` | Tema dan sistem desain |
| `packages/` | Paket lokal dan dependensi pendukung |
| `test/` | Pengujian aplikasi |
| `pubspec.yaml` | Konfigurasi Flutter dan dependencies |
| `analysis_options.yaml` | Aturan analisis kode Dart |

---

## Pemeriksaan Kualitas

Sebelum melakukan commit atau push, jalankan:

```bash
flutter analyze
```

Pastikan hasil analisis:

```text
No issues found!
```

Untuk pemeriksaan pengujian:

```bash
flutter test
```

Build release dapat diverifikasi dengan:

```bash
flutter build apk --release
```

---

## Pengembangan

RAIDAS Mobile dikembangkan menggunakan Flutter dengan pendekatan modular melalui halaman aplikasi, service, widget, dan sistem desain.

Prinsip pengembangan:

- Mempertahankan fitur yang telah berjalan.
- Memisahkan UI dan integrasi layanan.
- Menjaga kompatibilitas dengan backend RAIDAS.
- Memusatkan pengelolaan Admin pada website.
- Menjaga keamanan konfigurasi dan kredensial.
- Memastikan analisis Flutter berjalan tanpa issue sebelum perubahan diintegrasikan.

---

## Repository

GitHub:

[https://github.com/AhmadFauzanSyalwah/RAIDAS](https://github.com/AhmadFauzanSyalwah/RAIDAS)

---

## Lisensi

Informasi lisensi mengikuti ketentuan yang ditetapkan pada repository utama RAIDAS.
