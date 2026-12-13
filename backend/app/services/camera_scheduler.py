
from apscheduler.schedulers.asyncio import AsyncIOScheduler
from apscheduler.triggers.interval import IntervalTrigger
from zoneinfo import ZoneInfo


# ==========================================
# 1. KONFIGURASI WAKTU
# ==========================================

TIMEZONE = ZoneInfo("Asia/Makassar")

# Semua interval menggunakan satuan detik
ALLOWED_INTERVALS = {
    10: "10 detik (Simulasi)",
    1800: "30 menit",
    3600: "1 jam",
    7200: "2 jam",
}

# Interval default: 1 jam
DEFAULT_INTERVAL = 3600

# ID job scheduler
CAMERA_JOB_ID = "raidas_camera_auto_capture"


# ==========================================
# 2. INISIALISASI SCHEDULER
# ==========================================

camera_scheduler = AsyncIOScheduler(
    timezone=TIMEZONE
)


# ==========================================
# 3. MEMULAI SCHEDULER
# ==========================================

def start_camera_scheduler(capture_function):
    """
    Memulai scheduler pengambilan gambar otomatis.
    Interval awal adalah 1 jam.
    """

    if camera_scheduler.running:
        return

    camera_scheduler.add_job(
        capture_function,
        trigger=IntervalTrigger(
            seconds=DEFAULT_INTERVAL,
            timezone=TIMEZONE
        ),
        id=CAMERA_JOB_ID,
        name="Pengambilan gambar otomatis RAIDAS",
        replace_existing=True,
        max_instances=1,
        coalesce=True,
        misfire_grace_time=30
    )

    camera_scheduler.start()

    print(
        "[SCHEDULER] Aktif. Interval awal:",
        ALLOWED_INTERVALS[DEFAULT_INTERVAL]
    )


# ==========================================
# 4. MENGUBAH INTERVAL
# ==========================================

def update_camera_interval(interval_seconds):
    """
    Mengubah interval pengambilan gambar.

    Pilihan:
    10 detik
    30 menit
    1 jam
    2 jam
    """

    if interval_seconds not in ALLOWED_INTERVALS:
        raise ValueError(
            "Interval harus 10 detik, 30 menit, 1 jam, atau 2 jam."
        )

    if not camera_scheduler.running:
        raise RuntimeError(
            "Scheduler kamera belum aktif."
        )

    job = camera_scheduler.get_job(CAMERA_JOB_ID)

    if job is None:
        raise RuntimeError(
            "Jadwal kamera belum diinisialisasi."
        )

    camera_scheduler.reschedule_job(
        CAMERA_JOB_ID,
        trigger=IntervalTrigger(
            seconds=interval_seconds,
            timezone=TIMEZONE
        )
    )

    print(
        "[SCHEDULER] Interval diperbarui:",
        ALLOWED_INTERVALS[interval_seconds]
    )

    return {
        "interval_seconds": interval_seconds,
        "interval_minutes": (
            interval_seconds // 60
            if interval_seconds >= 60
            else None
        ),
        "interval_label": ALLOWED_INTERVALS[interval_seconds]
    }


# ==========================================
# 5. MENGHENTIKAN SCHEDULER
# ==========================================

def stop_camera_scheduler():
    """
    Menghentikan scheduler ketika backend dimatikan.
    """

    if camera_scheduler.running:
        camera_scheduler.shutdown(wait=False)

        print("[SCHEDULER] Scheduler kamera dihentikan.")
