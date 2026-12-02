import os
from datetime import datetime
from pathlib import Path

import httpx
import psycopg
import tensorflow as tf

from fastapi import FastAPI, File, Form, HTTPException, UploadFile
from fastapi.staticfiles import StaticFiles


# =========================================================
# KONFIGURASI RAIDAS CNN
# =========================================================

MODEL_PATH = os.getenv(
    "MODEL_PATH",
    "models/mobilenetv2_aman_berisiko.keras",
)

UKURAN = (224, 224)
CLASS_NAMES = ["aman", "berisiko"]
THRESHOLD = 0.5

# Database PostgreSQL lokal SC.
DATABASE_URL = os.getenv("DATABASE_URL", "")

# Alamat API Laravel Website.
LARAVEL_URL = os.getenv(
    "LARAVEL_URL",
    "http://192.168.100.46:8000/api/hasil-klasifikasi",
)

# API key untuk autentikasi SC ke Laravel.
RAIDAS_SC_API_KEY = os.getenv("RAIDAS_SC_API_KEY", "")

# Folder penyimpanan gambar.
UPLOAD_DIR = Path(os.getenv("UPLOAD_DIR", "uploads"))

# IP laptop SC agar gambar dapat diakses perangkat lain.
SC_BASE_URL = "http://192.168.100.25:8000"

NAMA_MODEL = Path(MODEL_PATH).stem


# =========================================================
# INISIALISASI FASTAPI
# =========================================================

UPLOAD_DIR.mkdir(parents=True, exist_ok=True)

app = FastAPI(title="RAIDAS CNN Service")

app.mount(
    "/uploads",
    StaticFiles(directory=str(UPLOAD_DIR)),
    name="uploads",
)

model = tf.keras.models.load_model(MODEL_PATH)


# =========================================================
# SIMPAN HASIL KE POSTGRESQL LOKAL SC
# =========================================================

def simpan_ke_postgres(
    data: dict,
    isi_gambar: bytes,
    nama_file: str,
) -> tuple[str, str]:

    """Simpan gambar dan hasil prediksi CNN ke PostgreSQL lokal SC."""

    if not DATABASE_URL:
        raise ValueError("DATABASE_URL belum dikonfigurasi.")

    waktu_dt = datetime.fromisoformat(data["waktu"])

    UPLOAD_DIR.mkdir(parents=True, exist_ok=True)

    nama_aman = Path(
        nama_file or "upload.jpg"
    ).name.replace(" ", "_")

    nama_simpan = (
        f"{waktu_dt.strftime('%Y%m%d_%H%M%S')}_{nama_aman}"
    )

    path_file = UPLOAD_DIR / nama_simpan
    path_file.write_bytes(isi_gambar)

    path_gambar_str = str(path_file).replace("\\", "/")

    query = """
        INSERT INTO public.hasil_prediksi_cnn (
            device_id,
            kelas,
            prob_berisiko,
            confidence,
            threshold,
            nama_model,
            nama_file,
            path_gambar,
            waktu_prediksi
        )
        VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s)
    """

    nilai = (
        data["device_id"],
        data["kelas"],
        float(data["prob_berisiko"]),
        float(data["confidence"]),
        float(THRESHOLD),
        NAMA_MODEL,
        nama_simpan,
        path_gambar_str,
        waktu_dt,
    )

    with psycopg.connect(DATABASE_URL) as conn:
        with conn.cursor() as cur:
            cur.execute(query, nilai)

        conn.commit()

    return nama_simpan, path_gambar_str


# =========================================================
# KIRIM HASIL CNN KE LARAVEL WEBSITE
# =========================================================

async def kirim_ke_laravel(data: dict) -> None:

    if not LARAVEL_URL:
        print("LARAVEL_URL belum dikonfigurasi.")
        return

    if not RAIDAS_SC_API_KEY:
        print("RAIDAS_SC_API_KEY belum dikonfigurasi.")
        return

    headers = {
        "X-RAIDAS-KEY": RAIDAS_SC_API_KEY,
    }

    try:
        async with httpx.AsyncClient(timeout=15) as client:

            response = await client.post(
                LARAVEL_URL,
                json=data,
                headers=headers,
            )

            if response.is_success:

                print(
                    "Hasil CNN berhasil dikirim ke Laravel:",
                    response.status_code,
                )

            else:

                print(
                    "Laravel menolak hasil CNN:",
                    response.status_code,
                    response.text,
                )

    except Exception as e:

        print(
            "Gagal mengirim hasil CNN ke Laravel:",
            str(e),
        )


# =========================================================
# PROSES PREDIKSI CNN
# =========================================================

def jalankan_prediksi(
    isi_gambar: bytes,
    device_id: str,
) -> dict:

    if not isi_gambar:
        raise HTTPException(
            status_code=400,
            detail="File gambar kosong",
        )

    try:

        img = tf.io.decode_image(
            isi_gambar,
            channels=3,
            expand_animations=False,
        )

    except Exception:

        raise HTTPException(
            status_code=400,
            detail="File bukan gambar yang valid",
        )

    if tf.size(img) == 0:

        raise HTTPException(
            status_code=400,
            detail="Gambar tidak dapat dibaca",
        )

    img = tf.image.resize(img, UKURAN)

    batch = tf.expand_dims(
        tf.cast(img, tf.float32),
        axis=0,
    )

    prob_berisiko = float(
        model.predict(batch, verbose=0)[0][0]
    )

    idx = int(prob_berisiko >= THRESHOLD)

    keyakinan = (
        prob_berisiko
        if idx == 1
        else 1.0 - prob_berisiko
    )

    return {
        "device_id": device_id,
        "kelas": CLASS_NAMES[idx],
        "prob_berisiko": round(prob_berisiko, 4),
        "confidence": round(keyakinan, 4),
        "waktu": datetime.now().isoformat(timespec="seconds"),
    }


# =========================================================
# ENDPOINT UTAMA
# =========================================================

@app.get("/")
def halo():

    return {
        "pesan": "API RAIDAS jalan",
        "status": "aktif",
    }


# =========================================================
# ENDPOINT PREDIKSI GAMBAR
# =========================================================

@app.post("/predict")
async def predict(
    file: UploadFile = File(...),
    device_id: str = Form("esp32-01"),
):

    isi = await file.read()

    hasil = jalankan_prediksi(
        isi,
        device_id,
    )

    nama_simpan = ""
    path_gambar = ""

    # Simpan gambar dan hasil ke PostgreSQL lokal SC.
    try:

        nama_simpan, path_gambar = simpan_ke_postgres(
            hasil,
            isi,
            file.filename or "gambar.jpg",
        )

    except Exception as e:

        print(
            "Gagal simpan ke PostgreSQL lokal SC:",
            str(e),
        )

    # Buat URL gambar menggunakan IP laptop SC.
    url_gambar = (
        f"{SC_BASE_URL}/uploads/{nama_simpan}"
        if nama_simpan
        else ""
    )

    # Gabungkan seluruh data hasil prediksi.
    hasil_lengkap = {
        **hasil,
        "nama_file": nama_simpan,
        "path_gambar": path_gambar,
        "url_gambar": url_gambar,
        "threshold": THRESHOLD,
        "nama_model": NAMA_MODEL,
    }

    # Kirim hasil CNN ke Laravel Website.
    await kirim_ke_laravel(hasil_lengkap)

    return hasil_lengkap