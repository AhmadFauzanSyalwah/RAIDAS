# RAIDAS Mobile

**RAIDAS (Drainase Cerdas)** merupakan aplikasi mobile berbasis Flutter yang digunakan untuk memantau kondisi saluran drainase secara real-time, menampilkan data sensor, memvisualisasikan hasil klasifikasi citra, serta menyediakan fitur pemantauan berbasis Augmented Reality (AR).

Aplikasi ini merupakan bagian mobile dari sistem RAIDAS dan terintegrasi dengan Firebase serta backend RAIDAS.

---

## Fitur Aplikasi

### 1. Autentikasi dan Manajemen Pengguna
- Login menggunakan Firebase Authentication.
- Registrasi akun pengguna.
- Verifikasi email untuk pengguna Warga.
- Pembagian hak akses Admin dan Warga.
- Admin memiliki akses terhadap fitur operasional tertentu.
- Warga dapat menggunakan fitur pemantauan tanpa hak pengambilan gambar.

### 2. Dashboard Monitoring
- Menampilkan kondisi terkini sistem drainase.
- Menampilkan informasi status kondisi drainase.
- Monitoring data sensor.
- Informasi pembaruan data.
- Grafik pemantauan.
- Ringkasan hasil klasifikasi CNN.
- Riwayat pemantauan.

### 3. Monitoring Air
- Menampilkan data ketinggian air.
- Visualisasi data pemantauan.
- Grafik perubahan data sensor.
- Informasi pembacaan sensor.

### 4. Monitoring Pencahayaan
- Monitoring kondisi pencahayaan.
- Kontrol lampu secara manual.
- Informasi status pencahayaan.

### 5. Visual Terkini dan Klasifikasi CNN
- Menampilkan gambar terbaru dari sistem RAIDAS.
- Menampilkan hasil klasifikasi citra.
- Menampilkan informasi tingkat risiko dan confidence.
- Warga dapat melihat gambar dan hasil klasifikasi.
- Admin memiliki akses untuk meminta pengambilan gambar baru.

### 6. Augmented Reality (AR)
- Pemindaian marker RAIDAS.
- Menampilkan informasi kondisi drainase melalui AR.
- Visualisasi informasi kondisi saluran.
- Menggunakan marker sebagai dasar pengenalan objek.

### 7. Riwayat Pemantauan
- Menampilkan data pemantauan sebelumnya.
- Membantu pengguna melihat perkembangan kondisi drainase.

### 8. Notifikasi
- Mendukung Firebase Cloud Messaging.
- Integrasi registrasi token perangkat dengan backend RAIDAS.

---

## Hak Akses Pengguna

| Fitur | Admin | Warga |
|---|---|---|
| Dashboard | ✓ | ✓ |
| Monitoring Air | ✓ | ✓ |
| Monitoring Cahaya | ✓ | ✓ |
| Visual Terkini | ✓ | ✓ |
| Melihat hasil CNN | ✓ | ✓ |
| Meminta pengambilan gambar | ✓ | — |
| Augmented Reality | ✓ | ✓ |
| Riwayat Pemantauan | ✓ | ✓ |
| Profil Pengguna | ✓ | ✓ |

Hak akses ditentukan oleh mekanisme role aplikasi. Registrasi pengguna baru ditujukan untuk akun Warga, sedangkan hak Admin diberikan melalui konfigurasi administrator.

---

## Teknologi

- **Flutter** — Framework pengembangan aplikasi mobile.
- **Dart** — Bahasa pemrograman.
- **Firebase Authentication** — Autentikasi pengguna.
- **Firebase Realtime Database** — Pertukaran data monitoring.
- **Firebase Cloud Messaging** — Infrastruktur notifikasi.
- **HTTP API** — Komunikasi dengan backend RAIDAS.
- **ARCore** — Teknologi Augmented Reality pada perangkat Android yang kompatibel.
- **fl_chart** — Visualisasi grafik.
- **Shared Preferences** — Penyimpanan preferensi lokal.
- **Google Fonts** — Tipografi aplikasi.

---

## Arsitektur Integrasi

Aplikasi RAIDAS Mobile terhubung dengan komponen sistem berikut:

- Firebase Authentication untuk autentikasi.
- Firebase Realtime Database untuk data monitoring.
- Backend RAIDAS untuk layanan API.
- Firebase Cloud Messaging untuk dukungan notifikasi.
- Sistem klasifikasi CNN RAIDAS untuk hasil analisis citra.

Aplikasi mobile berfungsi sebagai antarmuka monitoring dan kontrol pengguna terhadap layanan RAIDAS yang tersedia.

---

## Persyaratan Pengembangan

- Flutter SDK.
- Dart SDK yang kompatibel dengan proyek.
- Android Studio.
- Android SDK.
- Perangkat Android atau emulator.
- Konfigurasi Firebase untuk proyek RAIDAS.

---

## Instalasi

### 1. Clone Repository

```bash
git clone https://github.com/AhmadFauzanSyalwah/RAIDAS.git
```

### 2. Masuk ke Folder Mobile

```bash
cd RAIDAS/mobile
```

### 3. Install Dependencies

```bash
flutter pub get
```

### 4. Konfigurasi Firebase

Pastikan konfigurasi Firebase untuk aplikasi tersedia dan sesuai dengan proyek RAIDAS.

Konfigurasi Firebase dapat menggunakan file konfigurasi FlutterFire yang telah disiapkan untuk aplikasi.

Jangan memasukkan private key, service account, token rahasia, atau kredensial sensitif ke repository publik.

### 5. Jalankan Analisis

```bash
flutter analyze
```

### 6. Jalankan Aplikasi

```bash
flutter run
```

---

## Build Android

Untuk membuat APK release:

```bash
flutter build apk --release
```

APK hasil build tersedia pada:

```text
build/app/outputs/flutter-apk/app-release.apk
```

Untuk membuat App Bundle:

```bash
flutter build appbundle --release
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
│   ├── ...
│   └── main.dart
├── packages/
├── test/
├── pubspec.yaml
├── analysis_options.yaml
└── README.md
```

Keterangan:

- `android/` — Konfigurasi dan proyek native Android.
- `assets/` — Aset gambar dan kebutuhan visual aplikasi.
- `assets/ar/` — Aset pendukung Augmented Reality.
- `lib/pages/` — Halaman dan antarmuka aplikasi.
- `lib/services/` — Layanan komunikasi dan integrasi sistem.
- `lib/widgets/` — Komponen UI yang digunakan kembali.
- `packages/` — Paket pendukung lokal.
- `test/` — Pengujian aplikasi.
- `pubspec.yaml` — Konfigurasi proyek dan dependencies.

---

## Pemeriksaan Kualitas

Sebelum melakukan commit atau push perubahan, jalankan:

```bash
flutter analyze
```

Pastikan hasil analisis menunjukkan:

```text
No issues found!
```

---

## Pengembangan

RAIDAS Mobile dikembangkan menggunakan Flutter dengan pendekatan integrasi layanan Firebase dan backend RAIDAS.

Pengembangan fitur dilakukan dengan mempertahankan kompatibilitas terhadap sistem monitoring yang telah berjalan serta menjaga pemisahan hak akses Admin dan Warga.

---

## Repository

GitHub:

https://github.com/AhmadFauzanSyalwah/RAIDAS

---

## Lisensi

Informasi lisensi mengikuti ketentuan yang ditetapkan pada repository utama RAIDAS.
