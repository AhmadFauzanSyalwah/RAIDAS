# RAIDAS
 
# RAIDAS Mobile

**RAIDAS – Drainase Cerdas**

Aplikasi mobile berbasis Flutter untuk memantau kondisi drainase secara real-time, mengakses data sensor, mengendalikan perangkat, dan menerima notifikasi perubahan kondisi.

## 📱 Tentang RAIDAS

RAIDAS (Real-time Artificial Intelligence Drainage Alert System) merupakan sistem pemantauan drainase cerdas yang mengintegrasikan sensor IoT, pemrosesan data, dan kecerdasan buatan untuk membantu mendeteksi potensi permasalahan pada saluran drainase.

Aplikasi mobile RAIDAS berfungsi sebagai antarmuka pengguna untuk mengakses informasi pemantauan dan kontrol sistem melalui backend Laravel serta Firebase.

## ✨ Fitur

- **Dashboard** — Menampilkan ringkasan kondisi dan informasi pemantauan drainase.
- **Pemantauan Air** — Memantau ketinggian air dan data sensor terkait.
- **Pemantauan Cahaya** — Menampilkan intensitas cahaya dan status lampu serta menyediakan kontrol LED.
- **Visual Terkini** — Mengakses informasi visual hasil pemantauan.
- **Riwayat Pemantauan** — Melihat data hasil pemantauan sebelumnya.
- **Pengaturan Profil** — Mengakses informasi akun dan pengaturan sistem.
- **Pengaturan Interval** — Mengatur interval pemantauan perangkat.
- **Notifikasi Firebase Cloud Messaging** — Menerima notifikasi perubahan kondisi drainase.
- **Light Mode & Dark Mode** — Mendukung tampilan terang dan gelap.

## 🛠️ Teknologi

| Teknologi | Penggunaan |
|---|---|
| Flutter | Pengembangan aplikasi mobile |
| Dart | Bahasa pemrograman |
| Firebase Authentication | Autentikasi pengguna |
| Firebase Realtime Database | Pemantauan data dan komunikasi perangkat |
| Firebase Cloud Messaging | Pengiriman notifikasi |
| Laravel | Backend dan REST API |
| HTTP | Komunikasi aplikasi dengan backend |
| fl_chart | Visualisasi data pemantauan |

## 📂 Struktur Project

```text
lib/
├── config/
│   └── api_server_config.dart
├── pages/
│   ├── dashboard_page.dart
│   ├── air_page.dart
│   ├── cahaya_page.dart
│   ├── visual_terkini_page.dart
│   ├── riwayat_pemantauan_page.dart
│   ├── profile_page.dart
│   └── login_page.dart
├── services/
│   ├── dashboard_service.dart
│   ├── riwayat_service.dart
│   ├── messaging_service.dart
│   └── ...
├── theme/
├── widgets/
└── main.dart
```

## ⚙️ Persyaratan

- Flutter SDK
- Dart SDK
- Android Studio atau Visual Studio Code
- Firebase Project
- Backend Laravel RAIDAS
- Perangkat Android untuk pengujian

## 🚀 Instalasi

### 1. Clone Repository

```bash
git clone https://github.com/AhmadFauzanSyalwah/RAIDAS.git
```

### 2. Masuk ke Folder Project

```bash
cd RAIDAS
```

Pastikan menggunakan branch mobile:

```bash
git checkout se-mobile
```

### 3. Instal Dependencies

```bash
flutter pub get
```

### 4. Konfigurasi Firebase

Siapkan konfigurasi Firebase untuk aplikasi Android sesuai project Firebase RAIDAS.

Pastikan Firebase Authentication, Realtime Database, dan Cloud Messaging telah dikonfigurasi.

### 5. Konfigurasi Backend

API mobile menggunakan konfigurasi server Laravel melalui:

```text
lib/config/api_server_config.dart
```

Sesuaikan alamat IP server dengan lingkungan pengembangan.

### 6. Jalankan Aplikasi

```bash
flutter run
```

## 🔍 Pemeriksaan Kode

Jalankan analisis Flutter:

```bash
flutter analyze
```

Pastikan tidak terdapat masalah analisis sebelum melakukan commit atau push.

## 🔔 Sistem Notifikasi

Aplikasi menggunakan Firebase Cloud Messaging untuk menerima notifikasi perubahan kondisi drainase.

Notifikasi dikirim dari backend Laravel berdasarkan perubahan status kondisi:

- Aman
- Siaga
- Bahaya

Notifikasi ditujukan untuk memberikan informasi kepada pengguna ketika kondisi drainase mengalami perubahan.

## 🔐 Autentikasi

Pengguna melakukan login menggunakan Firebase Authentication.

Token autentikasi Firebase digunakan untuk mengakses endpoint backend yang memerlukan autentikasi.

## 🎨 Antarmuka

RAIDAS Mobile menggunakan pendekatan desain minimalis dengan:

- Navigasi bawah.
- Layout berbasis kartu.
- Tampilan responsif.
- Light Mode dan Dark Mode.
- Visualisasi data pemantauan.

## 📌 Pengembangan

Project ini dikembangkan sebagai bagian dari sistem RAIDAS untuk mendukung pemantauan drainase secara real-time berbasis IoT dan kecerdasan buatan.

## 📄 Lisensi

Lisensi project mengikuti ketentuan pemilik repository.
