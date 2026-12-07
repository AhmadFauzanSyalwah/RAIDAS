# Panduan API RAIDAS (FastAPI CNN)

API ini menerima foto saluran, menjalankan klasifikasi CNN (MobileNetV2) untuk menentukan kondisi saluran: **bersih**, **kotor**, atau **penuh**, menyimpan hasilnya ke PostgreSQL, dan menyediakan data hasil prediksi untuk aplikasi.

## 1. Alamat dasar

```
http://<IP-laptop-SC>:8000
```

- `<IP-laptop-SC>` adalah alamat IPv4 laptop yang menjalankan server. Cek dengan `ipconfig` di PowerShell, bagian **Wi-Fi**, baris `IPv4 Address`. IP ini **bisa berubah** setiap kali laptop tersambung ulang ke WiFi.
- Alamat foto (`url_gambar`) dibentuk dari variabel lingkungan `SC_BASE_URL` di laptop SC. Bila IP berubah, `SC_BASE_URL` harus ikut diperbarui, kalau tidak foto tidak bisa dibuka dari aplikasi.
- Perangkat mobile dan laptop harus berada di **WiFi yang sama**.
- Emulator Android memakai `http://10.0.2.2:8000` untuk menjangkau laptop.
- Dokumentasi interaktif (bisa langsung dicoba): `http://<IP-laptop-SC>:8000/docs`

## 2. Menjalankan server (di laptop SC)

```
cd D:\RAIDAS
py -m uvicorn main:app --host 0.0.0.0 --port 8000
```

Terminal harus tetap terbuka. Server siap bila muncul `Application startup complete`.

## 3. Daftar endpoint

| Metode | Alamat | Fungsi |
|---|---|---|
| GET | `/` | Cek server hidup |
| GET | `/model-info` | Informasi model yang dipakai |
| POST | `/predict` | Kirim foto, dapatkan hasil prediksi CNN |
| GET | `/prediksi/terbaru` | Satu hasil prediksi paling baru |
| GET | `/prediksi` | Daftar hasil prediksi (dengan paging dan filter) |
| GET | `/uploads/{nama_file}` | Mengunduh atau menampilkan foto |

## 4. Kelas hasil klasifikasi

| Kelas | Arti |
|---|---|
| `bersih` | Saluran bersih, aliran lancar |
| `kotor` | Saluran mulai kotor atau ada sampah |
| `penuh` | Saluran penuh atau tersumbat |

Model memberi satu probabilitas untuk tiap kelas (jumlahnya 1). Kelas yang dipilih adalah yang probabilitasnya **paling tinggi**.

## 5. Detail endpoint

### 5.1 `GET /`

Respons `200`:

```json
{
  "pesan": "API RAIDAS berjalan.",
  "status": "aktif",
  "classes": ["bersih", "kotor", "penuh"],
  "model": "raidas_mobilenetv2_3class"
}
```

### 5.2 `GET /model-info`

Respons `200`:

```json
{
  "nama_model": "raidas_mobilenetv2_3class",
  "lokasi_model": "D:\\RAIDAS\\notebook\\models\\raidas_mobilenetv2_3class.keras",
  "kelas": ["bersih", "kotor", "penuh"],
  "ukuran_input": [224, 224],
  "threshold": 0.5,
  "status": "model siap digunakan"
}
```

### 5.3 `POST /predict`

Mengirim satu foto untuk diprediksi. Foto otomatis diubah ke ukuran 224x224 oleh server, jadi tidak perlu diubah ukurannya di aplikasi.

**Body:** `multipart/form-data`

| Field | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `file` | file gambar | Ya | Foto saluran (JPG atau PNG) |
| `device_id` | teks | Tidak | Nama perangkat pengirim. Bawaan: `esp32-01`. Disarankan aplikasi mobile memakai nama sendiri, misalnya `mobile-01` |

**Respons `200`:**

```json
{
  "device_id": "mobile-01",
  "kelas": "kotor",
  "prob_berisiko": 0.9013,
  "probabilitas": {
    "bersih": 0.0987,
    "kotor": 0.8231,
    "penuh": 0.0782
  },
  "confidence": 0.8231,
  "waktu": "2026-12-04T10:15:00",
  "nama_file": "20261204_101500_a1b2c3d4_foto.jpg",
  "path_gambar": "D:/RAIDAS/uploads/20261204_101500_a1b2c3d4_foto.jpg",
  "url_gambar": "http://192.168.100.25:8000/uploads/20261204_101500_a1b2c3d4_foto.jpg",
  "threshold": 0.5,
  "nama_model": "raidas_mobilenetv2_3class"
}
```

Catatan:
- Bila penyimpanan ke database gagal, respons tetap `200` tetapi `nama_file`, `path_gambar`, dan `url_gambar` bernilai teks kosong (`""`). Aplikasi sebaiknya memeriksa `url_gambar` sebelum menampilkan foto.
- Prediksi pertama setelah server menyala bisa lebih lambat. Beri batas waktu (timeout) minimal 30 detik untuk permintaan ini.
- Setelah prediksi, server juga meneruskan hasilnya ke website Laravel. Kegagalan pengiriman ke Laravel tidak memengaruhi respons ke aplikasi.

### 5.4 `GET /prediksi/terbaru`

Mengembalikan satu hasil prediksi paling baru.

**Respons `200`:**

```json
{
  "id_prediksi": 42,
  "device_id": "mobile-01",
  "kelas": "penuh",
  "prob_berisiko": 0.9790,
  "confidence": 0.9120,
  "threshold": 0.5,
  "nama_model": "raidas_mobilenetv2_3class",
  "nama_file": "20261204_101500_a1b2c3d4_foto.jpg",
  "url_gambar": "http://192.168.100.25:8000/uploads/20261204_101500_a1b2c3d4_foto.jpg",
  "waktu_prediksi": "2026-12-04T10:15:00"
}
```

**Respons `404`** bila belum ada data: `{"detail": "Belum ada data prediksi"}`

### 5.5 `GET /prediksi`

Mengembalikan daftar hasil prediksi, urut dari yang terbaru.

**Query parameter (semua opsional):**

| Parameter | Tipe | Bawaan | Keterangan |
|---|---|---|---|
| `limit` | angka 1 sampai 100 | 20 | Jumlah data per halaman |
| `offset` | angka 0 ke atas | 0 | Jumlah data yang dilewati (untuk halaman berikutnya) |
| `kelas` | teks | semua | Filter: `bersih`, `kotor`, atau `penuh` |

**Contoh:** `GET /prediksi?limit=10&offset=10&kelas=penuh` (halaman ke-2, 10 data per halaman, hanya yang penuh)

**Respons `200`:**

```json
{
  "jumlah": 1,
  "limit": 10,
  "offset": 0,
  "data": [
    {
      "id_prediksi": 42,
      "device_id": "mobile-01",
      "kelas": "penuh",
      "prob_berisiko": 0.9790,
      "confidence": 0.9120,
      "threshold": 0.5,
      "nama_model": "raidas_mobilenetv2_3class",
      "nama_file": "20261204_101500_a1b2c3d4_foto.jpg",
      "url_gambar": "http://192.168.100.25:8000/uploads/20261204_101500_a1b2c3d4_foto.jpg",
      "waktu_prediksi": "2026-12-04T10:15:00"
    }
  ]
}
```

`jumlah` adalah banyaknya data pada halaman ini, bukan total seluruh data. Bila `jumlah` lebih kecil dari `limit`, berarti sudah halaman terakhir.

### 5.6 `GET /uploads/{nama_file}`

Mengembalikan file foto. Alamat lengkapnya sudah tersedia di field `url_gambar`, jadi aplikasi tidak perlu menyusunnya sendiri.

## 6. Arti field hasil prediksi

| Field | Keterangan |
|---|---|
| `kelas` | Hasil klasifikasi: `bersih`, `kotor`, atau `penuh` (kelas dengan probabilitas tertinggi) |
| `confidence` | Keyakinan terhadap kelas yang dipilih (0 sampai 1), sama dengan probabilitas kelas tersebut |
| `probabilitas` | Probabilitas tiap kelas (0 sampai 1), jumlah ketiganya 1. Hanya ada di respons `/predict` |
| `prob_berisiko` | Probabilitas saluran tidak bersih, yaitu `kotor` + `penuh` (0 sampai 1) |
| `threshold` | Bernilai tetap `0.5`. Hanya disimpan sebagai catatan, **tidak dipakai** menentukan `kelas` |
| `nama_model` | Nama file model yang dipakai |
| `waktu` / `waktu_prediksi` | Waktu prediksi menurut jam laptop server, format ISO 8601 tanpa zona waktu. Respons `/predict` memakai nama `waktu`, sedangkan endpoint GET memakai `waktu_prediksi` |

## 7. Kode kesalahan

| Kode | Penyebab | Isi `detail` |
|---|---|---|
| 400 | File kosong | `File gambar kosong.` |
| 400 | File bukan gambar atau tidak terbaca | `File bukan gambar yang valid atau tidak dapat dibaca.` |
| 400 | Nilai `kelas` salah (pada `/prediksi`) | `kelas harus 'bersih', 'kotor', atau 'penuh'` |
| 404 | Belum ada data (pada `/prediksi/terbaru`) | `Belum ada data prediksi` |
| 422 | Parameter tidak sesuai aturan (misalnya `limit=500` atau `file` tidak dikirim) | Rincian validasi dari FastAPI |
| 500 | Jumlah output model tidak sama dengan jumlah kelas (masalah di server) | `Jumlah output model (...) tidak sesuai dengan jumlah kelas (...).` |
| 503 | Database tidak dapat dihubungi (pada endpoint GET) | `Database tidak dapat dihubungi` |

Format semua pesan kesalahan: `{"detail": "..."}`

## 8. Contoh pemakaian di Flutter

Tambahkan package: `flutter pub add http`

```dart
import 'dart:convert';
import 'dart:io';
import 'package:http/http.dart' as http;

// HP asli: IP laptop SC. Emulator Android: http://10.0.2.2:8000
const apiUrl = 'http://192.168.100.25:8000';

// Mengambil prediksi terbaru
Future<Map<String, dynamic>> prediksiTerbaru() async {
  final res = await http
      .get(Uri.parse('$apiUrl/prediksi/terbaru'))
      .timeout(const Duration(seconds: 10));
  if (res.statusCode != 200) {
    throw Exception('Server membalas ${res.statusCode}');
  }
  return jsonDecode(res.body) as Map<String, dynamic>;
}

// Mengirim foto untuk diprediksi
Future<Map<String, dynamic>> kirimGambar(File foto,
    {String deviceId = 'mobile-01'}) async {
  final req = http.MultipartRequest('POST', Uri.parse('$apiUrl/predict'))
    ..fields['device_id'] = deviceId
    ..files.add(await http.MultipartFile.fromPath('file', foto.path));
  final streamed = await req.send().timeout(const Duration(seconds: 30));
  final res = await http.Response.fromStream(streamed);
  if (res.statusCode != 200) {
    throw Exception('Server membalas ${res.statusCode}: ${res.body}');
  }
  return jsonDecode(res.body) as Map<String, dynamic>;
}
```

Menampilkan foto dan hasilnya:

```dart
final data = await prediksiTerbaru();
final kelas = data['kelas'] as String;       // bersih / kotor / penuh
final yakin = (data['confidence'] as num) * 100;

Image.network(data['url_gambar']);
Text('$kelas (${yakin.toStringAsFixed(1)}%)');
```

## 9. Pengaturan Android

Karena alamat server masih `http://` (bukan HTTPS), buka `android/app/src/main/AndroidManifest.xml` lalu pastikan ada:

```xml
<uses-permission android:name="android.permission.INTERNET"/>

<application
    android:usesCleartextTraffic="true"
    ...>
```

Pengaturan `usesCleartextTraffic` hanya untuk pengembangan. Hapus bila server sudah memakai HTTPS.

## 10. Tes cepat sebelum membuat aplikasi

1. Di browser HP (WiFi yang sama), buka `http://<IP-laptop-SC>:8000/docs`. Bila halaman muncul, jaringan siap.
2. Di halaman itu, coba `GET /prediksi/terbaru` dengan tombol **Try it out**, lalu **Execute**.

## 11. Catatan dan batasan

- API **belum memakai autentikasi**. Hanya untuk dipakai di jaringan lokal selama pengembangan. Sebelum dipasang di VPS atau internet, tambahkan autentikasi (misalnya API key) dan HTTPS.
- Bila tidak nyambung: pastikan server SC menyala, IP sudah benar, kedua perangkat di WiFi yang sama, dan port 8000 diizinkan di firewall laptop SC. Ada WiFi (misalnya sebagian hotspot HP) yang memblokir komunikasi antar perangkat. Bila terjadi, pakai hotspot dari laptop SC.