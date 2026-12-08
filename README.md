 <div align="center">

  <img src="docs/images/logo-raidas.svg" alt="RAIDAS Logo" width="150"/>

  **Drainase Cerdas/Real-time Artificial Intelligence Drainage Alert Syste**

  Sistem Pemantauan Kondisi Saluran Drainase Berbasis Internet of Things dan Artificial Intelligence.

  <p>
    <img src="https://img.shields.io/badge/Project-RAIDAS-01017D?style=for-the-badge" alt="Project RAIDAS"/>
    <img src="https://img.shields.io/badge/IoT-ESP32--S3-blue?style=for-the-badge" alt="ESP32"/>
    <img src="https://img.shields.io/badge/AI-CNN-green?style=for-the-badge" alt="CNN"/>
    <img src="https://img.shields.io/badge/Deployment-Docker-2496ED?style=for-the-badge&logo=docker&logoColor=white" alt="Docker"/>
  </p>

  <p>
    <a href="#tentang-raidas">Tentang</a> •
    <a href="#fitur-utama">Fitur</a> •
    <a href="#arsitektur-sistem">Arsitektur</a> •
    <a href="#teknologi">Teknologi</a> •
    <a href="#instalasi">Instalasi</a>
  </p>

</div>

---

## Tentang RAIDAS

**RAIDAS (Real-time Artificial Intelligence Drainage Alert System)** merupakan sistem pemantauan saluran drainase yang mengintegrasikan teknologi Internet of Things (IoT), Artificial Intelligence (AI), dan aplikasi berbasis web serta mobile.

RAIDAS dirancang untuk membantu memantau kondisi saluran drainase melalui pengukuran parameter lingkungan dan analisis citra. Sistem mengumpulkan data sensor secara berkala, mengirimkan data ke server, dan mengolah gambar menggunakan model Convolutional Neural Network (CNN) untuk mengidentifikasi kondisi penumpukan sampah.

Informasi hasil pemantauan ditampilkan melalui dashboard sehingga operator dapat mengetahui kondisi saluran drainase dan melakukan pemantauan secara lebih terstruktur.

### Tujuan Proyek

- Memantau ketinggian air pada saluran drainase.
- Mengukur tingkat kekeruhan air.
- Memantau intensitas cahaya di sekitar saluran drainase.
- Mengidentifikasi kondisi penumpukan sampah melalui klasifikasi citra berbasis CNN.
- Menyediakan informasi pemantauan melalui aplikasi web dan mobile.
- Membantu operator memperoleh informasi kondisi drainase untuk mendukung pengambilan keputusan.

## Fitur Utama

### 1. Monitoring IoT

- Pembacaan ketinggian air menggunakan sensor ultrasonik.
- Pengukuran kekeruhan air menggunakan sensor turbidity.
- Pengukuran intensitas cahaya menggunakan sensor BH1750.
- Pengendalian lampu secara otomatis dan manual.
- Pengiriman data sensor ke Firebase Realtime Database.
- Pembacaan sensor secara berkala.

### 2. Monitoring Kamera dan Artificial Intelligence

- Pengambilan gambar menggunakan ESP32-S3-CAM.
- Pengaturan interval pengambilan gambar.
- Pengiriman gambar ke backend untuk diproses.
- Klasifikasi gambar menggunakan model CNN.
- Kategori klasifikasi: `AMAN` dan `BERISIKO`.
- Penyimpanan gambar dan hasil klasifikasi pada backend.

### 3. Aplikasi Web

- Dashboard pemantauan kondisi drainase.
- Visualisasi data sensor.
- Riwayat pemantauan.
- Informasi hasil klasifikasi gambar.
- Pengaturan interval pengambilan gambar.
- Pengendalian lampu.
- Pengelolaan informasi perangkat.

### 4. Aplikasi Mobile

- Akses informasi pemantauan melalui perangkat mobile.
- Melihat kondisi sensor.
- Melihat hasil klasifikasi gambar.
- Mendukung akses informasi kondisi drainase.

### 5. Sistem Backend

- Integrasi data sensor dari Firebase.
- Penyimpanan riwayat pemantauan menggunakan PostgreSQL.
- Layanan pemrosesan gambar dan klasifikasi CNN.
- Integrasi komunikasi antara perangkat IoT, backend, dan aplikasi.

## Arsitektur Sistem

RAIDAS menggunakan beberapa komponen yang saling terintegrasi.

```mermaid
flowchart TD
    A["ESP32-S3 dan Sensor"] --> B["Firebase Realtime Database"]
    A --> C["ESP32-S3-CAM"]
    C --> D["IoT Backend"]
    D --> E["CNN Backend"]
    E --> F["PostgreSQL"]
    B --> G["Laravel Website Backend"]
    F --> G
    G --> H["Web Dashboard"]
    G --> I["Mobile Application"]
```

### Alur Kerja Sistem

1. ESP32 membaca data dari sensor secara berkala.
2. Data sensor dikirimkan ke Firebase Realtime Database.
3. Laravel mengambil data Firebase dan menyinkronkannya ke PostgreSQL.
4. Kamera ESP32-S3-CAM mengambil gambar sesuai interval yang ditentukan.
5. IoT Backend mengelola permintaan pengambilan gambar dari kamera.
6. CNN Backend memproses gambar menggunakan model klasifikasi.
7. Gambar dan hasil klasifikasi disimpan pada backend.
8. Aplikasi web dan mobile menampilkan informasi pemantauan.

## Teknologi

| Komponen | Teknologi |
|---|---|
| Microcontroller | ESP32-S3 |
| Kamera | ESP32-S3-CAM |
| Sensor cahaya | BH1750 |
| Sensor ketinggian air | AJ-SR04M |
| Sensor kekeruhan | Turbidity Sensor |
| Firmware | Arduino Framework / C++ |
| Database Realtime | Firebase Realtime Database |
| Database Relasional | PostgreSQL |
| Backend Website | Laravel / PHP |
| Backend IoT | Python / FastAPI |
| Artificial Intelligence | TensorFlow / Keras |
| Model CNN | MobileNetV2 |
| Frontend Web | Laravel Blade / Vite |
| Containerization | Docker |
| Version Control | Git / GitHub |

## Struktur Repository

Repository ini mengintegrasikan beberapa bagian pengembangan RAIDAS, antara lain:

```text
RAIDAS/
│
├── docs/
│   └── images/
│       └── logo-raidas.svg
│
├── website/
│   ├── app/
│   ├── config/
│   ├── database/
│   ├── resources/
│   ├── routes/
│   ├── Dockerfile
│   └── ...
│
├── app/
│   └── ...
│
├── storage/
│   └── images/
│
├── docker-compose.yml
├── README.md
└── ...
```

*Catatan: Struktur di atas merupakan gambaran direktori utama. Komponen lainnya mengikuti struktur aktual masing-masing modul di repository.*

## Instalasi

### Persyaratan

Pastikan perangkat pengembangan sudah memiliki:

- Git
- Docker Desktop
- Docker Compose
- Visual Studio Code (opsional)

### 1. Clone Repository

```bash
git clone https://github.com/AhmadFauzanSyalwah/RAIDAS.git
```

Masuk ke direktori proyek:

```bash
cd RAIDAS
```

### 2. Konfigurasi Environment

Buat dan sesuaikan file `.env` berdasarkan konfigurasi environment yang dibutuhkan oleh `docker-compose.yml`.

Pastikan konfigurasi berikut tersedia dan menggunakan nilai yang sesuai dengan lingkungan masing-masing:

- PostgreSQL database.
- Kredensial Firebase.
- Konfigurasi backend IoT.
- Konfigurasi backend CNN.
- URL layanan internal dan publik.

**Penting:** Jangan mengunggah file `.env`, service account Firebase, private key, atau kredensial rahasia ke repository GitHub.

### 3. Jalankan Docker

Build dan jalankan seluruh layanan:

```bash
docker compose up -d --build
```

Periksa status container:

```bash
docker compose ps
```

Lihat log seluruh layanan:

```bash
docker compose logs -f
```

### 4. Akses Aplikasi

Pada konfigurasi pengembangan lokal yang menggunakan port bawaan repository:

| Layanan | Alamat |
|---|---|
| Web Dashboard | http://localhost:8080 |
| CNN Backend Health | http://localhost:8001/health |

Alamat layanan dapat berubah mengikuti konfigurasi Docker Compose dan file environment.

### 5. Menghentikan Docker

```bash
docker compose down
```

Untuk menghentikan container sekaligus menghapus volume database, gunakan perintah berikut hanya jika memang ingin menghapus data:

```bash
docker compose down -v
```

**Perhatian:** Perintah tersebut menghapus volume persisten yang digunakan database. Jangan menjalankannya jika data pemantauan masih dibutuhkan.

## Konfigurasi Perangkat IoT

Perangkat IoT menggunakan ESP32-S3 sebagai mikrokontroler utama untuk membaca data sensor dan mengirimkannya ke Firebase Realtime Database.

Parameter yang dipantau meliputi:

| Parameter | Sensor |
|---|---|
| Ketinggian air | AJ-SR04M |
| Kekeruhan air | Turbidity Sensor |
| Intensitas cahaya | BH1750 |
| Pengambilan gambar | ESP32-S3-CAM |

Pengiriman data sensor dan pengambilan gambar memiliki interval yang berbeda. Interval pembacaan sensor diatur pada firmware ESP32, sedangkan interval pengambilan gambar diatur melalui layanan backend kamera.

## Artificial Intelligence

RAIDAS menggunakan pendekatan klasifikasi citra berbasis **Convolutional Neural Network (CNN)** untuk mengidentifikasi kondisi penumpukan sampah pada saluran drainase.

Model yang digunakan:

- Arsitektur: MobileNetV2
- Framework: TensorFlow / Keras
- Tipe tugas: Image Classification
- Kelas keluaran:
  - `AMAN`
  - `BERISIKO`

Hasil klasifikasi digunakan sebagai informasi tambahan dalam proses pemantauan kondisi drainase.

## Database

RAIDAS menggunakan dua jenis penyimpanan data:

| Database | Fungsi |
|---|---|
| Firebase Realtime Database | Menyimpan dan menyediakan data sensor secara realtime |
| PostgreSQL | Menyimpan riwayat pemantauan dan data hasil pemrosesan |

Pemisahan ini memungkinkan data sensor realtime tetap tersedia, sementara data historis dapat dikelola dan ditampilkan melalui aplikasi.

## Pengembangan

Jika ingin melakukan pengembangan pada proyek RAIDAS:

1. Clone repository.
2. Buat branch baru sesuai fitur yang dikembangkan.
3. Lakukan perubahan pada modul terkait.
4. Jalankan pengujian.
5. Pastikan perubahan tidak mengandung file rahasia.
6. Commit dan push perubahan ke GitHub.

Contoh:

```bash
git checkout -b feature/nama-fitur
```

```bash
git add .
git commit -m "feat: menambahkan fitur baru"
git push origin feature/nama-fitur
```

## Roadmap Pengembangan

- [x] Integrasi perangkat IoT dengan Firebase.
- [x] Monitoring data sensor.
- [x] Integrasi backend Laravel.
- [x] Integrasi backend FastAPI.
- [x] Implementasi klasifikasi citra CNN.
- [x] Integrasi layanan menggunakan Docker Compose.
- [ ] Penyempurnaan integrasi aplikasi web dan mobile.
- [ ] Implementasi deployment pada server VPS.
- [ ] Integrasi fitur Augmented Reality berbasis marker.

## Tim Pengembang

RAIDAS dikembangkan sebagai proyek kolaboratif dengan pembagian tanggung jawab:

| Anggota | Bidang |
|---|---|
| Pengembang IoT | Perangkat keras, sensor, firmware, dan integrasi perangkat |
| Pengembang Software | Backend, aplikasi web, dan integrasi sistem |
| Pengembang Software | Pengembangan dan integrasi aplikasi |

## Repository

**GitHub:**  
https://github.com/AhmadFauzanSyalwah/RAIDAS

---

<div align="center">

  **RAIDAS — Real-time Artificial Intelligence Drainage Alert System**

  *Integrating IoT and Artificial Intelligence for Smarter Drainage Monitoring.*

</div>
