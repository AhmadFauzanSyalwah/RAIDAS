import logging
import os
from typing import Callable, Any

import firebase_admin
from firebase_admin import credentials, db
from dotenv import load_dotenv


load_dotenv()

logger = logging.getLogger(__name__)

RTDB_PATH = "/RAIDAS"


def initialize_firebase():
    """
    Menginisialisasi Firebase Admin SDK menggunakan
    konfigurasi dari file .env.
    """
    database_url = os.getenv("FIREBASE_DATABASE_URL")
    credentials_path = os.getenv("FIREBASE_CREDENTIALS_PATH")

    if not database_url:
        raise RuntimeError(
            "FIREBASE_DATABASE_URL belum diatur pada file .env"
        )

    if not credentials_path:
        raise RuntimeError(
            "FIREBASE_CREDENTIALS_PATH belum diatur pada file .env"
        )

    if not os.path.isfile(credentials_path):
        raise FileNotFoundError(
            f"File kredensial Firebase tidak ditemukan: {credentials_path}"
        )

    try:
        app = firebase_admin.get_app()
    except ValueError:
        credential = credentials.Certificate(credentials_path)

        app = firebase_admin.initialize_app(
            credential,
            {
                "databaseURL": database_url
            }
        )

    logger.info("Firebase Admin SDK berhasil diinisialisasi.")
    return app


def listen_raidas(on_snapshot: Callable[[dict[str, Any]], None]):
    """
    Memantau perubahan realtime pada node /RAIDAS.

    Setiap event akan mengambil snapshot terbaru secara utuh,
    kemudian meneruskannya ke fungsi pemroses.
    """
    initialize_firebase()

    reference = db.reference(RTDB_PATH)

    def handle_event(event):
        try:
            snapshot = reference.get()

            if not isinstance(snapshot, dict):
                logger.warning(
                    "Snapshot /RAIDAS kosong atau bukan objek."
                )
                return

            logger.info(
                "Perubahan realtime diterima dari RTDB: %s",
                event.path
            )

            on_snapshot(snapshot)

        except Exception:
            logger.exception(
                "Gagal membaca atau memproses perubahan RTDB."
            )

    logger.info("Memulai listener realtime pada %s", RTDB_PATH)

    return reference.listen(handle_event)
