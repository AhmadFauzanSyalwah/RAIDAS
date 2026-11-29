
import httpx

from datetime import datetime
from pathlib import Path
from contextlib import asynccontextmanager

from fastapi import FastAPI, HTTPException
from fastapi.responses import FileResponse
from pydantic import BaseModel

from app.services.camera_scheduler import (
    ALLOWED_INTERVALS,
    camera_scheduler,
    start_camera_scheduler,
    stop_camera_scheduler,
    update_camera_interval
)


# ==========================================
# 1. KONFIGURASI ESP32 DAN CNN
# ==========================================

ESP32_CAMERA_URL = "http://192.168.100.159"

CNN_API_URL = "http://192.168.100.25:8000/predict"

CNN_DEVICE_ID = "esp32-01"


# ==========================================
# 2. DIREKTORI PENYIMPANAN GAMBAR
# ==========================================

IMAGE_DIR = (
    Path(__file__).resolve().parent.parent
    / "storage"
    / "images"
)

IMAGE_DIR.mkdir(parents=True, exist_ok=True)


# ==========================================
# 3. MODEL REQUEST PENGATURAN INTERVAL
# ==========================================

class CameraIntervalRequest(BaseModel):
    interval_minutes: int


# ==========================================
# 4. PENGAMBILAN, PENYIMPANAN, DAN
#    PENGIRIMAN GAMBAR KE CNN
# ==========================================

async def capture_image():

    try:
        # --------------------------------------
        # A. Ambil gambar dari ESP32
        # --------------------------------------

        async with httpx.AsyncClient(timeout=30.0) as client:
            response = await client.get(
                f"{ESP32_CAMERA_URL}/capture"
            )

        response.raise_for_status()

        image_data = response.content

        # --------------------------------------
        # B. Validasi format JPEG
        # --------------------------------------

        if not image_data.startswith(b"\xff\xd8\xff"):
            raise HTTPException(
                status_code=502,
                detail="Respons ESP32 bukan gambar JPEG yang valid"
            )

        # --------------------------------------
        # C. Buat nama file unik
        # --------------------------------------

        timestamp = datetime.now().strftime(
            "%Y%m%d_%H%M%S_%f"
        )

        filename = f"raidas_{timestamp}.jpg"

        # --------------------------------------
        # D. Simpan gambar secara lokal
        # --------------------------------------

        image_path = IMAGE_DIR / filename

        image_path.write_bytes(image_data)

        print(f"Gambar berhasil disimpan: {filename}")

        # --------------------------------------
        # E. Kirim gambar ke backend CNN
        # --------------------------------------

        cnn_result = None
        cnn_error = None

        try:
            async with httpx.AsyncClient(timeout=60.0) as client:

                cnn_response = await client.post(
                    CNN_API_URL,

                    files={
                        "file": (
                            filename,
                            image_data,
                            "image/jpeg"
                        )
                    },

                    data={
                        "device_id": CNN_DEVICE_ID
                    }
                )

            cnn_response.raise_for_status()

            cnn_result = cnn_response.json()

            print("Gambar berhasil dikirim ke CNN")
            print("Hasil prediksi CNN:", cnn_result)

        except (httpx.HTTPError, ValueError) as error:

            cnn_error = str(error)

            print("Gagal mengirim gambar ke CNN:", cnn_error)

        # --------------------------------------
        # F. Kembalikan informasi pengambilan
        # --------------------------------------

        return {
            "status": "success",
            "message": "Gambar berhasil diambil dan disimpan",

            "filename": filename,
            "storage_path": str(image_path),

            "content_type": "image/jpeg",
            "size_bytes": len(image_data),

            "cnn_status": (
                "success" if cnn_result is not None
                else "failed"
            ),

            "cnn_result": cnn_result,
            "cnn_error": cnn_error
        }

    # ------------------------------------------
    # Penanganan error pengambilan ESP32
    # ------------------------------------------

    except httpx.RequestError as error:

        raise HTTPException(
            status_code=503,
            detail=f"Gagal mengambil gambar dari ESP32: {str(error)}"
        )

    # ------------------------------------------
    # Penanganan error penyimpanan lokal
    # ------------------------------------------

    except OSError as error:

        raise HTTPException(
            status_code=500,
            detail=f"Gagal menyimpan gambar: {str(error)}"
        )


# ==========================================
# 5. LIFESPAN FASTAPI
# ==========================================

@asynccontextmanager
async def lifespan(app: FastAPI):

    start_camera_scheduler(capture_image)

    print("RAIDAS Camera Scheduler aktif")
    print("Pengambilan gambar otomatis setiap 1 jam")

    yield

    stop_camera_scheduler()

    print("RAIDAS Camera Scheduler dihentikan")


# ==========================================
# 6. INISIALISASI FASTAPI
# ==========================================

app = FastAPI(
    title="RAIDAS API",
    description="Backend IoT untuk sistem pemantauan drainase RAIDAS",
    version="1.0.0",
    lifespan=lifespan
)


# ==========================================
# 7. ENDPOINT UTAMA
# ==========================================

@app.get("/")
async def root():

    return {
        "message": "RAIDAS API is running",
        "version": "1.0.0"
    }


# ==========================================
# 8. PEMERIKSAAN KESEHATAN BACKEND
# ==========================================

@app.get("/health")
async def health_check():

    return {
        "status": "healthy",
        "service": "RAIDAS API"
    }


# ==========================================
# 9. PENGATURAN INTERVAL KAMERA
# ==========================================

@app.get("/camera/interval")
async def get_camera_interval():

    job = camera_scheduler.get_job(
        "raidas_camera_auto_capture"
    )

    if job is None:
        raise HTTPException(
            status_code=503,
            detail="Scheduler kamera belum aktif"
        )

    current_interval = int(
        job.trigger.interval.total_seconds() / 60
    )

    return {
        "status": "success",
        "interval_minutes": current_interval,
        "interval_label": ALLOWED_INTERVALS[current_interval],
        "available_intervals": [
            {
                "minutes": minutes,
                "label": label
            }
            for minutes, label in ALLOWED_INTERVALS.items()
        ]
    }


@app.put("/camera/interval")
async def change_camera_interval(
    request: CameraIntervalRequest
):

    try:
        result = update_camera_interval(
            request.interval_minutes
        )

        print(
            "Interval kamera diperbarui:",
            result["interval_label"]
        )

        return {
            "status": "success",
            "message": "Interval kamera berhasil diperbarui",
            **result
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


# ==========================================
# 10. PENGUJIAN KONEKSI KAMERA ESP32
# ==========================================

@app.get("/camera/test")
async def test_camera():

    try:
        async with httpx.AsyncClient(timeout=10.0) as client:

            response = await client.get(ESP32_CAMERA_URL)

        return {
            "status": "connected",
            "esp32_status_code": response.status_code,
            "camera_url": ESP32_CAMERA_URL
        }

    except httpx.RequestError as error:

        raise HTTPException(
            status_code=503,
            detail=f"ESP32 tidak dapat dijangkau: {str(error)}"
        )


# ==========================================
# 11. ENDPOINT PENGAMBILAN GAMBAR MANUAL
# ==========================================

@app.get("/camera/capture")
async def manual_capture_image():

    return await capture_image()


# ==========================================
# 12. MENAMPILKAN GAMBAR YANG TERSIMPAN
# ==========================================

@app.get("/camera/images/{filename}")
async def get_camera_image(filename: str):

    if Path(filename).name != filename:

        raise HTTPException(
            status_code=400,
            detail="Nama file tidak valid"
        )

    image_path = IMAGE_DIR / filename

    if not image_path.is_file():

        raise HTTPException(
            status_code=404,
            detail="Gambar tidak ditemukan"
        )

    return FileResponse(
        path=image_path,
        media_type="image/jpeg",
        filename=filename
    )
