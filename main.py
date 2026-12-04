import os
import uuid
from datetime import datetime
from pathlib import Path

import httpx
import numpy as np
import psycopg
import tensorflow as tf

from fastapi import FastAPI, File, Form, HTTPException, UploadFile
from fastapi.staticfiles import StaticFiles


# =========================================================
# KONFIGURASI RAIDAS CNN
# =========================================================

BASE_DIR = Path(__file__).resolve().parent

MODEL_PATH = Path(
    os.getenv(
        "MODEL_PATH",
        str(BASE_DIR / "notebook" / "models" / "raidas_mobilenetv2_3class.keras")
    )
).expanduser()

if not MODEL_PATH.is_absolute():
    MODEL_PATH = (BASE_DIR / MODEL_PATH).resolve()

UKURAN = (224, 224)

CLASS_NAMES = ["bersih", "kotor", "penuh"]

THRESHOLD = 0.5

PAKE_MOBILENET_PREPROCESS = True

DATABASE_URL = os.getenv("DATABASE_URL", "")

LARAVEL_URL = os.getenv(
    "LARAVEL_URL",
    "http://192.168.100.46:8000/api/hasil-klasifikasi",
)

RAIDAS_SC_API_KEY = os.getenv("RAIDAS_SC_API_KEY", "")

UPLOAD_DIR = Path(
    os.getenv(
        "UPLOAD_DIR",
        str(BASE_DIR / "uploads"),
    )
)

SC_BASE_URL = os.getenv(
    "SC_BASE_URL",
    "http://192.168.100.25:8000",
)

NAMA_MODEL = MODEL_PATH.stem


# =========================================================
# VALIDASI DAN LOAD MODEL
# =========================================================

if not MODEL_PATH.is_file():
    raise FileNotFoundError(
        f"Model tidak ditemukan: {MODEL_PATH}"
    )

UPLOAD_DIR.mkdir(parents=True, exist_ok=True)

model = tf.keras.models.load_model(str(MODEL_PATH))

print("========================================")
print("MODEL RAIDAS BERHASIL DIMUAT")
print("Nama model:", NAMA_MODEL)
print("Lokasi model:", MODEL_PATH)
print("Input shape:", model.input_shape)
print("Output shape:", model.output_shape)
print("Kelas:", CLASS_NAMES)
print("Preprocessing MobileNetV2:", PAKE_MOBILENET_PREPROCESS)
print("========================================")


# =========================================================
# INISIALISASI FASTAPI
# =========================================================

app = FastAPI(
    title="RAIDAS CNN Service",
    description="API klasifikasi kondisi drainase menggunakan MobileNetV2",
    version="1.0.0",
)

app.mount(
    "/uploads",
    StaticFiles(directory=str(UPLOAD_DIR)),
    name="uploads",
)


# =========================================================
# SIMPAN HASIL KE POSTGRESQL LOKAL SC
# =========================================================

def simpan_ke_postgres(
    data: dict,
    isi_gambar: bytes,
    nama_file: str,
) -> tuple[str, str]:

    if not DATABASE_URL:
        raise ValueError("DATABASE_URL belum dikonfigurasi.")

    waktu_dt = datetime.fromisoformat(data["waktu"])

    UPLOAD_DIR.mkdir(parents=True, exist_ok=True)

    nama_asli = Path(
        nama_file or "upload.jpg"
    ).name.replace(" ", "_")

    nama_simpan = (
        f"{waktu_dt.strftime('%Y%m%d_%H%M%S')}_"
        f"{uuid.uuid4().hex[:8]}_"
        f"{nama_asli}"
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

    try:
        with psycopg.connect(DATABASE_URL) as conn:
            with conn.cursor() as cur:
                cur.execute(query, nilai)

            conn.commit()

    except Exception:
        if path_file.exists():
            path_file.unlink()

        raise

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
            detail="File gambar kosong.",
        )

    try:
        img = tf.io.decode_image(
            isi_gambar,
            channels=3,
            expand_animations=False,
        )

        if int(tf.size(img).numpy()) == 0:
            raise ValueError("Gambar kosong.")

    except Exception:
        raise HTTPException(
            status_code=400,
            detail="File bukan gambar yang valid atau tidak dapat dibaca.",
        )

    # Resize gambar menjadi 224 x 224.
    img = tf.image.resize(
        img,
        UKURAN,
    )

    img_float = tf.cast(
        img,
        tf.float32,
    )

    # Preprocessing MobileNetV2.
    if PAKE_MOBILENET_PREPROCESS:
        img_float = tf.keras.applications.mobilenet_v2.preprocess_input(
            img_float
        )

    # Tambahkan dimensi batch.
    batch = tf.expand_dims(
        img_float,
        axis=0,
    )

    # Prediksi model.
    probs = model.predict(
        batch,
        verbose=0,
    )[0]

    if len(probs) != len(CLASS_NAMES):
        raise HTTPException(
            status_code=500,
            detail=(
                f"Jumlah output model ({len(probs)}) "
                f"tidak sesuai dengan jumlah kelas "
                f"({len(CLASS_NAMES)})."
            ),
        )

    # Ambil kelas dengan probabilitas tertinggi.
    idx = int(np.argmax(probs))

    kelas_prediksi = CLASS_NAMES[idx]

    keyakinan = float(probs[idx])

    # Probabilitas masing-masing kelas.
    prob_per_kelas = {
        nama: round(float(p), 4)
        for nama, p in zip(CLASS_NAMES, probs)
    }

    # Probabilitas risiko: Kotor + Penuh.
    prob_berisiko = float(
        probs[CLASS_NAMES.index("kotor")]
        + probs[CLASS_NAMES.index("penuh")]
    )

    print("\n========== RAIDAS PREDICTION ==========")
    print("Device ID:", device_id)
    print("Probabilitas Bersih:", float(probs[0]))
    print("Probabilitas Kotor :", float(probs[1]))
    print("Probabilitas Penuh :", float(probs[2]))
    print("Hasil klasifikasi  :", kelas_prediksi)
    print("Confidence         :", keyakinan)
    print("=======================================")

    return {
        "device_id": device_id,
        "kelas": kelas_prediksi,
        "prob_berisiko": round(prob_berisiko, 4),
        "probabilitas": prob_per_kelas,
        "confidence": round(keyakinan, 4),
        "waktu": datetime.now().isoformat(timespec="seconds"),
    }


# =========================================================
# ENDPOINT UTAMA
# =========================================================

@app.get("/")
def halo():

    return {
        "pesan": "API RAIDAS berjalan.",
        "status": "aktif",
        "classes": CLASS_NAMES,
        "model": NAMA_MODEL,
    }


# =========================================================
# ENDPOINT STATUS MODEL
# =========================================================

@app.get("/model-info")
def model_info():

    return {
        "nama_model": NAMA_MODEL,
        "lokasi_model": str(MODEL_PATH),
        "kelas": CLASS_NAMES,
        "ukuran_input": UKURAN,
        "threshold": THRESHOLD,
        "status": "model siap digunakan",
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

    if not isi:
        raise HTTPException(
            status_code=400,
            detail="File gambar kosong.",
        )

    # Jalankan klasifikasi CNN.
    hasil = jalankan_prediksi(
        isi,
        device_id,
    )

    nama_simpan = ""
    path_gambar = ""

    # Simpan gambar dan hasil prediksi ke PostgreSQL.
    try:
        nama_simpan, path_gambar = simpan_ke_postgres(
            hasil,
            isi,
            file.filename or "gambar.jpg",
        )

    except Exception as e:
        print(
            "Gagal menyimpan ke PostgreSQL lokal SC:",
            str(e),
        )

    # URL gambar dari laptop SC.
    url_gambar = (
        f"{SC_BASE_URL.rstrip('/')}/uploads/{nama_simpan}"
        if nama_simpan
        else ""
    )

    # Gabungkan data hasil prediksi.
    hasil_lengkap = {
        **hasil,
        "nama_file": nama_simpan,
        "path_gambar": path_gambar,
        "url_gambar": url_gambar,
        "threshold": THRESHOLD,
        "nama_model": NAMA_MODEL,
    }

    # Kirim hasil CNN ke Laravel.
    await kirim_ke_laravel(hasil_lengkap)

    return hasil_lengkap