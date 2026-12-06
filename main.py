import os
import uuid
from datetime import datetime
from pathlib import Path
from contextlib import asynccontextmanager

import httpx
import numpy as np
import psycopg

from PIL import Image
from io import BytesIO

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

from tensorflow.keras.models import load_model
from tensorflow.keras.applications.mobilenet_v2 import preprocess_input

from starlette.concurrency import run_in_threadpool


# ============================================================
# 1. KONFIGURASI PROYEK
# ============================================================

BASE_DIR = Path(__file__).resolve().parent

load_dotenv(BASE_DIR / ".env")

# ------------------------------------------------------------
# Model CNN
# ------------------------------------------------------------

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


# ------------------------------------------------------------
# Backend RAIDAS milik anggota IoT
# ------------------------------------------------------------

RAIDAS_BACKEND_URL = os.getenv(
    "RAIDAS_BACKEND_URL",
    "http://192.168.100.10:8001"
)

RAIDAS_REQUEST_TIMEOUT = 15.0


# ------------------------------------------------------------
# Database PostgreSQL
# ------------------------------------------------------------

DATABASE_URL = os.getenv("DATABASE_URL")


# ------------------------------------------------------------
# Laravel
# ------------------------------------------------------------

LARAVEL_URL = os.getenv(
    "LARAVEL_URL",
    "http://192.168.100.46:8080/api/hasil-klasifikasi"
)

RAIDAS_SC_API_KEY = os.getenv(
    "RAIDAS_SC_API_KEY",
    ""
)


# ------------------------------------------------------------
# Penyimpanan gambar
# ------------------------------------------------------------

UPLOAD_DIR = BASE_DIR / "uploads"

UPLOAD_DIR.mkdir(
    parents=True,
    exist_ok=True
)


# ============================================================
# 2. MODEL REQUEST
# ============================================================

class TriggerRequest(BaseModel):

    device_id: str = "esp32-01"


# ============================================================
# 3. FUNGSI DATABASE POSTGRESQL
# ============================================================

def simpan_ke_postgres(
    data: dict,
    isi_gambar: bytes,
    nama_file: str
):

    if not DATABASE_URL:
        raise RuntimeError(
            "DATABASE_URL belum dikonfigurasi."
        )

    path_gambar = str(
        UPLOAD_DIR / nama_file
    )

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

    print(
        "[DATABASE] Hasil prediksi berhasil disimpan."
    )


# ============================================================
# 4. FUNGSI PENGIRIMAN HASIL KE LARAVEL
# ============================================================

async def kirim_ke_laravel(data: dict):

    # Pemetaan kelas CNN ke status Laravel
    status = (
        "aman"
        if data["kelas"] == "bersih"
        else "berisiko"
    )

    payload = {
        "device_id": data["device_id"],
        "kelas": data["kelas"],
        "status": status,
        "prob_berisiko": data["prob_berisiko"],
        "confidence": data["confidence"],
        "nama_model": MODEL_NAME,
        "waktu_prediksi": data["waktu_prediksi"],
    }

    headers = {}

    if RAIDAS_SC_API_KEY:
        headers["X-RAIDAS-KEY"] = RAIDAS_SC_API_KEY

    try:

        response = await app.state.http.post(
            LARAVEL_URL,
            json=payload,
            headers=headers,
            timeout=30.0,
        )

        response.raise_for_status()

        print(
            "[LARAVEL] Hasil klasifikasi berhasil dikirim."
        )

        return {
            "status": "success",
            "response": response.text,
        }

    except httpx.HTTPError as error:

        print(
            "[LARAVEL] Gagal mengirim hasil:",
            str(error),
        )

        return {
            "status": "failed",
            "error": str(error),
        }


# ============================================================
# 5. FUNGSI PREPROCESSING DAN PREDIKSI CNN
# ============================================================

def jalankan_prediksi(
    isi_gambar: bytes,
    model
):

    try:

        gambar = Image.open(
            BytesIO(isi_gambar)
        ).convert("RGB")

        gambar = gambar.resize(
            UKURAN
        )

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

        indeks = int(
            np.argmax(probabilitas)
        )

        kelas = CLASS_NAMES[indeks]

        # Probabilitas kelas berisiko:
        # kotor + penuh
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
            "threshold": THRESHOLD,
            "waktu_prediksi": waktu_prediksi,
        }

    except Exception as error:

        raise RuntimeError(
            f"Gagal menjalankan prediksi: {str(error)}"
        )


# ============================================================
# 6. LIFESPAN FASTAPI
# ============================================================

@asynccontextmanager
async def lifespan(app: FastAPI):

    print("======================================")
    print(" RAIDAS CNN SERVICE")
    print("======================================")

    # HTTP client
    app.state.http = httpx.AsyncClient(
        timeout=30.0
    )

    # Memuat model CNN
    if not Path(MODEL_PATH).is_file():

        raise RuntimeError(
            f"Model CNN tidak ditemukan: {MODEL_PATH}"
        )

    app.state.model = load_model(
        MODEL_PATH
    )

    print("[CNN] Model berhasil dimuat.")
    print("[CNN] Model:", MODEL_NAME)

    print(
        "[RAIDAS] Backend:",
        RAIDAS_BACKEND_URL
    )

    print("[DATABASE] PostgreSQL dikonfigurasi.")

    print("======================================")

    yield

    await app.state.http.aclose()


# ============================================================
# 7. INISIALISASI FASTAPI
# ============================================================

app = FastAPI(
    title="RAIDAS CNN Service",
    description="Layanan klasifikasi gambar RAIDAS",
    version="2.0.0",
    lifespan=lifespan,
)


# ============================================================
# 8. STATIC FILES UPLOAD
# ============================================================

app.mount(
    "/uploads",
    StaticFiles(directory=str(UPLOAD_DIR)),
    name="uploads",
)


# ============================================================
# 9. ROOT
# ============================================================

@app.get("/")
async def root():

    return {
        "status": "healthy",
        "pesan": "API RAIDAS CNN berjalan",
        "model": MODEL_NAME,
    }


# ============================================================
# 10. INFORMASI MODEL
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
# 11. MENERUSKAN PERMINTAAN KE RAIDAS BACKEND
# ============================================================

@app.post("/trigger-capture")
async def trigger_capture(
    req: TriggerRequest
):

    device_id = req.device_id.strip()

    if not device_id:

        raise HTTPException(
            status_code=400,
            detail="Device ID tidak boleh kosong."
        )

    print("======================================")
    print("[REQUEST] Mengirim permintaan capture")
    print("[REQUEST] Device ID:", device_id)
    print("[REQUEST] Backend:", RAIDAS_BACKEND_URL)
    print("======================================")

    try:

        response = await app.state.http.post(
            f"{RAIDAS_BACKEND_URL}/camera/request",

            json={
                "device_id": device_id
            },

            timeout=RAIDAS_REQUEST_TIMEOUT,
        )

        response.raise_for_status()

        backend_result = response.json()

        print(
            "[REQUEST] Permintaan berhasil diteruskan."
        )

        print(
            "[REQUEST] Respons:",
            backend_result
        )

        return {
            "status": "success",
            "message": (
                "Permintaan berhasil diteruskan "
                "ke RAIDAS Backend."
            ),
            "device_id": device_id,
            "backend_response": backend_result,
        }

    except httpx.ConnectError:

        raise HTTPException(
            status_code=503,
            detail="RAIDAS Backend tidak dapat dihubungi."
        )

    except httpx.TimeoutException:

        raise HTTPException(
            status_code=504,
            detail="RAIDAS Backend mengalami timeout."
        )

    except httpx.HTTPStatusError as error:

        raise HTTPException(
            status_code=502,
            detail=(
                "RAIDAS Backend memberikan HTTP error: "
                f"{error.response.status_code}"
            )
        )

    except ValueError:

        raise HTTPException(
            status_code=502,
            detail="Respons RAIDAS Backend bukan JSON valid."
        )


# ============================================================
# 12. ENDPOINT PREDIKSI GAMBAR CNN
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

    # Validasi ukuran file maksimal 10 MB
    if len(isi_gambar) > 10 * 1024 * 1024:

        raise HTTPException(
            status_code=413,
            detail="Ukuran gambar melebihi 10 MB."
        )

    # Nama file unik untuk setiap gambar
    nama_file = (
        f"raidas_{datetime.now().strftime('%Y%m%d_%H%M%S')}_"
        f"{uuid.uuid4().hex[:8]}.jpg"
    )

    path_gambar = UPLOAD_DIR / nama_file

    try:

        # Simpan gambar
        path_gambar.write_bytes(
            isi_gambar
        )

        print(
            "[UPLOAD] Gambar diterima:",
            nama_file
        )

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

        # Simpan ke PostgreSQL
        database_status = "success"
        database_error = None

        try:

            await run_in_threadpool(
                simpan_ke_postgres,
                data,
                isi_gambar,
                nama_file,
            )

        except Exception as error:

            database_status = "failed"
            database_error = str(error)

            print(
                "[DATABASE] Gagal menyimpan:",
                database_error,
            )

        # Kirim hasil ke Laravel
        laravel_result = await kirim_ke_laravel(
            data
        )

        print("======================================")
        print("[CNN] Device:", device_id)
        print("[CNN] Kelas:", hasil["kelas"])
        print(
            "[CNN] Probabilitas berisiko:",
            hasil["prob_berisiko"]
        )
        print("[CNN] Confidence:", hasil["confidence"])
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

            "laravel_result": laravel_result,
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