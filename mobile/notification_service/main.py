import logging
import threading
from pathlib import Path
from logging.handlers import RotatingFileHandler

from app.firebase_listener import listen_raidas
from app.classification import classify_snapshot
from app.fcm_sender import send_status_notification


# ==================================================
# KONFIGURASI
# ==================================================

# True = validasi FCM tanpa mengirim notifikasi.
# Jangan ubah menjadi False sebelum mendapat izin pengujian.
DRY_RUN_FCM = False

LOG_DIR = Path(__file__).resolve().parent / "logs"
LOG_DIR.mkdir(parents=True, exist_ok=True)

LOG_FILE = LOG_DIR / "raidas_notifications.log"

LOG_FORMAT = "%(asctime)s | %(levelname)s | %(message)s"


# ==================================================
# LOGGING
# ==================================================

console_handler = logging.StreamHandler()
console_handler.setFormatter(logging.Formatter(LOG_FORMAT))

file_handler = RotatingFileHandler(
    LOG_FILE,
    maxBytes=1_000_000,
    backupCount=5,
    encoding="utf-8",
)
file_handler.setFormatter(logging.Formatter(LOG_FORMAT))

logging.basicConfig(
    level=logging.INFO,
    handlers=[
        console_handler,
        file_handler,
    ],
)

logger = logging.getLogger("raidas_notification")


# ==================================================
# STATUS SEBELUMNYA
# ==================================================

previous_status = None
initialized = False


# ==================================================
# PEMROSESAN SNAPSHOT REALTIME
# ==================================================

def process_snapshot(snapshot: dict) -> None:
    global previous_status, initialized

    result = classify_snapshot(snapshot)

    if not result["valid"]:
        logger.warning(
            "Klasifikasi belum valid: %s",
            result["reason"],
        )
        return

    current_status = result["status"]
    components = result["components"]

    # Status pertama hanya menjadi acuan awal.
    # Tidak mengirim notifikasi saat layanan baru dimulai.
    if not initialized:
        previous_status = current_status
        initialized = True

        logger.info(
            "Status awal RAIDAS: %s | Komponen: %s",
            current_status,
            components,
        )
        return

    # Tidak mengirim ulang jika status tidak berubah.
    if current_status == previous_status:
        logger.info(
            "Status tetap %s | Komponen: %s",
            current_status,
            components,
        )
        return

    logger.warning(
        "PERUBAHAN STATUS RAIDAS: %s -> %s | Komponen: %s",
        previous_status,
        current_status,
        components,
    )

    # Validasi pesan FCM dalam mode dry-run.
    try:
        send_status_notification(
            previous_status=previous_status,
            current_status=current_status,
            components=components,
            dry_run=DRY_RUN_FCM,
        )

    except Exception:
        logger.exception(
            "Validasi/pengiriman FCM gagal. "
            "Status sebelumnya tetap dipertahankan."
        )
        return

    # Perbarui status hanya setelah proses berhasil.
    previous_status = current_status


# ==================================================
# PROGRAM UTAMA
# ==================================================

def main() -> None:
    logger.info("Memulai layanan notifikasi RAIDAS Python...")
    logger.info("Mode FCM dry-run: %s", DRY_RUN_FCM)

    listener = listen_raidas(process_snapshot)

    logger.info("Listener RTDB aktif.")
    logger.info("Topik FCM: raidas_warga")
    logger.info("Log tersimpan di: %s", LOG_FILE)
    logger.info("Tekan Ctrl+C untuk menghentikan layanan.")

    try:
        threading.Event().wait()

    except KeyboardInterrupt:
        logger.info("Layanan dihentikan oleh pengguna.")

    finally:
        listener.close()
        logger.info("Listener Firebase ditutup.")


if __name__ == "__main__":
    main()
