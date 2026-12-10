import os
import uuid
from datetime import datetime
from pathlib import Path
from contextlib import asynccontextmanager
from io import BytesIO

import httpx
import numpy as np
import psycopg

from PIL import Image
from dotenv import load_dotenv

from fastapi import (
    FastAPI,
    File,
    Form,
    HTTPException,
    UploadFile,
)

from fastapi.staticfiles import StaticFiles
from pydantic import BaseModel
from starlette.concurrency import run_in_threadpool

from tensorflow.keras.models import load_model
from tensorflow.keras.applications.mobilenet_v2 import preprocess_input


# ============================================================
# 1. KONFIGURASI
# ============================================================

BASE_DIR = Path(__file__).resolve().parent

load_dotenv(BASE_DIR / ".env")

# Backend IoT milik anggota IoT
RAIDAS_BACKEND_URL = os.getenv(
    "RAIDAS_BACKEND_URL",
    "http://192.168.100.10:8001"
).rstrip("/")

# Path endpoint di backend IoT untuk meminta kamera capture.
# Bisa diganti lewat .env tanpa mengubah kode, misalnya:
# RAIDAS_CAMERA_PATH=/api/capture
RAIDAS_CAMERA_PATH = os.getenv(
    "RAIDAS_CAMERA_PATH",
    "/camera/request"
)

# Timeout diperbesar karena proses capture dan prediksi
# sebelumnya membutuhkan sekitar 27 detik.
RAIDAS_REQUEST_TIMEOUT = 90.0

# PostgreSQL
DATABASE_URL = os.getenv("DATABASE_URL")

# Model CNN
MODEL_PATH = os.getenv(
    "MODEL_PATH",
    str(
        BASE_DIR
        / "notebook"
        / "models"
        / "raidas_mobilenetv2_3class.keras"
    )
)

MODEL_NAME = Path(MODEL_PATH).stem

UKURAN = (224, 224)

CLASS_NAMES = [
    "bersih",
    "kotor",
    "penuh",
]

THRESHOLD = 0.5

PAKE_MOBILENET_PREPROCESS = True

# Penyimpanan gambar
UPLOAD_DIR = BASE_DIR / "uploads"
UPLOAD_DIR.mkdir(parents=True, exist_ok=True)


# ============================================================
# 2. MODEL REQUEST
# ============================================================

class TriggerRequest(BaseModel):
    device_id: str = "esp32-01"


# ============================================================
# 3. DATABASE POSTGRESQL
# ============================================================

def simpan_ke_postgres(
    data: dict,
    nama_file: str,
):

    if not DATABASE_URL:
        raise RuntimeError(
            "DATABASE_URL belum dikonfigurasi."
        )

    path_gambar = str(UPLOAD_DIR / nama_file)

    with psycopg.connect(DATABASE_URL) as conn:
        with conn.cursor() as cur:

            cur.execute(
                """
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
                VALUES (
                    %s, %s, %s, %s, %s,
                    %s, %s, %s, %s
                )
                """,
                (
                    data["device_id"],
                    data["kelas"],
                    data["prob_berisiko"],
                    data["confidence"],
                    THRESHOLD,
                    MODEL_NAME,
                    nama_file,
                    path_gambar,
                    data["waktu_prediksi"],
                )
            )

    print("[DATABASE] Hasil prediksi berhasil disimpan.")


# ============================================================
# 4. PREPROCESSING DAN PREDIKSI CNN
# ============================================================

def jalankan_prediksi(
    isi_gambar: bytes,
    model,
):

    try:
        gambar = Image.open(
            BytesIO(isi_gambar)
        ).convert("RGB")

        gambar = gambar.resize(UKURAN)

        gambar_array = np.array(
            gambar,
            dtype=np.float32
        )

        gambar_array = np.expand_dims(
            gambar_array,
            axis=0
        )

        if PAKE_MOBILENET_PREPROCESS:
            gambar_array = preprocess_input(
                gambar_array
            )
        else:
            gambar_array = gambar_array / 255.0

        hasil = model.predict(
            gambar_array,
            verbose=0
        )

        probabilitas = hasil[0]

        if len(probabilitas) != len(CLASS_NAMES):
            raise ValueError(
                "Jumlah output model tidak sesuai CLASS_NAMES."
            )

        indeks = int(np.argmax(probabilitas))

        kelas = CLASS_NAMES[indeks]

        # Kelas berisiko adalah kotor + penuh
        prob_berisiko = float(
            probabilitas[1] + probabilitas[2]
        )

        confidence = float(
            probabilitas[indeks]
        )

        waktu_prediksi = datetime.now().astimezone().isoformat(
            timespec="seconds"
        )

        return {
            "kelas": kelas,
            "prob_berisiko": prob_berisiko,
            "confidence": confidence,
            "waktu_prediksi": waktu_prediksi,
        }

    except Exception as error:
        raise RuntimeError(
            f"Gagal menjalankan prediksi: {str(error)}"
        )


# ============================================================
# 5. LIFESPAN FASTAPI
# ============================================================

@asynccontextmanager
async def lifespan(app: FastAPI):

    print("======================================")
    print(" RAIDAS CNN SERVICE")
    print("======================================")

    # HTTP client untuk komunikasi dengan backend IoT
    app.state.http = httpx.AsyncClient(
        timeout=httpx.Timeout(
            90.0,
            connect=10.0
        )
    )

    # Periksa model
    if not Path(MODEL_PATH).is_file():
        raise RuntimeError(
            f"Model CNN tidak ditemukan: {MODEL_PATH}"
        )

    # Muat model CNN
    app.state.model = load_model(MODEL_PATH)

    print("[CNN] Model berhasil dimuat.")
    print("[CNN] Model:", MODEL_NAME)

    print("[RAIDAS] Backend:", RAIDAS_BACKEND_URL)
    print("[RAIDAS] Path kamera:", RAIDAS_CAMERA_PATH)

    if DATABASE_URL:
        print("[DATABASE] DATABASE_URL tersedia.")
    else:
        print("[DATABASE] PERINGATAN: DATABASE_URL belum diatur.")

    print("======================================")

    yield

    await app.state.http.aclose()

    print("[CNN] Service dihentikan.")


# ============================================================
# 6. INISIALISASI FASTAPI
# ============================================================

app = FastAPI(
    title="RAIDAS CNN Service",
    description="Layanan klasifikasi gambar RAIDAS",
    version="3.0.0",
    lifespan=lifespan,
)


# ============================================================
# 7. STATIC FILES
# ============================================================

app.mount(
    "/uploads",
    StaticFiles(directory=str(UPLOAD_DIR)),
    name="uploads",
)


# ============================================================
# 8. ROOT / HEALTH CHECK
# ============================================================

@app.get("/")
async def root():

    return {
        "status": "healthy",
        "pesan": "API RAIDAS CNN berjalan",
        "model": MODEL_NAME,
    }


@app.get("/health")
async def health():

    return {
        "status": "healthy",
        "service": "RAIDAS CNN",
        "model": MODEL_NAME,
    }


# ============================================================
# 9. INFORMASI MODEL
# ============================================================

@app.get("/model-info")
async def model_info():

    return {
        "status": "success",
        "nama_model": MODEL_NAME,
        "classes": CLASS_NAMES,
        "ukuran_input": UKURAN,
        "threshold": THRESHOLD,
    }


# ============================================================
# 10. MEMINTA BACKEND IoT MENGAMBIL GAMBAR
# ============================================================

@app.post("/trigger-capture")
async def trigger_capture(req: TriggerRequest):

    device_id = req.device_id.strip()

    if not device_id:
        raise HTTPException(
            status_code=400,
            detail="Device ID tidak boleh kosong."
        )

    # [BARU] URL tujuan dibuat satu variabel supaya mudah dicetak
    url_tujuan = f"{RAIDAS_BACKEND_URL}{RAIDAS_CAMERA_PATH}"

    print("======================================")
    print("[REQUEST] Permintaan capture diterima.")
    print("[REQUEST] Device ID:", device_id)
    print("[REQUEST] Backend:", RAIDAS_BACKEND_URL)
    print("[REQUEST] URL tujuan:", url_tujuan)
    print("======================================")

    try:

        response = await app.state.http.post(
            url_tujuan,
            json={
                "device_id": device_id
            },
            timeout=RAIDAS_REQUEST_TIMEOUT,
        )

        response.raise_for_status()

        backend_result = response.json()

        print("[REQUEST] Backend berhasil merespons.")
        print("[REQUEST] Respons:", backend_result)

        return {
            "status": "success",
            "message": "Permintaan capture berhasil diteruskan.",
            "device_id": device_id,
            "backend_response": backend_result,
        }

    except httpx.ConnectError as error:

        print("[REQUEST] Backend tidak dapat dihubungi:", str(error))

        raise HTTPException(
            status_code=503,
            detail="RAIDAS Backend tidak dapat dihubungi."
        )

    except httpx.TimeoutException as error:

        print("[REQUEST] Backend timeout:", str(error))

        raise HTTPException(
            status_code=504,
            detail="RAIDAS Backend mengalami timeout."
        )

    except httpx.HTTPStatusError as error:

        # [BARU] Cetak URL dan isi respons backend untuk debugging
        print(
            "[REQUEST] Backend HTTP error:",
            error.response.status_code
        )
        print("[REQUEST] URL yang dipanggil:", error.request.url)
        print("[REQUEST] Isi respons backend:", error.response.text)

        raise HTTPException(
            status_code=502,
            detail=(
                "RAIDAS Backend memberikan HTTP error: "
                f"{error.response.status_code} "
                f"pada {error.request.url}"
            )
        )

    except ValueError as error:

        print("[REQUEST] Respons backend bukan JSON:", str(error))

        raise HTTPException(
            status_code=502,
            detail="Respons RAIDAS Backend bukan JSON valid."
        )

    except httpx.RequestError as error:

        print("[REQUEST] Kesalahan komunikasi:", str(error))

        raise HTTPException(
            status_code=502,
            detail="Terjadi kesalahan komunikasi dengan backend."
        )


# ============================================================
# 11. MENERIMA DAN MEMPROSES GAMBAR
# ============================================================

@app.post("/predict")
async def predict(
    file: UploadFile = File(...),
    device_id: str = Form("esp32-01"),
):

    device_id = device_id.strip()

    if not device_id:
        raise HTTPException(
            status_code=400,
            detail="Device ID tidak boleh kosong."
        )

    if file.content_type not in (
        "image/jpeg",
        "image/jpg",
        "image/png",
    ):
        raise HTTPException(
            status_code=400,
            detail="Format file harus JPEG atau PNG."
        )

    isi_gambar = await file.read()

    if not isi_gambar:
        raise HTTPException(
            status_code=400,
            detail="File gambar kosong."
        )

    if len(isi_gambar) > 10 * 1024 * 1024:
        raise HTTPException(
            status_code=413,
            detail="Ukuran gambar melebihi 10 MB."
        )

    # Nama file unik
    ekstensi = (
        ".png"
        if file.content_type == "image/png"
        else ".jpg"
    )

    nama_file = (
        f"raidas_{datetime.now().strftime('%Y%m%d_%H%M%S')}_"
        f"{uuid.uuid4().hex[:8]}{ekstensi}"
    )

    path_gambar = UPLOAD_DIR / nama_file

    try:

        # Simpan gambar di folder CNN
        path_gambar.write_bytes(isi_gambar)

        print("======================================")
        print("[UPLOAD] Gambar diterima:", nama_file)
        print("[UPLOAD] Device:", device_id)
        print("[UPLOAD] Ukuran:", len(isi_gambar), "bytes")

        # Prediksi CNN
        hasil = await run_in_threadpool(
            jalankan_prediksi,
            isi_gambar,
            app.state.model,
        )

        data = {
            "device_id": device_id,
            "kelas": hasil["kelas"],
            "prob_berisiko": hasil["prob_berisiko"],
            "confidence": hasil["confidence"],
            "waktu_prediksi": hasil["waktu_prediksi"],
        }

        # Simpan hasil ke PostgreSQL
        database_status = "success"
        database_error = None

        try:

            await run_in_threadpool(
                simpan_ke_postgres,
                data,
                nama_file,
            )

        except Exception as error:

            database_status = "failed"
            database_error = str(error)

            print(
                "[DATABASE] Gagal menyimpan:",
                database_error
            )

        print("[CNN] Kelas:", hasil["kelas"])
        print(
            "[CNN] Probabilitas berisiko:",
            hasil["prob_berisiko"]
        )
        print("[CNN] Confidence:", hasil["confidence"])
        print("[DATABASE] Status:", database_status)
        print("======================================")

        return {
            "status": "success",
            "message": "Prediksi gambar berhasil diproses.",

            "device_id": device_id,

            "kelas": hasil["kelas"],
            "prob_berisiko": hasil["prob_berisiko"],
            "confidence": hasil["confidence"],
            "threshold": THRESHOLD,

            "nama_model": MODEL_NAME,
            "nama_file": nama_file,

            "path_gambar": f"/uploads/{nama_file}",

            "waktu_prediksi": hasil["waktu_prediksi"],

            "database_status": database_status,
            "database_error": database_error,
        }

    except RuntimeError as error:

        raise HTTPException(
            status_code=500,
            detail=str(error)
        )

    except OSError as error:

        raise HTTPException(
            status_code=500,
            detail=f"Gagal menyimpan gambar: {str(error)}"
        )