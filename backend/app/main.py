
import httpx

from datetime import datetime
from pathlib import Path
from contextlib import asynccontextmanager

from fastapi import FastAPI, HTTPException
from fastapi.responses import FileResponse
from pydantic import BaseModel

from app.services.camera_scheduler import (
    ALLOWED_INTERVALS,
    DEFAULT_INTERVAL,
    CAMERA_JOB_ID,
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
# 3. MODEL REQUEST INTERVAL
# ==========================================

class CameraIntervalRequest(BaseModel):

    # Format baru: satuan detik
    interval_seconds: int | None = None

    # Format lama: satuan menit
    interval_minutes: int | None = None


# ==========================================
# 4. FUNGSI PENGAMBILAN GAMBAR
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
        # B. Validasi JPEG
        # --------------------------------------

        if not image_data.startswith(b"\xff\xd8\xff"):

            raise HTTPException(
                status_code=502,
                detail="Respons ESP32 bukan gambar JPEG yang valid"
            )

        # --------------------------------------
        # C. Nama file unik
        # --------------------------------------

        timestamp = datetime.now().strftime(
            "%Y%m%d_%H%M%S_%f"
        )

        filename = f"raidas_{timestamp}.jpg"

        # --------------------------------------
        # D. Simpan gambar
        # --------------------------------------

        image_path = IMAGE_DIR / filename

        image_path.write_bytes(image_data)

        print(
            f"[CAMERA] Gambar berhasil disimpan: {filename}"
        )

        # --------------------------------------
        # E. Kirim gambar ke CNN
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

            print("[CNN] Gambar berhasil dikirim")
            print("[CNN] Hasil prediksi:", cnn_result)

        except (httpx.HTTPError, ValueError) as error:

            cnn_error = str(error)

            print(
                "[CNN] Gagal mengirim gambar:",
                cnn_error
            )

        # --------------------------------------
        # F. Hasil pengambilan
        # --------------------------------------

        return {
            "status": "success",
            "message": "Gambar berhasil diambil dan disimpan",

            "device_id": CNN_DEVICE_ID,

            "filename": filename,
            "storage_path": str(image_path),

            "content_type": "image/jpeg",
            "size_bytes": len(image_data),

            "cnn_status": (
                "success"
                if cnn_result is not None
                else "failed"
            ),

            "cnn_result": cnn_result,
            "cnn_error": cnn_error
        }

    # ------------------------------------------
    # Penanganan error ESP32
    # ------------------------------------------

    except httpx.RequestError as error:

        raise HTTPException(
            status_code=503,
            detail=f"Gagal mengambil gambar dari ESP32: {str(error)}"
        )

    # ------------------------------------------
    # Penanganan error penyimpanan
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

    print("======================================")
    print(" RAIDAS CAMERA SCHEDULER AKTIF")
    print("======================================")
    print("Interval default: 1 jam")
    print("Pilihan: 5 detik, 30 menit, 1 jam, 2 jam")
    print("Zona waktu: Asia/Makassar")
    print("======================================")

    yield

    stop_camera_scheduler()


# ==========================================
# 6. INISIALISASI FASTAPI
# ==========================================

app = FastAPI(
    title="RAIDAS API",
    description="Backend IoT untuk sistem pemantauan drainase RAIDAS",
    version="1.1.0",
    lifespan=lifespan
)


# ==========================================
# 7. ENDPOINT UTAMA
# ==========================================

@app.get("/")
async def root():

    return {
        "message": "RAIDAS API is running",
        "version": "1.1.0"
    }


# ==========================================
# 8. HEALTH CHECK
# ==========================================

@app.get("/health")
async def health_check():

    return {
        "status": "healthy",
        "service": "RAIDAS API"
    }


# ==========================================
# 9. INFORMASI PILIHAN INTERVAL
# ==========================================

def get_available_intervals():

    return [
        {
            "seconds": seconds,
            "minutes": (
                seconds // 60
                if seconds >= 60
                else None
            ),
            "label": label
        }
        for seconds, label in ALLOWED_INTERVALS.items()
    ]


# ==========================================
# 10. GET PENGATURAN INTERVAL
# ==========================================

@app.get("/camera/interval")
async def get_camera_interval():

    job = camera_scheduler.get_job(
        CAMERA_JOB_ID
    )

    if job is None:

        raise HTTPException(
            status_code=503,
            detail="Scheduler kamera belum aktif"
        )

    current_seconds = int(
        job.trigger.interval.total_seconds()
    )

    return {
        "status": "success",

        "interval_seconds": current_seconds,

        "interval_minutes": (
            current_seconds // 60
            if current_seconds >= 60
            else None
        ),

        "interval_label": ALLOWED_INTERVALS.get(
            current_seconds,
            "Interval tidak dikenal"
        ),

        "available_intervals": get_available_intervals()
    }


# ==========================================
# 11. PUT PENGATURAN INTERVAL
# ==========================================

@app.put("/camera/interval")
async def change_camera_interval(
    request: CameraIntervalRequest
):

    # --------------------------------------
    # A. Pastikan hanya satu format dikirim
    # --------------------------------------

    if (
        request.interval_seconds is not None
        and request.interval_minutes is not None
    ):

        raise HTTPException(
            status_code=400,
            detail="Gunakan interval_seconds atau interval_minutes, bukan keduanya."
        )

    if (
        request.interval_seconds is None
        and request.interval_minutes is None
    ):

        raise HTTPException(
            status_code=400,
            detail="Interval pengambilan gambar wajib diisi."
        )

    # --------------------------------------
    # B. Konversi ke detik
    # --------------------------------------

    if request.interval_seconds is not None:

        interval_seconds = request.interval_seconds

    else:

        interval_seconds = request.interval_minutes * 60

    # --------------------------------------
    # C. Perbarui scheduler
    # --------------------------------------

    try:

        result = update_camera_interval(
            interval_seconds
        )

        print(
            "[API] Interval kamera diperbarui:",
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
# 12. PENGUJIAN KONEKSI ESP32
# ==========================================

@app.get("/camera/test")
async def test_camera():

    try:

        async with httpx.AsyncClient(timeout=10.0) as client:

            response = await client.get(
                ESP32_CAMERA_URL
            )

        response.raise_for_status()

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
# 13. PENGAMBILAN GAMBAR MANUAL
# ==========================================

@app.get("/camera/capture")
async def manual_capture_image():

    return await capture_image()


# ==========================================
# 14. MENAMPILKAN GAMBAR TERSIMPAN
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
