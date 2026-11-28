import httpx
from datetime import datetime
import tensorflow as tf
from fastapi import FastAPI, File, Form, UploadFile, HTTPException

MODEL_PATH = "models/mobilenetv2_aman_berisiko.keras"
UKURAN = (224, 224)
CLASS_NAMES = ["aman", "berisiko"]
THRESHOLD = 0.5
LARAVEL_URL = "http://127.0.0.1:9100/api/hasil-klasifikasi"

app = FastAPI()
model = tf.keras.models.load_model(MODEL_PATH)


async def kirim_ke_laravel(data: dict):
    try:
        async with httpx.AsyncClient(timeout=5) as client:
            await client.post(LARAVEL_URL, json=data)
    except Exception as e:
        print("Gagal kirim ke Laravel:", e)


@app.get("/")
def halo():
    return {"pesan": "API RAIDAS jalan"}


@app.post("/predict")
async def predict(file: UploadFile = File(...), device_id: str = Form("esp32-01")):
    isi = await file.read()

    try:
        img = tf.io.decode_image(isi, channels=3, expand_animations=False)
    except Exception:
        raise HTTPException(status_code=400, detail="File bukan gambar yang valid")

    img = tf.image.resize(img, UKURAN)
    batch = tf.expand_dims(tf.cast(img, tf.float32), axis=0)

    prob_berisiko = float(model.predict(batch, verbose=0)[0][0])
    idx = int(prob_berisiko >= THRESHOLD)
    keyakinan = prob_berisiko if idx == 1 else 1.0 - prob_berisiko

    hasil = {
        "device_id": device_id,
        "kelas": CLASS_NAMES[idx],
        "prob_berisiko": round(prob_berisiko, 4),
        "confidence": round(keyakinan, 4),
        "waktu": datetime.now().isoformat(timespec="seconds"),
    }

    await kirim_ke_laravel(hasil)
    return hasil    