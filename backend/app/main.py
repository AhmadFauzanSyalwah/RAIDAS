
import httpx

from datetime import datetime
from pathlib import Path
from contextlib import asynccontextmanager

from fastapi import FastAPI, HTTPException
from fastapi.responses import FileResponse

from app.services.camera_scheduler import (
    start_camera_scheduler,
    stop_camera_scheduler
)


# ==========================================
# 1. KONFIGURASI ESP32
# ==========================================

ESP32_CAMERA_URL = "http://192.168.100.159"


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
# 3. PENGAMBILAN DAN PENYIMPANAN GAMBAR
# ==========================================

async def capture_image():
    try:
        async with httpx.AsyncClient(timeout=30.0) as client:
            response = await client.get(
                f"{ESP32_CAMERA_URL}/capture"
            )

        response.raise_for_status()

        image_data = response.content

        # Validasi format JPEG
        if not image_data.startswith(b"\xff\xd8\xff"):
            raise HTTPException(
                status_code=502,
                detail="Respons ESP32 bukan gambar JPEG yang valid"
            )

        # Nama file unik berdasarkan waktu
        timestamp = datetime.now().strftime(
            "%Y%m%d_%H%M%S_%f"
        )

        filename = f"raidas_{timestamp}.jpg"

        # Simpan gambar
        image_path = IMAGE_DIR / filename
        image_path.write_bytes(image_data)

        return {
            "status": "success",
            "message": "Gambar berhasil diambil dan disimpan",
            "filename": filename,
            "storage_path": str(image_path),
            "content_type": "image/jpeg",
            "size_bytes": len(image_data)
        }

    except httpx.RequestError as error:
        raise HTTPException(
            status_code=503,
            detail=f"Gagal mengambil gambar dari ESP32: {str(error)}"
        )

    except OSError as error:
        raise HTTPException(
            status_code=500,
            detail=f"Gagal menyimpan gambar: {str(error)}"
        )


# ==========================================
# 4. LIFESPAN FASTAPI
# ==========================================

@asynccontextmanager
async def lifespan(app: FastAPI):

    # Aktifkan scheduler saat backend dimulai
    start_camera_scheduler(capture_image)

    print("RAIDAS Camera Scheduler aktif")
    print("Pengambilan gambar otomatis setiap 1 jam")

    yield

    # Hentikan scheduler saat backend dimatikan
    stop_camera_scheduler()

    print("RAIDAS Camera Scheduler dihentikan")


# ==========================================
# 5. INISIALISASI FASTAPI
# ==========================================

app = FastAPI(
    title="RAIDAS API",
    description="Backend IoT untuk sistem pemantauan drainase RAIDAS",
    version="1.0.0",
    lifespan=lifespan
)


# ==========================================
# 6. ENDPOINT UTAMA
# ==========================================

@app.get("/")
async def root():
    return {
        "message": "RAIDAS API is running",
        "version": "1.0.0"
    }


# ==========================================
# 7. PEMERIKSAAN KESEHATAN BACKEND
# ==========================================

@app.get("/health")
async def health_check():
    return {
        "status": "healthy",
        "service": "RAIDAS API"
    }


# ==========================================
# 8. PENGUJIAN KONEKSI KAMERA ESP32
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
# 9. ENDPOINT PENGAMBILAN GAMBAR MANUAL
# ==========================================

@app.get("/camera/capture")
async def manual_capture_image():
    return await capture_image()


# ==========================================
# 10. MENAMPILKAN GAMBAR YANG TERSIMPAN
# ==========================================

@app.get("/camera/images/{filename}")
async def get_camera_image(filename: str):

    # Validasi nama file
    if Path(filename).name != filename:
        raise HTTPException(
            status_code=400,
            detail="Nama file tidak valid"
        )

    image_path = IMAGE_DIR / filename

    # Periksa keberadaan gambar
    if not image_path.is_file():
        raise HTTPException(
            status_code=404,
            detail="Gambar tidak ditemukan"
        )

    # Kembalikan gambar dalam format JPEG
    return FileResponse(
        path=image_path,
        media_type="image/jpeg",
        filename=filename
    )
