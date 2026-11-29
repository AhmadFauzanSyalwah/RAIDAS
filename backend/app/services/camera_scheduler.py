
from apscheduler.schedulers.asyncio import AsyncIOScheduler
from apscheduler.triggers.interval import IntervalTrigger
from zoneinfo import ZoneInfo


# Zona waktu Indonesia Tengah (WITA)
TIMEZONE = ZoneInfo("Asia/Makassar")

# Pilihan interval pengambilan gambar (dalam menit)
ALLOWED_INTERVALS = {
    30: "30 menit",
    60: "1 jam",
    120: "2 jam",
}

# Interval default: 1 jam
DEFAULT_INTERVAL = 60

# Inisialisasi scheduler
camera_scheduler = AsyncIOScheduler(
    timezone=TIMEZONE
)


def start_camera_scheduler(capture_function):
    """
    Memulai pengambilan gambar otomatis.
    Interval awal menggunakan DEFAULT_INTERVAL.
    """

    camera_scheduler.add_job(
        capture_function,
        trigger=IntervalTrigger(
            minutes=DEFAULT_INTERVAL,
            timezone=TIMEZONE
        ),
        id="raidas_camera_auto_capture",
        name="Pengambilan gambar otomatis RAIDAS",
        replace_existing=True,
        max_instances=1,
        coalesce=True
    )

    if not camera_scheduler.running:
        camera_scheduler.start()


def update_camera_interval(interval_minutes):
    """
    Mengubah interval pengambilan gambar otomatis.
    Hanya menerima 30, 60, atau 120 menit.
    """

    if interval_minutes not in ALLOWED_INTERVALS:
        raise ValueError(
            "Interval harus 30, 60, atau 120 menit."
        )

    job = camera_scheduler.get_job(
        "raidas_camera_auto_capture"
    )

    if job is None:
        raise RuntimeError(
            "Jadwal kamera belum diinisialisasi."
        )

    camera_scheduler.reschedule_job(
        "raidas_camera_auto_capture",
        trigger=IntervalTrigger(
            minutes=interval_minutes,
            timezone=TIMEZONE
        )
    )

    return {
        "interval_minutes": interval_minutes,
        "interval_label": ALLOWED_INTERVALS[interval_minutes]
    }


def stop_camera_scheduler():
    """
    Menghentikan scheduler ketika backend dimatikan.
    """

    if camera_scheduler.running:
        camera_scheduler.shutdown(wait=False)
