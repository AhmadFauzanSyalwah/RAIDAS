import os
from datetime import datetime
from pathlib import Path
import httpx
import psycopg
import tensorflow as tf
from fastapi import FastAPI, File, Form, HTTPException, UploadFile

MODEL_PATH = os.getenv("MODEL_PATH", "models/mobilenetv2_aman_berisiko.keras")
UKURAN = (224, 224)
CLASS_NAMES = ["aman", "berisiko"]
THRESHOLD = 0.5

DATABASE_URL = os.getenv("DATABASE_URL", "")
LARAVEL_URL = os.getenv("LARAVEL_URL", "")
UPLOAD_DIR = Path(os.getenv("UPLOAD_DIR", "uploads"))

app = FastAPI(title="RAIDAS CNN Service")
model = tf.keras.models.load_model(MODEL_PATH)


def simpan_ke_postgres(data: dict, isi_gambar: bytes, nama_file: str) -> None:
    """Simpan data pemantauan, gambar, dan hasil deteksi ke PostgreSQL."""
    waktu_dt = datetime.fromisoformat(data["waktu"])
    UPLOAD_DIR.mkdir(parents=True, exist_ok=True)

    nama_aman = Path(nama_file or "upload.jpg").name
    nama_simpan = f"{waktu_dt.strftime('%Y%m%d_%H%M%S')}_{nama_aman}"
    path_file = UPLOAD_DIR / nama_simpan
    path_file.write_bytes(isi_gambar)

    with psycopg.connect(DATABASE_URL) as conn:
        with conn.cursor() as cur:
            cur.execute(
                """
                INSERT INTO public.pemantauan (
                    waktu_pemantauan,
                    jenis_pemantauan,
                    waktu_diterima
                )
                VALUES (%s, %s, %s)
                RETURNING id_pemantauan
                """,
                (waktu_dt, f"kamera_{data['device_id']}", waktu_dt),
            )
            id_pemantauan = cur.fetchone()[0]

            cur.execute(
                """
                INSERT INTO public.gambar (
                    waktu_pengambilan,
                    path_gambar,
                    sumber_pengambilan,
                    id_pemantauan
                )
                VALUES (%s, %s, %s, %s)
                RETURNING id_gambar
                """,
                (waktu_dt, str(path_file).replace("\\", "/"), data["device_id"], id_pemantauan),
            )
            id_gambar = cur.fetchone()[0]

            cur.execute(
                """
                INSERT INTO public.penumpukan_sampah (
                    jumlah_objek,
                    tingkat_penumpukan,
                    hasil_deteksi,
                    confidence,
                    id_gambar
                )
                VALUES (%s, %s, %s, %s, %s)
                """,
                (
                    1 if data["kelas"] == "berisiko" else 0,
                    data["kelas"],
                    f"{data['kelas']} (prob_berisiko={data['prob_berisiko']})",
                    float(data["confidence"]),
                    id_gambar,
                ),
            )
        conn.commit()


async def kirim_ke_laravel(data: dict) -> None:
    if not LARAVEL_URL:
        return

    try:
        async with httpx.AsyncClient(timeout=5) as client:
            await client.post(LARAVEL_URL, json=data)
    except Exception as e:
        print("Gagal kirim ke Laravel:", e)


def jalankan_prediksi(isi_gambar: bytes, device_id: str) -> dict:
    if not isi_gambar:
        raise HTTPException(status_code=400, detail="File gambar kosong")

    try:
        img = tf.io.decode_image(isi_gambar, channels=3, expand_animations=False)
    except Exception:
        raise HTTPException(status_code=400, detail="File bukan gambar yang valid")

    if tf.size(img) == 0:
        raise HTTPException(status_code=400, detail="Gambar tidak dapat dibaca")

    img = tf.image.resize(img, UKURAN)
    batch = tf.expand_dims(tf.cast(img, tf.float32), axis=0)

    prob_berisiko = float(model.predict(batch, verbose=0)[0][0])
    idx = int(prob_berisiko >= THRESHOLD)
    keyakinan = prob_berisiko if idx == 1 else 1.0 - prob_berisiko

    return {
        "device_id": device_id,
        "kelas": CLASS_NAMES[idx],
        "prob_berisiko": round(prob_berisiko, 4),
        "confidence": round(keyakinan, 4),
        "waktu": datetime.now().isoformat(timespec="seconds"),
    }


@app.get("/")
def halo():
    return {"pesan": "API RAIDAS jalan"}


@app.post("/predict")
async def predict(
    file: UploadFile = File(...),
    device_id: str = Form("esp32-01"),
):
    isi = await file.read()
    hasil = jalankan_prediksi(isi, device_id)

    try:
        simpan_ke_postgres(hasil, isi, file.filename or "gambar.jpg")
    except Exception as e:
        print("Gagal simpan ke PostgreSQL:", e)

    await kirim_ke_laravel(hasil)
    return hasil