#include <Arduino.h>
#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <Wire.h>
#include <BH1750.h>
#include "esp_camera.h"
#include "esp_heap_caps.h"
#include "board_config.h"

#include <Firebase_ESP_Client.h>
#include "secrets.h"
#include <addons/TokenHelper.h>

#include <freertos/FreeRTOS.h>
#include <freertos/semphr.h>

// ============================================
// 1. KONFIGURASI PIN
// ============================================

// BH1750
#define SDA_PIN 1
#define SCL_PIN 2

// LED kamera
#define LED_PIN 42

// AJ-SR04M
#define TRIG_PIN 14
#define ECHO_PIN 21

// Sensor Turbidity
#define TURBIDITY_PIN 3

// ============================================
// 2. KONFIGURASI SENSOR CAHAYA & LOGIKA LAMPU
// ============================================

#define BATAS_CAHAYA 20.0
#define AMBANG_GELAP_LUX 15.0     // Di bawah nilai ini dianggap GELAP
#define AMBANG_TERANG_LUX 25.0    // Di atas nilai ini dianggap TERANG

// ============================================
// 3. KONFIGURASI SENSOR KETINGGIAN AIR
// ============================================

#define SOUND_SPEED 0.0343

const float JARAK_SENSOR_KE_DASAR = 60.0;
const float TINGGI_MAKSIMUM_AIR = 40.0;

const float JARAK_MINIMUM_SENSOR = 20.0;
const float JARAK_MAKSIMUM_AIR = 60.0;

// ============================================
// 4. INTERVAL PENGIRIMAN & POLLING CAPTURE
// ============================================

const unsigned long INTERVAL_KIRIM = 5000;
unsigned long waktuTerakhir = 0;

// Sesuaikan dengan IP & port FastAPI SC
const char* FASTAPI_SC_URL = "http://192.168.100.25:8000";
const char* DEVICE_ID = "esp32-01";
const unsigned long INTERVAL_POLL_CAPTURE = 2500;
unsigned long waktuPollTerakhir = 0;

// ============================================
// 5. OBJEK SENSOR
// ============================================

BH1750 lightMeter;
SemaphoreHandle_t i2cMutex = nullptr;

// Status cahaya terakhir (dengan histeresis)
String statusCahayaTerakhir = "BELUM_DIKETAHUI";
float luxTerakhirValid = -1.0f;

// ============================================
// 6. OBJEK FIREBASE
// ============================================

FirebaseData fbdo;
FirebaseAuth auth;
FirebaseConfig firebaseConfig;

// ============================================
// KONTROL LAMPU MELALUI FIREBASE RTDB
// - /RAIDAS/kontrol/led      : String ("ON"/"OFF") atau Boolean (true/false)
// - /RAIDAS/kontrol/mode_led : String ("manual" atau "auto", opsional; default "manual")
// ============================================
const char* LED_CONTROL_PATH = "/RAIDAS/kontrol/led";
const char* LED_MODE_PATH = "/RAIDAS/kontrol/mode_led";
const unsigned long INTERVAL_POLL_LED = 1500;
unsigned long waktuPollLedTerakhir = 0;

bool ledManualOn = false;
bool ledOtomatisOn = false;
bool modeLedOtomatis = false;
bool statusKontrolLedDiketahui = false;
bool statusModeLedDiketahui = false;
unsigned long waktuLogGagalKontrolLed = 0;

// ============================================
// 7. DEKLARASI FUNGSI CAMERA SERVER
// ============================================

void startCameraServer();

// ============================================
// 8. DEKLARASI FUNGSI LED KAMERA & LOGIKA CAHAYA
// ============================================

void prepareLightForCapture();
void finishLightForCapture();
String tentukanStatusCahaya(float lux);
bool parsePerintahLedFirebase(FirebaseData& data);
void terapkanLogikaLampu();

// ============================================
// 9. MEMBACA SENSOR BH1750
// ============================================

float readLightLevelSafe() {
    if (xSemaphoreTake(i2cMutex, pdMS_TO_TICKS(1000)) != pdTRUE) {
        Serial.println("Gagal mendapatkan akses I2C!");
        return -1.0f;
    }

    float lux = lightMeter.readLightLevel();
    xSemaphoreGive(i2cMutex);

    if (isnan(lux) || lux < 0.0f) {
        return -1.0f;
    }

    return lux;
}

String tentukanStatusCahaya(float lux) {
    if (lux < 0.0f) {
        return "TIDAK_VALID";
    }

    if (statusCahayaTerakhir == "GELAP") {
        if (lux >= AMBANG_TERANG_LUX) {
            statusCahayaTerakhir = "TERANG";
        }
    } else if (statusCahayaTerakhir == "TERANG") {
        if (lux <= AMBANG_GELAP_LUX) {
            statusCahayaTerakhir = "GELAP";
        }
    } else {
        statusCahayaTerakhir = (lux < BATAS_CAHAYA) ? "GELAP" : "TERANG";
    }

    return statusCahayaTerakhir;
}

bool parsePerintahLedFirebase(FirebaseData& data) {
    if (data.dataType() == "boolean") {
        return data.boolData();
    }

    String raw = data.stringData();
    raw.trim();
    raw.toUpperCase();

    if (raw == "ON" || raw == "TRUE" || raw == "1" || raw == "MENYALA" || raw == "NYALA") {
        return true;
    }
    return false;
}

void terapkanLogikaLampu() {
    bool targetNyala = modeLedOtomatis ? ledOtomatisOn : ledManualOn;
    digitalWrite(LED_PIN, targetNyala ? HIGH : LOW);
}

// ============================================
// 10. KONTROL LAMPU DARI FIREBASE
// ============================================

void cekKontrolLedFirebase() {
    if (WiFi.status() != WL_CONNECTED || !Firebase.ready()) {
        return;
    }

    bool adaPerubahan = false;

    // 1. Cek mode lampu (opsional): "auto" atau "manual"
    if (Firebase.RTDB.getString(&fbdo, LED_MODE_PATH)) {
        String modeStr = fbdo.stringData();
        modeStr.trim();
        modeStr.toLowerCase();

        bool autoBaru = (modeStr == "auto" || modeStr == "otomatis");
        if (!statusModeLedDiketahui || autoBaru != modeLedOtomatis) {
            modeLedOtomatis = autoBaru;
            statusModeLedDiketahui = true;
            adaPerubahan = true;

            if (modeLedOtomatis && luxTerakhirValid >= 0.0f) {
                ledOtomatisOn = (tentukanStatusCahaya(luxTerakhirValid) == "GELAP");
            }
        }
    }

    // 2. Baca /RAIDAS/kontrol/led (mendukung "ON"/"OFF" maupun boolean)
    if (Firebase.RTDB.get(&fbdo, LED_CONTROL_PATH)) {
        bool perintahLed = parsePerintahLedFirebase(fbdo);

        if (!statusKontrolLedDiketahui || perintahLed != ledManualOn) {
            ledManualOn = perintahLed;
            statusKontrolLedDiketahui = true;
            adaPerubahan = true;
        }
    } else {
        if (millis() - waktuLogGagalKontrolLed >= 10000) {
            waktuLogGagalKontrolLed = millis();
            Serial.println("[KONTROL LED] Gagal membaca /RAIDAS/kontrol/led.");
            Serial.println(fbdo.errorReason());
        }
    }

    if (adaPerubahan) {
        terapkanLogikaLampu();
        bool nyalaSekarang = (digitalRead(LED_PIN) == HIGH);

        Serial.printf(
            "[KONTROL LED] Mode: %s | Perintah: %s | GPIO%d: %s\n",
            modeLedOtomatis ? "OTOMATIS" : "MANUAL",
            ledManualOn ? "ON" : "OFF",
            LED_PIN,
            nyalaSekarang ? "MENYALA" : "MATI"
        );

        FirebaseJson pencahayaanUpdate;
        pencahayaanUpdate.set("status_lampu", nyalaSekarang ? "MENYALA" : "MATI");
        pencahayaanUpdate.set("mode_lampu", modeLedOtomatis ? "OTOMATIS" : "MANUAL");
        Firebase.RTDB.updateNode(&fbdo, "/RAIDAS/pencahayaan", &pencahayaanUpdate);
    }
}

// ============================================
// 11. MENJAGA STATUS LAMPU SAAT CAMERA CAPTURE
// ============================================

void prepareLightForCapture() {
    bool nyalaSaatCapture = modeLedOtomatis
        ? (ledOtomatisOn || (statusCahayaTerakhir == "GELAP"))
        : ledManualOn;

    digitalWrite(LED_PIN, nyalaSaatCapture ? HIGH : LOW);

    Serial.println("\n--- STATUS LAMPU SAAT CAMERA CAPTURE ---");
    Serial.printf(
        "Lampu GPIO%d: %s (mode %s)\n",
        LED_PIN,
        nyalaSaatCapture ? "MENYALA" : "MATI",
        modeLedOtomatis ? "OTOMATIS" : "MANUAL"
    );
}

// ============================================
// 12. MEMULIHKAN STATUS LAMPU SETELAH CAPTURE
// ============================================

void finishLightForCapture() {
    terapkanLogikaLampu();
    Serial.printf(
        "Lampu GPIO%d setelah capture: %s\n",
        LED_PIN,
        (digitalRead(LED_PIN) == HIGH) ? "MENYALA" : "MATI"
    );
}

// ============================================
// 13. POLLING PERINTAH & KIRIM FOTO KE FASTAPI
// ============================================

bool cekPerintahAmbilFoto() {
    if (WiFi.status() != WL_CONNECTED) {
        return false;
    }

    String url = String(FASTAPI_SC_URL) + "/poll-capture/" + String(DEVICE_ID);
    HTTPClient http;
    http.setTimeout(5000);

    if (!http.begin(url)) {
        return false;
    }

    int httpCode = http.GET();
    bool harusAmbil = false;

    if (httpCode == HTTP_CODE_OK) {
        String payload = http.getString();
        JsonDocument doc;
        DeserializationError err = deserializeJson(doc, payload);
        if (!err && doc["capture"].is<bool>()) {
            harusAmbil = doc["capture"].as<bool>();
        }
    }

    http.end();
    return harusAmbil;
}

bool ambilFotoDanKirimKeFastAPI() {
    if (WiFi.status() != WL_CONNECTED) {
        Serial.println("Wi-Fi belum terhubung, batal kirim foto.");
        return false;
    }

    prepareLightForCapture();

    camera_fb_t* fb = esp_camera_fb_get();
    if (!fb) {
        Serial.println("Gagal mengambil frame kamera!");
        finishLightForCapture();
        return false;
    }

    String url = String(FASTAPI_SC_URL) + "/predict";
    WiFiClient client;
    HTTPClient http;
    http.setTimeout(20000);

    if (!http.begin(client, url)) {
        Serial.println("Gagal menghubungkan ke endpoint /predict FastAPI!");
        esp_camera_fb_return(fb);
        finishLightForCapture();
        return false;
    }

    String boundary = "----RAIDASBoundary7MA4YWxkTrZu0gW";
    String head = "--" + boundary + "\r\n";
    head += "Content-Disposition: form-data; name=\"device_id\"\r\n\r\n";
    head += String(DEVICE_ID) + "\r\n";
    head += "--" + boundary + "\r\n";
    head += "Content-Disposition: form-data; name=\"file\"; filename=\"raidas_capture.jpg\"\r\n";
    head += "Content-Type: image/jpeg\r\n\r\n";

    String tail = "\r\n--" + boundary + "--\r\n";

    size_t totalLen = head.length() + fb->len + tail.length();
    uint8_t* bodyBuf = (uint8_t*)heap_caps_malloc(
        totalLen, MALLOC_CAP_SPIRAM | MALLOC_CAP_8BIT
    );

    if (!bodyBuf) {
        bodyBuf = (uint8_t*)heap_caps_malloc(totalLen, MALLOC_CAP_8BIT);
    }
    if (!bodyBuf) {
        Serial.println("Gagal mengalokasikan memori multipart!");
        esp_camera_fb_return(fb);
        http.end();
        finishLightForCapture();
        return false;
    }

    size_t offset = 0;
    memcpy(bodyBuf + offset, head.c_str(), head.length());
    offset += head.length();
    memcpy(bodyBuf + offset, fb->buf, fb->len);
    offset += fb->len;
    memcpy(bodyBuf + offset, tail.c_str(), tail.length());
    offset += tail.length();

    http.addHeader("Content-Type", "multipart/form-data; boundary=" + boundary);
    int httpCode = http.POST(bodyBuf, totalLen);

    heap_caps_free(bodyBuf);
    esp_camera_fb_return(fb);
    finishLightForCapture();

    bool berhasil = false;
    if (httpCode > 0) {
        Serial.printf("Respon /predict HTTP %d\n", httpCode);
        String resp = http.getString();
        Serial.println(resp);
        berhasil = (httpCode >= 200 && httpCode < 300);
    } else {
        Serial.printf("Gagal POST /predict: %s\n", http.errorToString(httpCode).c_str());
    }

    http.end();
    return berhasil;
}

// ============================================
// 13. MEMBACA SENSOR AJ-SR04M
// ============================================

float readWaterDistance() {
    digitalWrite(TRIG_PIN, LOW);
    delayMicroseconds(2);

    digitalWrite(TRIG_PIN, HIGH);
    delayMicroseconds(10);

    digitalWrite(TRIG_PIN, LOW);

    unsigned long duration = pulseIn(ECHO_PIN, HIGH, 30000);

    if (duration == 0) {
        return -1;
    }

    float jarak = duration * SOUND_SPEED / 2.0;
    return jarak;
}

// ============================================
// 14. MENGHITUNG TINGGI AIR
// ============================================

float calculateWaterHeight(float jarak) {
    return JARAK_SENSOR_KE_DASAR - jarak;
}

// ============================================
// 15. MENENTUKAN STATUS AIR
// ============================================

String determineWaterStatus(float persentase) {
    if (persentase <= 30.0) {
        return "NORMAL";
    } else if (persentase <= 60.0) {
        return "WASPADA";
    } else if (persentase <= 80.0) {
        return "SIAGA";
    } else {
        return "BAHAYA";
    }
}

// ============================================
// 16. MENGIRIM STATUS SENSOR AIR
// ============================================

void sendWaterSensorStatus(String status) {
    if (!Firebase.ready()) {
        Serial.println("Firebase belum siap!");
        return;
    }

    FirebaseJson waterJson;
    waterJson.set("status_sensor", status);

    if (Firebase.RTDB.updateNode(
            &fbdo,
            "/RAIDAS/ketinggian_air",
            &waterJson
        )) {
        Serial.println("Status sensor air berhasil dikirim ke Firebase!");
    } else {
        Serial.println("Gagal mengirim status sensor air:");
        Serial.println(fbdo.errorReason());
    }
}

// ============================================
// 17. MENGIRIM DATA SENSOR AIR KE FIREBASE
// ============================================

void sendWaterData(
    float jarak,
    float tinggiAir,
    float persentase,
    String statusAir
) {
    if (!Firebase.ready()) {
        Serial.println("Firebase belum siap!");
        return;
    }

    FirebaseJson waterJson;
    waterJson.set("jarak_sensor_cm", jarak);
    waterJson.set("tinggi_air_cm", tinggiAir);
    waterJson.set("persentase", persentase);
    waterJson.set("status_air", statusAir);
    waterJson.set("status_sensor", "VALID");

    if (Firebase.RTDB.setJSON(
            &fbdo,
            "/RAIDAS/ketinggian_air",
            &waterJson
        )) {
        Serial.println("Data ketinggian air berhasil dikirim ke Firebase!");
    } else {
        Serial.println("Gagal mengirim data ketinggian air:");
        Serial.println(fbdo.errorReason());
    }
}

// ============================================
// 18. MEMBACA DAN MENGIRIM SENSOR TURBIDITY
// ============================================

void sendTurbidityData() {
    Serial.println("\n--- DATA KEKERUHAN AIR ---");

    int adcValue = analogRead(TURBIDITY_PIN);
    float teganganADC =
        analogReadMilliVolts(TURBIDITY_PIN) / 1000.0;

    Serial.print("Nilai ADC    : ");
    Serial.println(adcValue);

    Serial.print("Tegangan ADC : ");
    Serial.print(teganganADC, 3);
    Serial.println(" V");

    String statusSensor;
    if (adcValue <= 0 || adcValue >= 4095) {
        statusSensor = "PERIKSA_SENSOR";
    } else {
        statusSensor = "NORMAL";
    }

    String statusKekeruhan = "BELUM_DIKALIBRASI";

    if (!Firebase.ready()) {
        Serial.println("Firebase belum siap!");
        return;
    }

    FirebaseJson turbidityJson;
    turbidityJson.set("nilai_adc", adcValue);
    turbidityJson.set("tegangan_adc", teganganADC);
    turbidityJson.set("status_kekeruhan", statusKekeruhan);
    turbidityJson.set("status_sensor", statusSensor);

    if (Firebase.RTDB.setJSON(
            &fbdo,
            "/RAIDAS/kekeruhan_air",
            &turbidityJson
        )) {
        Serial.println("Data kekeruhan berhasil dikirim ke Firebase!");
    } else {
        Serial.println("Gagal mengirim data kekeruhan:");
        Serial.println(fbdo.errorReason());
    }
}

// ============================================
// 19. SETUP
// ============================================

void setup() {
    Serial.begin(115200);
    Serial.setDebugOutput(true);
    delay(2000);

    Serial.println();
    Serial.println("================================");
    Serial.println("       RAIDAS INTEGRATED");
    Serial.println("================================");

    pinMode(LED_PIN, OUTPUT);
    digitalWrite(LED_PIN, LOW);
    Serial.println("Lampu selokan GPIO42 berhasil diinisialisasi (default MATI).");

    pinMode(TRIG_PIN, OUTPUT);
    pinMode(ECHO_PIN, INPUT);
    digitalWrite(TRIG_PIN, LOW);
    Serial.println("AJ-SR04M berhasil diinisialisasi!");

    analogReadResolution(12);
    analogSetPinAttenuation(TURBIDITY_PIN, ADC_11db);
    Serial.println("Sensor Turbidity GPIO3 berhasil diinisialisasi!");

    Wire.begin(SDA_PIN, SCL_PIN);

    i2cMutex = xSemaphoreCreateMutex();

    if (i2cMutex == nullptr) {
        Serial.println("Gagal membuat I2C mutex!");
        while (true) {
            delay(1000);
        }
    }

    if (!lightMeter.begin(BH1750::CONTINUOUS_HIGH_RES_MODE)) {
        Serial.println("Gagal menginisialisasi BH1750!");
        while (true) {
            delay(1000);
        }
    }

    Serial.println("BH1750 berhasil diinisialisasi!");

    camera_config_t cameraConfig = {};

    cameraConfig.ledc_channel = LEDC_CHANNEL_0;
    cameraConfig.ledc_timer = LEDC_TIMER_0;

    cameraConfig.pin_d0 = Y2_GPIO_NUM;
    cameraConfig.pin_d1 = Y3_GPIO_NUM;
    cameraConfig.pin_d2 = Y4_GPIO_NUM;
    cameraConfig.pin_d3 = Y5_GPIO_NUM;
    cameraConfig.pin_d4 = Y6_GPIO_NUM;
    cameraConfig.pin_d5 = Y7_GPIO_NUM;
    cameraConfig.pin_d6 = Y8_GPIO_NUM;
    cameraConfig.pin_d7 = Y9_GPIO_NUM;

    cameraConfig.pin_xclk = XCLK_GPIO_NUM;
    cameraConfig.pin_pclk = PCLK_GPIO_NUM;
    cameraConfig.pin_vsync = VSYNC_GPIO_NUM;
    cameraConfig.pin_href = HREF_GPIO_NUM;

    cameraConfig.pin_sccb_sda = SIOD_GPIO_NUM;
    cameraConfig.pin_sccb_scl = SIOC_GPIO_NUM;

    cameraConfig.pin_pwdn = PWDN_GPIO_NUM;
    cameraConfig.pin_reset = RESET_GPIO_NUM;

    cameraConfig.xclk_freq_hz = 20000000;
    cameraConfig.pixel_format = PIXFORMAT_JPEG;

    Serial.println("\n--- KONFIGURASI MEMORI KAMERA ---");
    Serial.printf("PSRAM: %s\n", psramFound() ? "TERDETEKSI" : "TIDAK TERDETEKSI");
    Serial.printf("Total PSRAM: %u bytes\n", (unsigned int)ESP.getPsramSize());
    Serial.printf("PSRAM tersedia: %u bytes\n", (unsigned int)ESP.getFreePsram());

    if (psramFound()) {
        cameraConfig.frame_size = FRAMESIZE_UXGA;
        cameraConfig.jpeg_quality = 10;
        cameraConfig.fb_location = CAMERA_FB_IN_PSRAM;
        cameraConfig.fb_count = 1;
        cameraConfig.grab_mode = CAMERA_GRAB_WHEN_EMPTY;
        Serial.println("Target resolusi kamera: UXGA (1600 x 1200)");
    } else {
        cameraConfig.frame_size = FRAMESIZE_VGA;
        cameraConfig.jpeg_quality = 12;
        cameraConfig.fb_location = CAMERA_FB_IN_DRAM;
        cameraConfig.fb_count = 1;
        cameraConfig.grab_mode = CAMERA_GRAB_WHEN_EMPTY;
        Serial.println("PSRAM tidak tersedia; menggunakan VGA (640 x 480).");
    }

    esp_err_t err = esp_camera_init(&cameraConfig);

    if (err != ESP_OK) {
        Serial.printf("Camera init failed: 0x%x\n", err);
        while (true) {
            delay(1000);
        }
    }

    Serial.println("Kamera berhasil diinisialisasi!");

    sensor_t *sensor = esp_camera_sensor_get();

    if (sensor != nullptr && sensor->id.PID == OV3660_PID) {
        sensor->set_vflip(sensor, 1);
        sensor->set_brightness(sensor, 1);
        sensor->set_saturation(sensor, -2);
    }

    Serial.println("\n--- TES FRAME KAMERA ---");
    camera_fb_t* testFb = esp_camera_fb_get();
    if (testFb != nullptr) {
        Serial.printf("Resolusi aktual: %u x %u\n", testFb->width, testFb->height);
        Serial.printf("Ukuran JPEG: %u bytes\n", (unsigned int)testFb->len);
        esp_camera_fb_return(testFb);
    } else {
        Serial.println("Gagal mengambil frame uji kamera!");
    }

    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
    WiFi.setSleep(false);

    Serial.print("Menghubungkan Wi-Fi");

    while (WiFi.status() != WL_CONNECTED) {
        delay(500);
        Serial.print(".");
    }

    Serial.println();
    Serial.println("Wi-Fi terhubung!");
    Serial.print("Camera IP: http://");
    Serial.println(WiFi.localIP());

    firebaseConfig.api_key = API_KEY;
    firebaseConfig.database_url = DATABASE_URL;

    auth.user.email = USER_EMAIL;
    auth.user.password = USER_PASSWORD;

    firebaseConfig.token_status_callback = tokenStatusCallback;

    Firebase.begin(&firebaseConfig, &auth);
    Firebase.reconnectWiFi(true);

    Serial.println("Firebase diinisialisasi!");

    startCameraServer();

    Serial.println("Camera server started!");
    Serial.println("Endpoint capture: /capture");

    Serial.println();
    Serial.println("================================");
    Serial.println("RAIDAS SIAP BEROPERASI!");
    Serial.println("BH1750       : AKTIF");
    Serial.println("AJ-SR04M     : AKTIF");
    Serial.println("TURBIDITY    : AKTIF");
    Serial.println("KAMERA       : AKTIF");
    Serial.println("LAMPU GPIO42 : KONTROL FIREBASE");
    Serial.println("PATH LED     : /RAIDAS/kontrol/led");
    Serial.println("FIREBASE     : DIINISIALISASI");
    Serial.println("POLLING SC   : AKTIF");
    Serial.println("================================");
}

// ============================================
// 20. LOOP UTAMA
// ============================================

void loop() {
    if (millis() - waktuPollLedTerakhir >= INTERVAL_POLL_LED) {
        waktuPollLedTerakhir = millis();
        cekKontrolLedFirebase();
    }

    if (millis() - waktuPollTerakhir >= INTERVAL_POLL_CAPTURE) {
        waktuPollTerakhir = millis();

        if (cekPerintahAmbilFoto()) {
            Serial.println("\n[TOMBOL WEB] Perintah ambil foto diterima! Mengambil foto & kirim ke FastAPI...");
            bool ok = ambilFotoDanKirimKeFastAPI();
            Serial.println(ok ? "[TOMBOL WEB] Selesai diproses CNN." : "[TOMBOL WEB] Gagal mengirim foto.");
        }
    }

    if (millis() - waktuTerakhir >= INTERVAL_KIRIM) {
        waktuTerakhir = millis();

        Serial.println();
        Serial.println("================================");
        Serial.println("       DATA SENSOR RAIDAS");
        Serial.println("================================");

        // A. SENSOR PENCAHAYAAN BH1750
        float lux = readLightLevelSafe();

        Serial.println("\n--- DATA PENCAHAYAAN ---");

        if (lux >= 0.0f) {
            luxTerakhirValid = lux;
            String statusCahaya = tentukanStatusCahaya(lux);

            if (modeLedOtomatis) {
                ledOtomatisOn = (statusCahaya == "GELAP");
                terapkanLogikaLampu();
            }

            String statusLampu =
                (digitalRead(LED_PIN) == HIGH) ? "MENYALA" : "MATI";

            Serial.printf("Intensitas: %.2f lux\n", lux);
            Serial.printf("Status cahaya: %s\n", statusCahaya.c_str());
            Serial.printf("Mode lampu: %s\n", modeLedOtomatis ? "OTOMATIS" : "MANUAL");
            Serial.printf("Status lampu: %s\n", statusLampu.c_str());

            if (Firebase.ready()) {
                FirebaseJson lightJson;
                lightJson.set("intensitas_cahaya", lux);
                lightJson.set("status_cahaya", statusCahaya);
                lightJson.set("status_lampu", statusLampu);
                lightJson.set("mode_lampu", modeLedOtomatis ? "OTOMATIS" : "MANUAL");

                if (Firebase.RTDB.setJSON(
                        &fbdo,
                        "/RAIDAS/pencahayaan",
                        &lightJson
                    )) {
                    Serial.println("Data pencahayaan berhasil dikirim ke Firebase!");
                } else {
                    Serial.println("Gagal mengirim data pencahayaan:");
                    Serial.println(fbdo.errorReason());
                }
            } else {
                Serial.println("Firebase belum siap!");
            }
        } else {
            Serial.println("Gagal membaca sensor BH1750!");
        }

        // B. SENSOR KEKERUHAN AIR TURBIDITY
        sendTurbidityData();

        // C. SENSOR KETINGGIAN AIR AJ-SR04M
        Serial.println("\n--- DATA KETINGGIAN AIR ---");

        float jarakAir = readWaterDistance();

        if (jarakAir < 0) {
            Serial.println("Status Sensor : GAGAL MEMBACA");
            sendWaterSensorStatus("GAGAL MEMBACA");
        } else {
            Serial.printf("Jarak Sensor ke Air : %.2f cm\n", jarakAir);

            if (jarakAir < JARAK_MINIMUM_SENSOR) {
                Serial.println("Status Sensor : DI BAWAH BATAS MINIMUM");
                sendWaterSensorStatus("DI BAWAH BATAS MINIMUM");
            } else if (jarakAir > JARAK_MAKSIMUM_AIR) {
                Serial.println("Status Sensor : DI LUAR AREA PEMANTAUAN");
                sendWaterSensorStatus("DI LUAR AREA PEMANTAUAN");
            } else {
                float tinggiAir = calculateWaterHeight(jarakAir);

                float persentase =
                    (tinggiAir / TINGGI_MAKSIMUM_AIR) * 100.0;

                Serial.printf("Tinggi Air : %.2f cm\n", tinggiAir);
                Serial.printf("Persentase : %.1f %%\n", persentase);

                String statusAir = determineWaterStatus(persentase);

                Serial.print("Status Air : ");
                Serial.println(statusAir);

                sendWaterData(
                    jarakAir,
                    tinggiAir,
                    persentase,
                    statusAir
                );
            }
        }

        Serial.println();
        Serial.println("================================");
    }
}