# RAIDAS – Firmware IoT ESP32-S3

**Sistem Pemantauan Penumpukan Sampah pada Saluran Air Berbasis Internet of Things (IoT), CNN, dan Firebase Realtime Database.**

## 1. Deskripsi Proyek

RAIDAS merupakan sistem pemantauan kondisi saluran air yang mengintegrasikan perangkat ESP32-S3-CAM dengan beberapa sensor untuk memantau kondisi lingkungan secara berkala.

Firmware IoT RAIDAS bertugas membaca data sensor, mengirimkan data ke Firebase Realtime Database, mengendalikan lampu secara manual maupun otomatis, serta mengambil dan mengirim gambar saluran air ke backend FastAPI untuk diproses menggunakan CNN.

## 2. Teknologi yang Digunakan

| Teknologi | Fungsi |
|---|---|
| ESP32-S3-CAM N16R8 | Mikrokontroler dan perangkat kamera |
| OV3660 | Pengambilan gambar saluran air |
| BH1750 | Pengukuran intensitas cahaya |
| AJ-SR04M | Pengukuran jarak dan ketinggian air |
| Turbidity Sensor | Pembacaan nilai ADC sensor kekeruhan |
| Firebase RTDB | Penyimpanan data sensor dan kontrol lampu |
| FastAPI | Backend komunikasi dan penerimaan gambar |
| CNN | Klasifikasi gambar menjadi aman atau berisiko |
| PlatformIO | Pengembangan dan upload firmware |
| ArduinoJson | Pengolahan respons JSON dari FastAPI |

## 3. Perangkat Keras dan Konfigurasi Pin

| Komponen | Pin ESP32-S3 |
|---|---|
| BH1750 SDA | GPIO 1 |
| BH1750 SCL | GPIO 2 |
| LED / Kontrol Lampu | GPIO 42 |
| AJ-SR04M TRIG | GPIO 14 |
| AJ-SR04M ECHO | GPIO 21 |
| Turbidity Sensor Analog | GPIO 3 |
| Kamera | Menggunakan konfigurasi pin pada `board_config.h` |

**Catatan:** Lampu dengan tegangan atau arus di luar kemampuan GPIO harus menggunakan driver seperti relay atau MOSFET yang sesuai. Jangan menghubungkan beban lampu berdaya besar langsung ke GPIO42.

## 4. Fitur Utama Firmware IoT

### A. Pemantauan Intensitas Cahaya – BH1750

Sensor BH1750 digunakan untuk mengukur intensitas cahaya di sekitar saluran air dalam satuan lux.

Fitur:
- Membaca intensitas cahaya secara berkala.
- Menentukan kondisi lingkungan GELAP atau TERANG.
- Menggunakan logika histeresis untuk mengurangi perubahan status yang terlalu sering.
- Mengirimkan hasil pengukuran ke Firebase.

Konfigurasi ambang cahaya:

```cpp
#define BATAS_CAHAYA 20.0
#define AMBANG_GELAP_LUX 15.0
#define AMBANG_TERANG_LUX 25.0
```

Ketentuan:
- Di bawah atau sama dengan 15 lux ketika menggunakan ambang GELAP: kondisi GELAP.
- Di atas atau sama dengan 25 lux ketika menggunakan ambang TERANG: kondisi TERANG.
- Di antara kedua ambang, status sebelumnya dipertahankan.

### B. Pemantauan Ketinggian Air – AJ-SR04M

Sensor ultrasonik AJ-SR04M digunakan untuk mengukur jarak antara sensor dan permukaan air.

Konfigurasi:

```cpp
#define TRIG_PIN 14
#define ECHO_PIN 21
#define SOUND_SPEED 0.0343

const float JARAK_SENSOR_KE_DASAR = 60.0;
const float TINGGI_MAKSIMUM_AIR = 40.0;

const float JARAK_MINIMUM_SENSOR = 20.0;
const float JARAK_MAKSIMUM_AIR = 60.0;
```

Perhitungan tinggi air:

```cpp
tinggiAir = JARAK_SENSOR_KE_DASAR - jarak;
```

Perhitungan persentase ketinggian air:

```cpp
persentase = (tinggiAir / TINGGI_MAKSIMUM_AIR) * 100.0;
```

Klasifikasi kondisi air:

| Persentase | Status |
|---|---|
| ≤ 30% | NORMAL |
| > 30% – 60% | WASPADA |
| > 60% – 80% | SIAGA |
| > 80% | BAHAYA |

Pembacaan di luar batas pemantauan atau gagal membaca sensor dilaporkan sebagai status sensor tersendiri.

### C. Pemantauan Kekeruhan Air – Turbidity Sensor

Sensor turbidity digunakan untuk memperoleh nilai ADC dan tegangan analog.

Konfigurasi:

```cpp
#define TURBIDITY_PIN 3

analogReadResolution(12);
analogSetPinAttenuation(TURBIDITY_PIN, ADC_11db);
```

Data yang dikirim:
- `nilai_adc`
- `tegangan_adc`
- `status_kekeruhan`
- `status_sensor`

Status kekeruhan saat ini menggunakan:

```cpp
String statusKekeruhan = "BELUM_DIKALIBRASI";
```

**Catatan:** Nilai NTU belum dihitung karena sensor belum dikalibrasi. Nilai ADC dan tegangan tidak boleh langsung dianggap sebagai nilai NTU.

### D. Kontrol Lampu Saluran Air – GPIO42

Firmware mendukung pengendalian lampu melalui Firebase Realtime Database.

Path kontrol:

```text
/RAIDAS/kontrol/led
```

Tipe data: Boolean.

| Nilai Firebase | Kondisi GPIO42 |
|---|---|
| `true` | HIGH / Lampu menyala |
| `false` | LOW / Lampu mati |

Firmware juga mendukung pengaturan mode lampu melalui:

```text
/RAIDAS/kontrol/mode_led
```

Tipe data: String.

Nilai yang didukung:
- `manual`
- `auto`
- `otomatis`

Perilaku:
- Mode MANUAL: lampu mengikuti perintah Boolean dari operator.
- Mode OTOMATIS: lampu mengikuti kondisi cahaya berdasarkan sensor BH1750.
- Pada mode otomatis, lampu dapat dinyalakan ketika kondisi GELAP.

Nilai awal mode adalah MANUAL jika belum ada konfigurasi mode yang berhasil dibaca.

Polling kontrol lampu dilakukan setiap 1,5 detik.

**Penting:** Node `/RAIDAS/kontrol/led` harus berupa Boolean, bukan String `"ON"` atau `"OFF"`, karena firmware menggunakan `Firebase.RTDB.getBool()`.

### E. Pengambilan Gambar – ESP32-S3-CAM OV3660

Kamera digunakan untuk mengambil gambar kondisi saluran air.

Konfigurasi kamera:

```cpp
cameraConfig.pixel_format = PIXFORMAT_JPEG;
cameraConfig.frame_size = FRAMESIZE_UXGA;
cameraConfig.jpeg_quality = 10;
cameraConfig.fb_location = CAMERA_FB_IN_PSRAM;
cameraConfig.fb_count = 1;
cameraConfig.grab_mode = CAMERA_GRAB_WHEN_EMPTY;
```

Resolusi target ketika PSRAM tersedia:

```text
1600 x 1200 pixels (UXGA)
```

Jika PSRAM tidak tersedia, firmware menggunakan konfigurasi cadangan:

```text
640 x 480 pixels (VGA)
```

Firmware juga menampilkan informasi PSRAM, resolusi aktual, dan ukuran JPEG melalui Serial Monitor.

### F. Integrasi ESP32 dengan FastAPI

ESP32 berkomunikasi dengan backend FastAPI menggunakan HTTP.

Konfigurasi:

```cpp
const char* FASTAPI_SC_URL = "http://192.168.100.25:8000";
const char* DEVICE_ID = "esp32-01";

const unsigned long INTERVAL_POLL_CAPTURE = 2500;
```

Endpoint yang digunakan:

| Metode | Endpoint | Fungsi |
|---|---|---|
| GET | `/poll-capture/esp32-01` | Memeriksa perintah pengambilan gambar |
| POST | `/predict` | Mengirim gambar ke layanan klasifikasi |

Alur pengiriman gambar:

1. ESP32 memeriksa perintah dari FastAPI.
2. Jika perintah pengambilan gambar diterima, kamera mengambil foto.
3. Gambar JPEG disiapkan dalam format multipart/form-data.
4. ESP32 mengirim gambar beserta `device_id` ke endpoint `/predict`.
5. FastAPI menerima gambar dan meneruskannya ke layanan CNN.
6. Layanan CNN melakukan klasifikasi gambar.
7. Hasil klasifikasi dikembalikan melalui respons HTTP.

Pengiriman gambar menggunakan field multipart:
- `device_id`
- `file`

### G. Integrasi dengan CNN

CNN digunakan untuk mengklasifikasikan kondisi gambar saluran air.

Kelas klasifikasi yang digunakan pada layanan CNN RAIDAS:

- `aman`
- `berisiko`

ESP32 bertugas mengambil dan mengirim gambar. Proses preprocessing dan klasifikasi dilakukan oleh layanan CNN, bukan oleh mikrokontroler.

## 5. Struktur Firebase Realtime Database

Firmware menggunakan Firebase Realtime Database untuk menyimpan data sensor dan menerima perintah kontrol lampu.

Struktur data utama:

```text
RAIDAS
│
├── pencahayaan
│   ├── intensitas_cahaya
│   ├── status_cahaya
│   ├── status_lampu
│   └── mode_lampu
│
├── kekeruhan_air
│   ├── nilai_adc
│   ├── tegangan_adc
│   ├── status_kekeruhan
│   └── status_sensor
│
├── ketinggian_air
│   ├── jarak_sensor_cm
│   ├── tinggi_air_cm
│   ├── persentase
│   ├── status_air
│   └── status_sensor
│
└── kontrol
    ├── led
    └── mode_led
```

Contoh data kontrol:

```json
{
  "RAIDAS": {
    "kontrol": {
      "led": false,
      "mode_led": "manual"
    }
  }
}
```

Contoh data sensor:

```json
{
  "RAIDAS": {
    "pencahayaan": {
      "intensitas_cahaya": 18.5,
      "status_cahaya": "GELAP",
      "status_lampu": "MATI",
      "mode_lampu": "MANUAL"
    },
    "kekeruhan_air": {
      "nilai_adc": 1406,
      "tegangan_adc": 1.156,
      "status_kekeruhan": "BELUM_DIKALIBRASI",
      "status_sensor": "NORMAL"
    },
    "ketinggian_air": {
      "jarak_sensor_cm": 45.0,
      "tinggi_air_cm": 15.0,
      "persentase": 37.5,
      "status_air": "WASPADA",
      "status_sensor": "VALID"
    }
  }
}
```

Catatan: Contoh JSON di atas merupakan ilustrasi format data, bukan hasil pembacaan aktual perangkat.

## 6. Pengaturan Interval

Pengaturan interval pada firmware:

| Aktivitas | Konstanta | Interval |
|---|---|---|
| Pengiriman data sensor | `INTERVAL_KIRIM` | 5000 ms / 5 detik |
| Polling perintah kamera | `INTERVAL_POLL_CAPTURE` | 2500 ms / 2,5 detik |
| Polling kontrol lampu | `INTERVAL_POLL_LED` | 1500 ms / 1,5 detik |

Konfigurasi:

```cpp
const unsigned long INTERVAL_KIRIM = 5000;
const unsigned long INTERVAL_POLL_CAPTURE = 2500;
const unsigned long INTERVAL_POLL_LED = 1500;
```

**Catatan:** Interval pengambilan gambar otomatis seperti 30 menit, 1 jam, atau 2 jam dikelola oleh scheduler di backend FastAPI, bukan oleh konstanta interval pada firmware ESP32 ini.

## 7. Struktur Folder Firmware

```text
raidas_integrated/
│
├── include/
│   ├── board_config.h
│   └── secrets.h
│
├── src/
│   └── main.cpp
│
├── partitions_8MB.csv
│
└── platformio.ini
```

File penting:

| File | Keterangan |
|---|---|
| `main.cpp` | Program utama seluruh fitur IoT |
| `board_config.h` | Konfigurasi model board dan pin kamera |
| `secrets.h` | Kredensial Wi-Fi dan Firebase |
| `platformio.ini` | Konfigurasi build dan library PlatformIO |
| `partitions_8MB.csv` | Konfigurasi partisi flash |

## 8. Persiapan dan Instalasi

### Persyaratan

- Visual Studio Code
- PlatformIO IDE
- Python untuk kebutuhan lingkungan pengembangan
- ESP32-S3-CAM N16R8
- Kabel USB yang mendukung transfer data
- Koneksi Wi-Fi 2,4 GHz
- Firebase Realtime Database
- Backend FastAPI
- Layanan CNN RAIDAS

### Library PlatformIO

Pastikan bagian `lib_deps` pada `platformio.ini` mencakup:

```ini
lib_deps =
    espressif/esp32-camera
    claws/BH1750
    mobizt/Firebase Arduino Client Library for ESP8266 and ESP32
    bblanchon/ArduinoJson
```

### Konfigurasi platformio.ini

Contoh konfigurasi:

```ini
[env:esp32-s3-n16r8]
platform = espressif32
board = esp32-s3-devkitc-1
framework = arduino

board_build.flash_size = 8MB
board_build.arduino.memory_type = qio_opi
board_build.psram_type = opi
board_build.partitions = partitions_8MB.csv

build_flags =
    -DBOARD_HAS_PSRAM
    -DCORE_DEBUG_LEVEL=3
    -DARDUINO_USB_CDC_ON_BOOT=1
    -DARDUINO_USB_MODE=1

monitor_speed = 115200
upload_speed = 460800

lib_deps =
    espressif/esp32-camera
    claws/BH1750
    mobizt/Firebase Arduino Client Library for ESP8266 and ESP32
    bblanchon/ArduinoJson
```

## 9. Konfigurasi Wi-Fi dan Firebase

Simpan kredensial di `include/secrets.h`.

Contoh format:

```cpp
#define WIFI_SSID "NAMA_WIFI"
#define WIFI_PASSWORD "PASSWORD_WIFI"

#define API_KEY "FIREBASE_API_KEY"
#define DATABASE_URL "FIREBASE_DATABASE_URL"

#define USER_EMAIL "EMAIL_FIREBASE"
#define USER_PASSWORD "PASSWORD_FIREBASE"
```

Gunakan kredensial Firebase dan Wi-Fi milik proyek yang benar.

**Keamanan:** Jangan mengunggah `secrets.h` ke repositori publik. Masukkan file tersebut ke `.gitignore` dan sediakan file contoh tanpa kredensial untuk anggota tim.

## 10. Build, Upload, dan Serial Monitor

Buka terminal pada folder `raidas_integrated`.

Membersihkan hasil build sebelumnya:

```bash
pio run -t clean
```

Kompilasi firmware:

```bash
pio run
```

Upload firmware:

```bash
pio run -t upload
```

Membuka Serial Monitor:

```bash
pio device monitor -b 115200
```

Jika firmware berhasil berjalan, perangkat akan menginisialisasi sensor, kamera, Wi-Fi, dan Firebase.

## 11. Pengujian Fitur

| No. | Fitur | Pengujian |
|---|---|---|
| 1 | BH1750 | Periksa nilai lux pada Serial Monitor dan Firebase |
| 2 | AJ-SR04M | Periksa jarak, tinggi air, persentase, dan status |
| 3 | Turbidity | Periksa nilai ADC dan tegangan |
| 4 | Kontrol LED | Ubah Boolean `/RAIDAS/kontrol/led` |
| 5 | Mode lampu | Ubah `/RAIDAS/kontrol/mode_led` |
| 6 | Kamera | Periksa resolusi aktual dan ukuran JPEG |
| 7 | FastAPI | Uji polling dan pengiriman gambar |
| 8 | CNN | Pastikan respons klasifikasi diterima |
| 9 | Firebase | Pastikan data sensor diperbarui |

## 12. Catatan Pengembangan

1. Firmware ini menggunakan HTTP untuk komunikasi dengan FastAPI.
2. Firebase RTDB digunakan untuk data sensor dan kontrol lampu.
3. Pengiriman gambar menggunakan HTTP multipart/form-data.
4. Resolusi UXGA membutuhkan PSRAM yang berfungsi dengan baik.
5. Ukuran JPEG bergantung pada kondisi gambar dan pengaturan kualitas.
6. Layanan CNN harus dapat dijangkau oleh backend yang mengirimkan gambar.
7. IP FastAPI pada firmware perlu disesuaikan dengan jaringan pengembangan.
8. Untuk pengembangan bersama pada jaringan berbeda, backend dapat dipindahkan ke VPS.
9. Penyimpanan gambar jangka panjang direncanakan menggunakan server VPS.
10. Aturan keamanan Firebase perlu diperketat sebelum sistem digunakan secara publik.

## 13. Pengembangan Selanjutnya

- Integrasi backend dengan VPS.
- Penyimpanan gambar dan hasil klasifikasi pada server.
- Pengaturan interval kamera melalui website.
- Integrasi kontrol lampu manual dengan website Laravel dan aplikasi mobile.
- Pengembangan notifikasi ketika kondisi saluran air berisiko.
- Kalibrasi sensor turbidity untuk mendapatkan estimasi NTU.
- Pengujian stabilitas perangkat untuk operasi jangka panjang.

---

**RAIDAS – Sistem Pemantauan Penumpukan Sampah pada Saluran Air Berbasis IoT dan CNN.**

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
