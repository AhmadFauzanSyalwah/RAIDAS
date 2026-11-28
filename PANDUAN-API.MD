# Panduan API Klasifikasi Drainase RAIDAS (Bagian SC)

## 1. Gambaran singkat

API ini menerima satu foto saluran drainase, lalu memprediksi kondisinya
memakai model CNN (MobileNetV2) ke dalam dua kelas:

- `aman`: saluran tidak berisiko tersumbat
- `berisiko`: saluran berisiko tersumbat

Hasil prediksi dibalas ke pengirim foto dan diteruskan ke server website (SE).

Alur singkat:

    ESP32 --foto--> API SC (/predict) --hasil JSON--> Laravel (SE) --> Dashboard

## 2. Cara menjalankan

### Kebutuhan

- Python 3.14.7
- File model `mobilenetv2_aman_berisiko.keras` di folder `models/`
  (file model tidak ikut di GitHub, salin manual)

### Instalasi

    py -m pip install -r requirements-api.txt

### Menjalankan server

    py -m uvicorn main:app --host 0.0.0.0 --port 8000

Server siap jika muncul tulisan `Application startup complete`.
Memuat model butuh beberapa detik.

### Mengecek server

Buka `http://<alamat-server>:8000/` di browser. Jika server berjalan,
akan muncul `{"pesan":"API RAIDAS jalan"}`.
Halaman uji otomatis ada di `http://<alamat-server>:8000/docs`.