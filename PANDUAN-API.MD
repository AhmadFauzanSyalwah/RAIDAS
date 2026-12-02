# Panduan API RAIDAS (FastAPI CNN)

API ini menerima foto saluran, menjalankan klasifikasi CNN (MobileNetV2) untuk menentukan kondisi **aman** atau **berisiko**, menyimpan hasilnya ke PostgreSQL, dan menyediakan data hasil prediksi untuk aplikasi.

## 1. Alamat dasar

```
http://<IP-laptop-SC>:8000
```

- `<IP-laptop-SC>` adalah alamat IPv4 laptop yang menjalankan server. Cek dengan `ipconfig` di PowerShell, bagian **Wi-Fi**, baris `IPv4 Address`. IP ini **bisa berubah** setiap kali laptop tersambung ulang ke WiFi.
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
| POST | `/predict` | Kirim foto, dapatkan hasil prediksi CNN |
| GET | `/prediksi/terbaru` | Satu hasil prediksi paling baru |
| GET | `/prediksi` | Daftar hasil prediksi (dengan paging dan filter) |
| GET | `/uploads/{nama_file}` | Mengunduh atau menampilkan foto |

## 4. Detail endpoint

### 4.1 `GET /`

Respons `200`:

```json
{ "pesan": "API RAIDAS jalan" }
```

### 4.2 `POST /predict`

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
  "kelas": "berisiko",
  "prob_berisiko": 0.8731,
  "confidence": 0.8731,
  "waktu": "2026-12-02T16:40:12",
  "nama_file": "20261202_164012_foto.jpg",
  "path_gambar": "uploads/20261202_164012_foto.jpg",
  "url_gambar": "http://192.168.100.25:8000/uploads/20261202_164012_foto.jpg"
}
```

Catatan:
- Bila penyimpanan ke database gagal, respons tetap `200` tetapi `nama_file`, `path_gambar`, dan `url_gambar` bernilai teks kosong (`""`). Aplikasi sebaiknya memeriksa `url_gambar` sebelum menampilkan foto.
- Prediksi pertama setelah server menyala bisa lebih lambat. Beri batas waktu (timeout) minimal 30 detik untuk permintaan ini.

### 4.3 `GET /prediksi/terbaru`

Mengembalikan satu hasil prediksi paling baru.

**Respons `200`:**

```json
{
  "id_prediksi": 42,
  "device_id": "mobile-01",
  "kelas": "aman",
  "prob_berisiko": 0.1204,
  "confidence": 0.8796,
  "threshold": 0.5,
  "nama_model": "mobilenetv2_aman_berisiko",
  "nama_file": "20261202_164012_foto.jpg",
  "url_gambar": "http://192.168.100.25:8000/uploads/20261202_164012_foto.jpg",
  "waktu_prediksi": "2026-12-02T16:40:12"
}
```

**Respons `404`** bila belum ada data: `{"detail": "Belum ada data prediksi"}`

### 4.4 `GET /prediksi`

Mengembalikan daftar hasil prediksi, urut dari yang terbaru.

**Query parameter (semua opsional):**

| Parameter | Tipe | Bawaan | Keterangan |
|---|---|---|---|
| `limit` | angka 1 sampai 100 | 20 | Jumlah data per halaman |
| `offset` | angka 0 ke atas | 0 | Jumlah data yang dilewati (untuk halaman berikutnya) |
| `kelas` | teks | semua | Filter: `aman` atau `berisiko` |

**Contoh:** `GET /prediksi?limit=10&offset=10&kelas=berisiko` (halaman ke-2, 10 data per halaman, hanya yang berisiko)

**Respons `200`:**

```json
{
  "jumlah": 2,
  "limit": 10,
  "offset": 0,
  "data": [
    {
      "id_prediksi": 42,
      "device_id": "mobile-01",
      "kelas": "aman",
      "prob_berisiko": 0.1204,
      "confidence": 0.8796,
      "threshold": 0.5,
      "nama_model": "mobilenetv2_aman_berisiko",
      "nama_file": "20261202_164012_foto.jpg",
      "url_gambar": "http://192.168.100.25:8000/uploads/20261202_164012_foto.jpg",
      "waktu_prediksi": "2026-12-02T16:40:12"
    }
  ]
}
```

`jumlah` adalah banyaknya data pada halaman ini, bukan total seluruh data. Bila `jumlah` lebih kecil dari `limit`, berarti sudah halaman terakhir.

### 4.5 `GET /uploads/{nama_file}`

Mengembalikan file foto. Alamat lengkapnya sudah tersedia di field `url_gambar`, jadi aplikasi tidak perlu menyusunnya sendiri.

## 5. Arti field hasil prediksi

| Field | Keterangan |
|---|---|
| `kelas` | Hasil klasifikasi: `aman` atau `berisiko` |
| `prob_berisiko` | Probabilitas berisiko (0 sampai 1). Bila `>= threshold`, `kelas` menjadi `berisiko` |
| `confidence` | Keyakinan terhadap kelas yang dipilih (0 sampai 1) |
| `threshold` | Ambang batas klasifikasi, saat ini `0.5` |
| `nama_model` | Nama file model yang dipakai |
| `waktu` / `waktu_prediksi` | Waktu prediksi menurut jam laptop server, format ISO 8601 tanpa zona waktu. Respons `/predict` memakai nama `waktu`, sedangkan endpoint GET memakai `waktu_prediksi` |

## 6. Kode kesalahan

| Kode | Penyebab | Isi `detail` |
|---|---|---|
| 400 | File kosong | `File gambar kosong` |
| 400 | File bukan gambar | `File bukan gambar yang valid` |
| 400 | Gambar tidak terbaca | `Gambar tidak dapat dibaca` |
| 400 | Nilai `kelas` salah (pada `/prediksi`) | `kelas harus 'aman' atau 'berisiko'` |
| 404 | Belum ada data (pada `/prediksi/terbaru`) | `Belum ada data prediksi` |
| 422 | Parameter tidak sesuai aturan (misalnya `limit=500` atau `file` tidak dikirim) | Rincian validasi dari FastAPI |
| 503 | Database tidak dapat dihubungi | `Database tidak dapat dihubungi` |

Format semua pesan kesalahan: `{"detail": "..."}`

## 7. Contoh pemakaian di Flutter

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

Menampilkan foto dari hasilnya:

```dart
Image.network(data['url_gambar'])
```

## 8. Pengaturan Android

Karena alamat server masih `http://` (bukan HTTPS), buka `android/app/src/main/AndroidManifest.xml` lalu pastikan ada:

```xml
<uses-permission android:name="android.permission.INTERNET"/>

<application
    android:usesCleartextTraffic="true"
    ...>
```

Pengaturan `usesCleartextTraffic` hanya untuk pengembangan. Hapus bila server sudah memakai HTTPS.

## 9. Tes cepat sebelum membuat aplikasi

1. Di browser HP (WiFi yang sama), buka `http://<IP-laptop-SC>:8000/docs`. Bila halaman muncul, jaringan siap.
2. Di halaman itu, coba `GET /prediksi/terbaru` dengan tombol **Try it out**, lalu **Execute**.

## 10. Catatan dan batasan

- API **belum memakai autentikasi**. Hanya untuk dipakai di jaringan lokal selama pengembangan. Sebelum dipasang di VPS atau internet, tambahkan autentikasi (misalnya API key) dan HTTPS.
- Bila tidak nyambung: pastikan server SC menyala, IP sudah benar, kedua perangkat di WiFi yang sama, dan port 8000 diizinkan di firewall laptop SC. Ada WiFi (misalnya sebagian hotspot HP) yang memblokir komunikasi antar perangkat. Bila terjadi, pakai hotspot dari laptop SC.