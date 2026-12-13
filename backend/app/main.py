
from datetime import datetime
from contextlib import asynccontextmanager
from pathlib import Path
from zoneinfo import ZoneInfo
import uuid

import httpx

from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field

from app.services.camera_scheduler import (
    start_camera_scheduler,
    stop_camera_scheduler,
    update_camera_interval,
    camera_scheduler,
    ALLOWED_INTERVALS,
    DEFAULT_INTERVAL,
    CAMERA_JOB_ID,
)


# ============================================================
# 1. KONFIGURASI RAIDAS
# ============================================================

ESP32_CAMERA_URL = "http://192.168.100.159"

CNN_SERVER_URL = "http://192.168.100.25:8000"
CNN_PREDICT_URL = f"{CNN_SERVER_URL}/predict"

DEVICE_ID = "esp32-01"

REQUEST_TIMEOUT = 60.0

TIMEZONE = ZoneInfo("Asia/Makassar")

# Penyimpanan gambar lokal backend
BASE_DIR = Path(__file__).resolve().parent.parent
IMAGE_DIR = BASE_DIR / "storage" / "images"
IMAGE_DIR.mkdir(parents=True, exist_ok=True)


# ============================================================
# 2. MODEL REQUEST
# ============================================================

class CaptureRequest(BaseModel):
    device_id: str = DEVICE_ID


class IntervalRequest(BaseModel):
    interval_seconds: int = Field(
        description="Pilihan: 10, 1800, 3600, atau 7200"
    )


# ============================================================
# 3. FUNGSI UTAMA CAPTURE
# ============================================================

async def proses_capture(device_id: str):

    device_id = device_id.strip()

    if not device_id:
        raise ValueError("Device ID tidak boleh kosong.")

    print("======================================")
    print("[REQUEST] Permintaan capture")
    print("[REQUEST] Device ID:", device_id)
    print("[REQUEST] Waktu:", datetime.now(TIMEZONE).isoformat())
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

    except httpx.ConnectError as error:
        raise RuntimeError(
            "ESP32 tidak dapat dihubungi."
        ) from error

    except httpx.TimeoutException as error:
        raise RuntimeError(
            "ESP32 timeout saat mengambil gambar."
        ) from error

    except httpx.HTTPStatusError as error:
        raise RuntimeError(
            f"ESP32 memberikan HTTP error: "
            f"{error.response.status_code}"
        ) from error

    isi_gambar = camera_response.content

    if not isi_gambar:
        raise RuntimeError(
            "ESP32 mengembalikan gambar kosong."
        )

    if not isi_gambar.startswith(b"\xff\xd8\xff"):
        raise RuntimeError(
            "Data dari ESP32 bukan gambar JPEG valid."
        )

    print(
        "[CAMERA] Gambar berhasil diterima:",
        len(isi_gambar),
        "bytes"
    )

    # --------------------------------------------------------
    # B. MENYIMPAN GAMBAR DI BACKEND
    # --------------------------------------------------------

    waktu_file = datetime.now(TIMEZONE).strftime(
        "%Y%m%d_%H%M%S_%f"
    )

    nama_file = (
        f"raidas_{waktu_file}_{uuid.uuid4().hex[:6]}.jpg"
    )

    path_gambar = IMAGE_DIR / nama_file

    try:
        path_gambar.write_bytes(isi_gambar)

    except OSError as error:
        raise RuntimeError(
            f"Gagal menyimpan gambar: {error}"
        ) from error

    print("[STORAGE] Gambar disimpan:", path_gambar)

    # --------------------------------------------------------
    # C. MENGIRIM GAMBAR KE CNN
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

    except httpx.ConnectError as error:
        raise RuntimeError(
            f"Server CNN tidak dapat dihubungi. "
            f"Gambar lokal: {nama_file}"
        ) from error

    except httpx.TimeoutException as error:
        raise RuntimeError(
            f"Server CNN mengalami timeout. "
            f"Gambar lokal: {nama_file}"
        ) from error

    except httpx.HTTPStatusError as error:
        raise RuntimeError(
            f"Server CNN HTTP {error.response.status_code}: "
            f"{error.response.text[:1000]}"
        ) from error

    except ValueError as error:
        raise RuntimeError(
            "Respons CNN bukan JSON valid."
        ) from error

    print("[CNN] Gambar berhasil dikirim.")
    print("[CNN] Kelas:", cnn_result.get("kelas"))
    print("[CNN] Confidence:", cnn_result.get("confidence"))

    print("======================================")
    print("[RAIDAS] PROSES CAPTURE SELESAI")
    print("======================================")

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
        "processed_at": datetime.now(TIMEZONE).isoformat(
            timespec="seconds"
        ),
    }


# ============================================================
# 4. FUNGSI CAPTURE OTOMATIS SCHEDULER
# ============================================================

async def capture_otomatis():

    print("[SCHEDULER] Waktu capture otomatis tiba.")

    try:
        hasil = await proses_capture(DEVICE_ID)

        print(
            "[SCHEDULER] Capture otomatis berhasil:",
            hasil["camera"]["nama_file"]
        )

    except Exception as error:
        print("[SCHEDULER] Capture otomatis gagal:", str(error))


# ============================================================
# 5. LIFESPAN FASTAPI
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
    print("Timezone: Asia/Makassar")
    print("Port Backend: 8001")

    # Menjalankan scheduler
    start_camera_scheduler(capture_otomatis)

    print("======================================")

    yield

    # Menghentikan scheduler dan HTTP client
    stop_camera_scheduler()
    await app.state.http.aclose()

    print("[BACKEND] Backend RAIDAS dihentikan.")


# ============================================================
# 6. INISIALISASI FASTAPI
# ============================================================

app = FastAPI(
    title="RAIDAS Camera Backend",
    description=(
        "Backend pengambilan gambar ESP32, "
        "penjadwalan otomatis, dan integrasi CNN."
    ),
    version="3.0.0",
    lifespan=lifespan,
)


# ============================================================
# 7. ROOT
# ============================================================

@app.get("/")
async def root():

    return {
        "status": "healthy",
        "service": "RAIDAS Camera Backend",
        "version": "3.0.0",
    }


# ============================================================
# 8. HEALTH CHECK
# ============================================================

@app.get("/health")
async def health():

    job = camera_scheduler.get_job(CAMERA_JOB_ID)

    return {
        "status": "healthy",
        "service": "RAIDAS Camera Backend",
        "device_id": DEVICE_ID,
        "esp32_camera": ESP32_CAMERA_URL,
        "cnn_server": CNN_SERVER_URL,
        "scheduler_running": camera_scheduler.running,
        "scheduler_active": job is not None,
        "next_capture": (
            job.next_run_time.isoformat()
            if job and job.next_run_time
            else None
        ),
    }


# ============================================================
# 9. CAPTURE MANUAL / PERMINTAAN DARI WEBSITE ATAU CNN
# ============================================================

@app.post("/camera/request")
async def receive_capture_request(req: CaptureRequest):

    try:
        return await proses_capture(req.device_id)

    except ValueError as error:
        raise HTTPException(
            status_code=400,
            detail=str(error)
        )

    except RuntimeError as error:
        raise HTTPException(
            status_code=502,
            detail=str(error)
        )


# ============================================================
# 10. MENGUBAH INTERVAL CAPTURE
# ============================================================

@app.put("/camera/interval")
async def change_camera_interval(req: IntervalRequest):

    try:
        hasil = update_camera_interval(
            req.interval_seconds
        )

        return {
            "status": "success",
            "message": "Interval capture berhasil diperbarui.",
            **hasil
        }

    except ValueError as error:
        raise HTTPException(
            status_code=400,
            detail=str(error)
        )

    except RuntimeError as error:
        raise HTTPException(
            status_code=503,
            detail=str(error)
        )


# ============================================================
# 11. MELIHAT STATUS INTERVAL
# ============================================================

@app.get("/camera/interval")
async def get_camera_interval():

    job = camera_scheduler.get_job(CAMERA_JOB_ID)

    if job is None:
        return {
            "scheduler_running": camera_scheduler.running,
            "scheduler_active": False,
            "interval_options": ALLOWED_INTERVALS,
        }

    trigger = job.trigger

    interval_seconds = int(
        trigger.interval.total_seconds()
    )

    return {
        "scheduler_running": camera_scheduler.running,
        "scheduler_active": True,
        "interval_seconds": interval_seconds,
        "interval_label": ALLOWED_INTERVALS.get(
            interval_seconds,
            "Tidak diketahui"
        ),
        "next_capture": (
            job.next_run_time.isoformat()
            if job.next_run_time
            else None
        ),
    }
