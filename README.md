![LabelCnn](sc/images/label.png)

# RAIDAS: Bagian SC (Klasifikasi Kondisi Saluran Drainase dengan CNN)

**RAIDAS** adalah sistem pemantauan saluran drainase cerdas berbasis website dengan penerapan IoT di Jl. Bau Massepe, Kota Parepare. Branch `sc` berisi bagian **SC**: model CNN (MobileNetV2) yang mengklasifikasikan foto saluran menjadi tiga kelas, beserta REST API-nya (FastAPI).

| Kelas | Arti |
|---|---|
| `bersih` | Saluran bersih, aliran lancar |
| `kotor` | Saluran mulai kotor atau ada sampah |
| `penuh` | Saluran penuh atau tersumbat |

## Menjalankan

Dikembangkan dengan Python 3.14.7 dan TensorFlow 2.22.0rc0.

```powershell
git clone https://github.com/AhmadFauzanSyalwah/RAIDAS.git
cd RAIDAS
git checkout sc

py -m venv venv
venv\Scripts\activate
pip install -r requirements-api.txt
```

Siapkan:

- Database PostgreSQL `raidas`, dibuat dari `database_raidasSQL/raidas.sql` di branch `se-website`
- File model `raidas_mobilenetv2_3class.keras` di `notebook/models/` (tidak ikut Git, minta ke tim SC)

Atur koneksi database, lalu jalankan server:

```powershell
$env:DATABASE_URL = "postgresql://USER:PASSWORD@localhost:5432/raidas"
$env:SC_BASE_URL  = "http://<IP-laptop-SC>:8000"

py -m uvicorn main:app --host 0.0.0.0 --port 8000
```

Dokumentasi interaktif ada di `http://localhost:8000/docs`. Variabel lain (`MODEL_PATH`, `UPLOAD_DIR`, `LARAVEL_URL`, `RAIDAS_SC_API_KEY`) bersifat opsional, lihat `main.py`.

## API

| Metode | Alamat | Fungsi |
|---|---|---|
| GET | `/` | Cek server hidup |
| GET | `/model-info` | Informasi model |
| POST | `/predict` | Kirim foto, dapatkan hasil klasifikasi |
| GET | `/uploads/{nama_file}` | Menampilkan foto |

Detail respons, kode kesalahan, dan contoh kode Flutter ada di [PANDUAN-API.MD](PANDUAN-API.MD).

## Pelatihan model

Notebook: `notebook/pelatihan_model.ipynb` (transfer learning MobileNetV2 dengan augmentasi). Untuk notebook dan pengolahan dataset, pasang juga `pip install -r requirements.txt`.

| Kelas | Train | Val | Test |
|---|---|---|---|
| bersih | 100 | 27 | 13 |
| kotor | 72 | 25 | 9 |
| penuh | 50 | 25 | 12 |

Foto dikumpulkan dari internet dan dari selokan di Kota Parepare.

## Hasil evaluasi

Dihitung pada **data validasi** (45 foto). Evaluasi pada data uji belum dilakukan.

| Kelas | Precision | Recall | F1-score |
|---|---|---|---|
| bersih | 0,8571 | 0,9000 | 0,8780 |
| kotor | 0,8333 | 0,6667 | 0,7407 |
| penuh | 0,7500 | 0,9000 | 0,8182 |

Akurasi: **82,2%**. Kelas `kotor` paling sulit dikenali dan sering tertukar dengan `penuh`.

## Keterbatasan

- Data latih terbatas dan sebagian dari internet, jadi performa di lapangan bisa berbeda.
- Model mulai menghafal data latih (akurasi latih sekitar 94%, validasi sekitar 82%).
- API belum memakai autentikasi dan HTTPS, hanya untuk jaringan lokal selama pengembangan.
