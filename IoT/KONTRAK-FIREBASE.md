# Kontrak data Firebase (ESP32 dan web)

Semua data perangkat ada di `devices/{RAIDAS_DEVICE_KEY}/` pada Realtime Database. Waktu memakai detik Unix (UTC).

## Ditulis ESP32

`latest` ditulis dengan satu operasi PUT, supaya web dan sinkronisasi tidak pernah membaca data setengah jadi.

```json
{
  "captured_at": 1793000000,
  "water_cm": 42.0,
  "turbidity_ntu": 18.0,
  "lux": 420,
  "led_on": false,
  "request_id": 12,
  "image": "<URL https atau JPEG base64>",
  "yolo": { "objects": 2, "coverage_pct": 8, "confidence": 0.91, "detections": "botol plastik 0,91; kantong plastik 0,88" }
}
```

- Wajib: `captured_at`, `water_cm`, `turbidity_ntu`, `lux`. Data tanpa salah satunya dilewati.
- `request_id`: isi dengan `request_id` dari `commands/capture` bila pembacaan ini menjawab permintaan operator. Kosongkan untuk pembacaan otomatis.
- `image`: opsional. Base64 dengan atau tanpa awalan `data:image/jpeg;base64,`.
- `yolo`: opsional, diisi layanan YOLO. `coverage_pct` (luas area tertutup sampah, persen) menentukan tingkat Rendah/Sedang/Banyak.

`status` diperbarui setiap LED berubah: `{ "led_on": true }`.

`led_log` diisi dengan push: `{ "at": 1793000000, "event": "LED menyala", "trigger": "Otomatis" }`.

## Dibaca ESP32

- `commands/capture`: `{ "request_id": 12, "requested_at": 1793000000 }`. Saat `request_id` berubah, ambil data sekarang dan tulis `latest` dengan `request_id` yang sama.
- `control`: `{ "led_mode": "otomatis" | "manual", "led_on": true | false }`. `led_on` hanya berlaku saat mode manual.
- `settings`: `{ "interval_minutes": 30 | 60 | 180 }`.
