
from datetime import datetime
from contextlib import asynccontextmanager
from pathlib import Path
import uuid

import httpx

from fastapi import FastAPI, HTTPException
from pydantic import BaseModel


# ============================================================
# 1. KONFIGURASI RAIDAS
# ============================================================

ESP32_CAMERA_URL = "http://192.168.100.159"

CNN_SERVER_URL = "http://192.168.100.25:8000"

CNN_PREDICT_URL = f"{CNN_SERVER_URL}/predict"

DEVICE_ID = "esp32-01"

REQUEST_TIMEOUT = 60.0

# Penyimpanan gambar lokal backend
BASE_DIR = Path(__file__).resolve().parent.parent

IMAGE_DIR = BASE_DIR / "storage" / "images"
IMAGE_DIR.mkdir(parents=True, exist_ok=True)


# ============================================================
# 2. MODEL REQUEST
# ============================================================

class CaptureRequest(BaseModel):
    device_id: str = DEVICE_ID


# ============================================================
# 3. LIFESPAN FASTAPI
# ============================================================

@asynccontextmanager
async def lifespan(app: FastAPI):

    app.state.http = httpx.AsyncClient(
        timeout=httpx.Timeout(
            REQUEST_TIMEOUT,
            connect=10.0
        )
    )

    print("======================================")
    print(" RAIDAS CAMERA BACKEND AKTIF")
    print("======================================")
    print("ESP32 Camera:", ESP32_CAMERA_URL)
    print("CNN Server:", CNN_SERVER_URL)
    print("Device ID:", DEVICE_ID)
    print("Port Backend: 8001")
    print("======================================")

    yield

    await app.state.http.aclose()


# ============================================================
# 4. INISIALISASI FASTAPI
# ============================================================

app = FastAPI(
    title="RAIDAS Camera Backend",
    description="Backend pengambilan dan pengiriman gambar RAIDAS",
    version="2.0.0",
    lifespan=lifespan,
)


# ============================================================
# 5. ROOT
# ============================================================

@app.get("/")
async def root():

    return {
        "status": "healthy",
        "service": "RAIDAS Camera Backend",
        "version": "2.0.0",
    }


# ============================================================
# 6. HEALTH CHECK
# ============================================================

@app.get("/health")
async def health():

    return {
        "status": "healthy",
        "service": "RAIDAS Camera Backend",
        "device_id": DEVICE_ID,
        "esp32_camera": ESP32_CAMERA_URL,
        "cnn_server": CNN_SERVER_URL,
    }


# ============================================================
# 7. MENERIMA PERMINTAAN, CAPTURE, DAN KIRIM KE CNN
# ============================================================

@app.post("/camera/request")
async def receive_capture_request(req: CaptureRequest):

    device_id = req.device_id.strip()

    if not device_id:
        raise HTTPException(
            status_code=400,
            detail="Device ID tidak boleh kosong.",
        )

    print("======================================")
    print("[REQUEST] Permintaan diterima")
    print("[REQUEST] Device ID:", device_id)
    print("[REQUEST] Waktu:", datetime.now().isoformat())
    print("======================================")

    # --------------------------------------------------------
    # A. MEMINTA GAMBAR DARI ESP32
    # --------------------------------------------------------

    print("[CAMERA] Meminta gambar dari ESP32...")

    try:

        camera_response = await app.state.http.get(
            f"{ESP32_CAMERA_URL}/capture"
        )

        camera_response.raise_for_status()

    except httpx.ConnectError:

        raise HTTPException(
            status_code=503,
            detail="ESP32 tidak dapat dihubungi.",
        )

    except httpx.TimeoutException:

        raise HTTPException(
            status_code=504,
            detail="ESP32 mengalami timeout saat mengambil gambar.",
        )

    except httpx.HTTPStatusError as error:

        raise HTTPException(
            status_code=502,
            detail=(
                "ESP32 memberikan HTTP error: "
                f"{error.response.status_code}"
            ),
        )

    isi_gambar = camera_response.content

    if not isi_gambar:

        raise HTTPException(
            status_code=502,
            detail="ESP32 mengembalikan gambar kosong.",
        )

    if not isi_gambar.startswith(b"\xff\xd8\xff"):

        raise HTTPException(
            status_code=502,
            detail="Data dari ESP32 bukan gambar JPEG yang valid.",
        )

    print(
        "[CAMERA] Gambar berhasil diterima:",
        len(isi_gambar),
        "bytes"
    )

    # --------------------------------------------------------
    # B. MENYIMPAN GAMBAR DI BACKEND
    # --------------------------------------------------------

    waktu_file = datetime.now().strftime(
        "%Y%m%d_%H%M%S_%f"
    )

    nama_file = (
        f"raidas_{waktu_file}_{uuid.uuid4().hex[:6]}.jpg"
    )

    path_gambar = IMAGE_DIR / nama_file

    try:

        path_gambar.write_bytes(isi_gambar)

    except OSError as error:

        raise HTTPException(
            status_code=500,
            detail=f"Gagal menyimpan gambar: {str(error)}",
        )

    print("[STORAGE] Gambar disimpan:", path_gambar)

    # --------------------------------------------------------
    # C. MENGIRIM GAMBAR KE CNN TEMAN
    # --------------------------------------------------------

    print("[CNN] Mengirim gambar ke server CNN...")

    try:

        cnn_response = await app.state.http.post(
            CNN_PREDICT_URL,

            files={
                "file": (
                    nama_file,
                    isi_gambar,
                    "image/jpeg"
                )
            },

            data={
                "device_id": device_id
            },
        )

        cnn_response.raise_for_status()

        cnn_result = cnn_response.json()

    except httpx.ConnectError:

        raise HTTPException(
            status_code=503,
            detail={
                "message": "Server CNN tidak dapat dihubungi.",
                "nama_file": nama_file,
                "path_gambar": str(path_gambar),
            },
        )

    except httpx.TimeoutException:

        raise HTTPException(
            status_code=504,
            detail={
                "message": "Server CNN mengalami timeout.",
                "nama_file": nama_file,
                "path_gambar": str(path_gambar),
            },
        )

    except httpx.HTTPStatusError as error:

        raise HTTPException(
            status_code=502,
            detail={
                "message": "Server CNN memberikan HTTP error.",
                "cnn_status_code": error.response.status_code,
                "cnn_response": error.response.text[:1000],
                "nama_file": nama_file,
                "path_gambar": str(path_gambar),
            },
        )

    except ValueError:

        raise HTTPException(
            status_code=502,
            detail="Respons server CNN bukan JSON valid.",
        )

    print("[CNN] Gambar berhasil dikirim.")
    print("[CNN] Kelas:", cnn_result.get("kelas"))
    print("[CNN] Confidence:", cnn_result.get("confidence"))

    print("======================================")
    print("[RAIDAS] PROSES CAPTURE SELESAI")
    print("======================================")

    # --------------------------------------------------------
    # D. RESPONS AKHIR
    # --------------------------------------------------------

    return {
        "status": "success",
        "message": "Gambar berhasil diambil dan dikirim ke CNN.",

        "device_id": device_id,

        "camera": {
            "status": "success",
            "nama_file": nama_file,
            "ukuran_bytes": len(isi_gambar),
            "path_gambar": str(path_gambar),
        },

        "cnn": cnn_result,

        "processed_at": datetime.now().isoformat(
            timespec="seconds"
        ),
    }
