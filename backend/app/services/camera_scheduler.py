from apscheduler.schedulers.asyncio import AsyncIOScheduler
from zoneinfo import ZoneInfo


# Zona waktu Indonesia Tengah (WITA)
TIMEZONE = ZoneInfo("Asia/Makassar")


# Inisialisasi scheduler
camera_scheduler = AsyncIOScheduler(
    timezone=TIMEZONE
)


def start_camera_scheduler(capture_function):
    """
    Menjadwalkan pengambilan gambar kamera
    secara otomatis setiap 5 detik.
    """

    camera_scheduler.add_job(
        capture_function,
        trigger="interval",
        seconds=5,
        id="raidas_camera_test",
        name="Pengambilan gambar kamera RAIDAS setiap 5 detik",
        replace_existing=True,
        max_instances=1,
        coalesce=True
    )

    camera_scheduler.start()


def stop_camera_scheduler():
    """
    Menghentikan scheduler ketika backend dimatikan.
    """

    if camera_scheduler.running:
        camera_scheduler.shutdown(wait=False)
