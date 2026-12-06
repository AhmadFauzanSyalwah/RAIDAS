
#include <Arduino.h>
#include <WiFi.h>
#include <Wire.h>
#include <HTTPClient.h>
#include <WiFiClient.h>
#include <WebServer.h>
#include <ArduinoJson.h>
#include <BH1750.h>

#include "esp_camera.h"
#include "esp_heap_caps.h"
#include "board_config.h"

#include <Firebase_ESP_Client.h>
#include "secrets.h"
#include <addons/TokenHelper.h>

// ============================================================
// 1. IDENTITAS PERANGKAT
// ============================================================

#define DEVICE_ID "esp32-01"

// ============================================================
// 2. KONFIGURASI PIN SENSOR
// ============================================================

// BH1750
#define I2C_SDA_PIN 1
#define I2C_SCL_PIN 2

// LED
#define LED_PIN 42

// AJ-SR04M
#define TRIG_PIN 14
#define ECHO_PIN 21

// Turbidity
#define TURBIDITY_PIN 3

// ============================================================
// 3. KONFIGURASI FIREBASE
// ============================================================

const char* PATH_KONTROL_LED =
    "/RAIDAS/kontrol/led";

const char* PATH_MODE_LED =
    "/RAIDAS/kontrol/mode_led";

const char* PATH_PENCAHAYAAN =
    "/RAIDAS/pencahayaan";

const char* PATH_KETINGGIAN_AIR =
    "/RAIDAS/ketinggian_air";

const char* PATH_KEKERUHAN_AIR =
    "/RAIDAS/kekeruhan_air";

FirebaseData fbdo;
FirebaseAuth auth;
FirebaseConfig firebaseConfig;

// ============================================================
// 4. KONFIGURASI CNN
// ============================================================

const char* CNN_PREDICT_URL =
    "http://192.168.100.25:8000/predict";

const char* CNN_POLL_URL =
    "http://192.168.100.25:8000/poll-capture/esp32-01";

const unsigned long INTERVAL_POLL_CAPTURE = 2500;

// ============================================================
// 5. INTERVAL SISTEM
// ============================================================

const unsigned long INTERVAL_SENSOR = 5000;
const unsigned long INTERVAL_KONTROL_LED = 1500;

unsigned long waktuSensorTerakhir = 0;
unsigned long waktuKontrolTerakhir = 0;
unsigned long waktuPollCaptureTerakhir = 0;

// ============================================================
// 6. KONFIGURASI BH1750
// ============================================================

BH1750 lightMeter;

const float BATAS_CAHAYA_GELAP = 15.0;
const float BATAS_CAHAYA_TERANG = 25.0;

float intensitasCahaya = 0;

String statusCahaya = "BELUM_TERBACA";
String modeLampu = "manual";

bool statusLampu = false;
bool bh1750Siap = false;

// ============================================================
// 7. KONFIGURASI AJ-SR04M
// ============================================================

#define SOUND_SPEED 0.0343

const float JARAK_SENSOR_KE_DASAR = 60.0;
const float TINGGI_MAKSIMUM_AIR = 40.0;

const float JARAK_MINIMUM_SENSOR = 20.0;
const float JARAK_MAKSIMUM_SENSOR = 60.0;

// ============================================================
// 8. KONFIGURASI TURBIDITY
// ============================================================

#define ADC_RESOLUTION 12
#define ADC_MAX_VALUE 4095

#define JUMLAH_SAMPEL 50
#define JEDA_SAMPEL 10

// ============================================================
// 9. TABEL KALIBRASI TURBIDITY
// ============================================================

struct TitikKalibrasi {
    float adc;
    float ntu;
};

TitikKalibrasi kalibrasi[] = {
    {1800, 0},
    {1500, 20},
    {1100, 100},
    {500, 800}
};

const int JUMLAH_TITIK_KALIBRASI =
    sizeof(kalibrasi) / sizeof(kalibrasi[0]);

// ============================================================
// 10. OBJEK SISTEM
// ============================================================

WebServer server(80);

bool kameraSiap = false;

// ============================================================
// 11. STRUKTUR DATA TURBIDITY
// ============================================================

struct DataTurbidity {
    float adc;
    float tegangan;
    int adcMinimum;
    int adcMaksimum;
};

// ============================================================
// 12. KONTROL LED
// ============================================================

void aturLED(bool kondisi) {

    statusLampu = kondisi;

    digitalWrite(
        LED_PIN,
        kondisi ? HIGH : LOW
    );
}

// ============================================================
// 13. MEMBACA KONTROL LED DARI FIREBASE
// ============================================================

bool bacaKontrolLED() {

    if (!Firebase.ready()) {
        return statusLampu;
    }

    if (Firebase.RTDB.getString(
            &fbdo,
            PATH_KONTROL_LED
        )) {

        String nilai = fbdo.stringData();

        nilai.trim();
        nilai.toUpperCase();

        if (nilai == "ON" ||
            nilai == "TRUE" ||
            nilai == "1") {

            return true;
        }

        if (nilai == "OFF" ||
            nilai == "FALSE" ||
            nilai == "0") {

            return false;
        }
    }

    if (Firebase.RTDB.getBool(
            &fbdo,
            PATH_KONTROL_LED
        )) {

        return fbdo.boolData();
    }

    return statusLampu;
}

// ============================================================
// 14. MEMBACA MODE LED
// ============================================================

String bacaModeLED() {

    if (!Firebase.ready()) {
        return modeLampu;
    }

    if (Firebase.RTDB.getString(
            &fbdo,
            PATH_MODE_LED
        )) {

        String mode = fbdo.stringData();

        mode.trim();
        mode.toLowerCase();

        if (mode == "manual" || mode == "auto") {
            return mode;
        }
    }

    return modeLampu;
}

// ============================================================
// 15. LOGIKA KONTROL LED
// ============================================================

void kontrolLED() {

    if (!Firebase.ready()) {
        return;
    }

    modeLampu = bacaModeLED();

    if (modeLampu == "manual") {

        bool perintahLED = bacaKontrolLED();

        aturLED(perintahLED);

        Serial.println("[LED] Mode MANUAL");
    }

    else if (modeLampu == "auto") {

        if (bh1750Siap &&
            statusCahaya != "ERROR_SENSOR" &&
            statusCahaya != "SENSOR_TIDAK_TERSEDIA") {

            if (intensitasCahaya <= BATAS_CAHAYA_GELAP) {
                aturLED(true);
            }

            else if (intensitasCahaya >= BATAS_CAHAYA_TERANG) {
                aturLED(false);
            }
        }

        Serial.println("[LED] Mode OTOMATIS");
    }
}

// ============================================================
// 16. MEMBACA SENSOR CAHAYA
// ============================================================

void bacaSensorCahaya() {

    if (!bh1750Siap) {

        statusCahaya = "SENSOR_TIDAK_TERSEDIA";

        return;
    }

    float hasil = lightMeter.readLightLevel();

    if (isnan(hasil) || hasil < 0) {

        statusCahaya = "ERROR_SENSOR";

        return;
    }

    intensitasCahaya = hasil;

    if (intensitasCahaya <= BATAS_CAHAYA_GELAP) {

        statusCahaya = "GELAP";
    }

    else if (intensitasCahaya >= BATAS_CAHAYA_TERANG) {

        statusCahaya = "TERANG";
    }

    else {

        statusCahaya = "REDUP";
    }
}

// ============================================================
// 17. MENGIRIM DATA CAHAYA KE FIREBASE
// ============================================================

void kirimDataCahaya() {

    if (!Firebase.ready()) {
        return;
    }

    FirebaseJson json;

    json.set("intensitas_cahaya", intensitasCahaya);
    json.set("status_cahaya", statusCahaya);
    json.set("status_lampu", statusLampu ? "ON" : "OFF");
    json.set("mode_lampu", modeLampu);

    if (Firebase.RTDB.setJSON(
            &fbdo,
            PATH_PENCAHAYAAN,
            &json
        )) {

        Serial.println("[FIREBASE] Data cahaya berhasil dikirim!");

    } else {

        Serial.print("[FIREBASE] Gagal mengirim cahaya: ");
        Serial.println(fbdo.errorReason());
    }
}

// ============================================================
// 18. MEMBACA SENSOR KETINGGIAN AIR
// ============================================================

void bacaSensorKetinggianAir() {

    digitalWrite(TRIG_PIN, LOW);
    delayMicroseconds(3);

    digitalWrite(TRIG_PIN, HIGH);
    delayMicroseconds(10);

    digitalWrite(TRIG_PIN, LOW);

    unsigned long durasi =
        pulseIn(ECHO_PIN, HIGH, 30000UL);

    Serial.println();
    Serial.println("========================================");
    Serial.println("         DATA KETINGGIAN AIR");
    Serial.println("========================================");

    if (durasi == 0) {

        Serial.println("[AIR] Tidak ada pantulan ultrasonik.");

        if (Firebase.ready()) {

            FirebaseJson json;
            json.set("status_sensor", "TIDAK_TERBACA");

            Firebase.RTDB.updateNode(
                &fbdo,
                PATH_KETINGGIAN_AIR,
                &json
            );
        }

        return;
    }

    float jarak =
        (durasi * SOUND_SPEED) / 2.0;

    Serial.print("Jarak Sensor ke Air : ");
    Serial.print(jarak, 2);
    Serial.println(" cm");

    if (jarak < JARAK_MINIMUM_SENSOR ||
        jarak > JARAK_MAKSIMUM_SENSOR) {

        Serial.println("[AIR] Pembacaan di luar rentang sensor.");

        if (Firebase.ready()) {

            FirebaseJson json;
            json.set("status_sensor", "DI LUAR RENTANG");

            Firebase.RTDB.updateNode(
                &fbdo,
                PATH_KETINGGIAN_AIR,
                &json
            );
        }

        return;
    }

    float tinggiAir =
        JARAK_SENSOR_KE_DASAR - jarak;

    tinggiAir = constrain(
        tinggiAir,
        0.0,
        TINGGI_MAKSIMUM_AIR
    );

    float persentase =
        (tinggiAir / TINGGI_MAKSIMUM_AIR) * 100.0;

    String statusAir;

    if (persentase <= 30) {
        statusAir = "NORMAL";
    }

    else if (persentase <= 60) {
        statusAir = "WASPADA";
    }

    else if (persentase <= 80) {
        statusAir = "SIAGA";
    }

    else {
        statusAir = "BAHAYA";
    }

    Serial.print("Tinggi Air         : ");
    Serial.print(tinggiAir, 2);
    Serial.println(" cm");

    Serial.print("Persentase         : ");
    Serial.print(persentase, 2);
    Serial.println(" %");

    Serial.print("Status Air         : ");
    Serial.println(statusAir);

    if (!Firebase.ready()) {
        return;
    }

    FirebaseJson json;

    json.set("jarak_sensor_cm", jarak);
    json.set("tinggi_air_cm", tinggiAir);
    json.set("persentase", persentase);
    json.set("status_air", statusAir);
    json.set("status_sensor", "VALID");

    if (Firebase.RTDB.setJSON(
            &fbdo,
            PATH_KETINGGIAN_AIR,
            &json
        )) {

        Serial.println("[FIREBASE] Data ketinggian air berhasil dikirim!");

    } else {

        Serial.print("[FIREBASE] Gagal mengirim data air: ");
        Serial.println(fbdo.errorReason());
    }
}

// ============================================================
// 19. PEMERIKSAAN TABEL KALIBRASI
// ============================================================

bool kalibrasiSiap() {

    if (JUMLAH_TITIK_KALIBRASI < 2) {
        return false;
    }

    for (int i = 0; i < JUMLAH_TITIK_KALIBRASI; i++) {

        if (kalibrasi[i].adc <= 0 ||
            kalibrasi[i].adc >= ADC_MAX_VALUE) {

            return false;
        }

        if (kalibrasi[i].ntu < 0) {
            return false;
        }

        if (i > 0) {

            if (kalibrasi[i].adc >= kalibrasi[i - 1].adc) {
                return false;
            }

            if (kalibrasi[i].ntu <= kalibrasi[i - 1].ntu) {
                return false;
            }
        }
    }

    return true;
}

// ============================================================
// 20. MEMBACA SENSOR TURBIDITY
// ============================================================

DataTurbidity bacaSensorTurbidity() {

    unsigned long totalADC = 0;
    unsigned long totalMilliVolt = 0;

    int adcMinimum = ADC_MAX_VALUE;
    int adcMaksimum = 0;

    for (int i = 0; i < JUMLAH_SAMPEL; i++) {

        int adc = analogRead(TURBIDITY_PIN);

        int milliVolt =
            analogReadMilliVolts(TURBIDITY_PIN);

        totalADC += adc;
        totalMilliVolt += milliVolt;

        if (adc < adcMinimum) {
            adcMinimum = adc;
        }

        if (adc > adcMaksimum) {
            adcMaksimum = adc;
        }

        delay(JEDA_SAMPEL);
    }

    DataTurbidity data;

    data.adc =
        (float)totalADC / JUMLAH_SAMPEL;

    data.tegangan =
        ((float)totalMilliVolt / JUMLAH_SAMPEL) / 1000.0;

    data.adcMinimum = adcMinimum;
    data.adcMaksimum = adcMaksimum;

    return data;
}

// ============================================================
// 21. MENGHITUNG NTU DENGAN INTERPOLASI LINEAR
// ============================================================

float hitungNTU(float adc) {

    if (!kalibrasiSiap()) {
        return -1;
    }

    float adcMinimum =
        kalibrasi[JUMLAH_TITIK_KALIBRASI - 1].adc;

    float adcMaksimum =
        kalibrasi[0].adc;

    if (adc < adcMinimum || adc > adcMaksimum) {
        return -1;
    }

    for (int i = 0; i < JUMLAH_TITIK_KALIBRASI - 1; i++) {

        float adc1 = kalibrasi[i].adc;
        float adc2 = kalibrasi[i + 1].adc;

        float ntu1 = kalibrasi[i].ntu;
        float ntu2 = kalibrasi[i + 1].ntu;

        if (adc <= adc1 && adc >= adc2) {

            return ntu1 +
                ((adc - adc1) / (adc2 - adc1)) *
                (ntu2 - ntu1);
        }
    }

    return -1;
}

// ============================================================
// 22. STATUS KEKERUHAN BERDASARKAN NTU
// ============================================================

String tentukanStatusKekeruhan(float ntu) {

    if (ntu < 0) {
        return "DI LUAR RENTANG KALIBRASI";
    }

    if (ntu <= 20) {
        return "JERNIH";
    }

    if (ntu <= 100) {
        return "AGAK_KERUH";
    }

    if (ntu <= 800) {
        return "KERUH";
    }

    return "SANGAT_KERUH";
}

// ============================================================
// 23. MEMPERBARUI STATUS SENSOR TURBIDITY
// ============================================================

void kirimStatusTurbidity(String status) {

    if (!Firebase.ready()) {
        return;
    }

    FirebaseJson json;

    json.set("status_sensor", status);

    if (!Firebase.RTDB.updateNode(
            &fbdo,
            PATH_KEKERUHAN_AIR,
            &json
        )) {

        Serial.print("[FIREBASE] Gagal memperbarui status turbidity: ");
        Serial.println(fbdo.errorReason());
    }
}

// ============================================================
// 24. MEMBACA DAN MENGIRIM DATA TURBIDITY
// ============================================================

void kirimDataTurbidity() {

    Serial.println();
    Serial.println("========================================");
    Serial.println("         DATA TURBIDITY RAIDAS");
    Serial.println("========================================");

    DataTurbidity data = bacaSensorTurbidity();

    Serial.print("GPIO Turbidity : ");
    Serial.println(TURBIDITY_PIN);

    Serial.print("ADC Rata-rata  : ");
    Serial.println(data.adc, 2);

    Serial.print("ADC Minimum    : ");
    Serial.println(data.adcMinimum);

    Serial.print("ADC Maksimum   : ");
    Serial.println(data.adcMaksimum);

    Serial.print("Tegangan ADC   : ");
    Serial.print(data.tegangan, 3);
    Serial.println(" V");

    if (data.adc <= 0 || data.adc >= ADC_MAX_VALUE) {

        Serial.println("Status Sensor  : PERIKSA_SENSOR");

        kirimStatusTurbidity("PERIKSA_SENSOR");

        return;
    }

    bool sudahDikalibrasi = kalibrasiSiap();

    float nilaiNTU = -1;

    String statusKekeruhan = "BELUM_DI_KALIBRASI";
    String statusKalibrasi = "BELUM_DI_KALIBRASI";

    if (sudahDikalibrasi) {

        nilaiNTU = hitungNTU(data.adc);

        if (nilaiNTU >= 0) {

            statusKekeruhan =
                tentukanStatusKekeruhan(nilaiNTU);

            statusKalibrasi = "TERKALIBRASI";

        } else {

            statusKekeruhan =
                "DI LUAR RENTANG KALIBRASI";

            statusKalibrasi =
                "DI LUAR RENTANG";
        }
    }

    Serial.print("Nilai NTU      : ");

    if (nilaiNTU >= 0) {
        Serial.println(nilaiNTU, 2);
    } else {
        Serial.println("Tidak tersedia");
    }

    Serial.print("Status Air     : ");
    Serial.println(statusKekeruhan);

    Serial.print("Status Kalibrasi: ");
    Serial.println(statusKalibrasi);

    Serial.println("----------------------------------------");

    if (!Firebase.ready()) {

        Serial.println("[FIREBASE] Firebase belum siap.");

        return;
    }

    FirebaseJson json;

    json.set("nilai_adc", data.adc);
    json.set("adc_minimum", data.adcMinimum);
    json.set("adc_maksimum", data.adcMaksimum);
    json.set("tegangan_adc", data.tegangan);

    json.set("nilai_ntu", nilaiNTU);

    json.set("status_kekeruhan", statusKekeruhan);
    json.set("status_kalibrasi", statusKalibrasi);
    json.set("status_sensor", "VALID");

    if (Firebase.RTDB.setJSON(
            &fbdo,
            PATH_KEKERUHAN_AIR,
            &json
        )) {

        Serial.println("[FIREBASE] Data turbidity berhasil dikirim!");

    } else {

        Serial.print("[FIREBASE] Gagal mengirim turbidity: ");
        Serial.println(fbdo.errorReason());
    }
}

// ============================================================
// 25. INISIALISASI KAMERA OV3660
// ============================================================

bool inisialisasiKamera() {

    camera_config_t config = {};

    config.ledc_channel = LEDC_CHANNEL_0;
    config.ledc_timer = LEDC_TIMER_0;

    config.pin_d0 = Y2_GPIO_NUM;
    config.pin_d1 = Y3_GPIO_NUM;
    config.pin_d2 = Y4_GPIO_NUM;
    config.pin_d3 = Y5_GPIO_NUM;
    config.pin_d4 = Y6_GPIO_NUM;
    config.pin_d5 = Y7_GPIO_NUM;
    config.pin_d6 = Y8_GPIO_NUM;
    config.pin_d7 = Y9_GPIO_NUM;

    config.pin_xclk = XCLK_GPIO_NUM;
    config.pin_pclk = PCLK_GPIO_NUM;
    config.pin_vsync = VSYNC_GPIO_NUM;
    config.pin_href = HREF_GPIO_NUM;

    config.pin_sccb_sda = SIOD_GPIO_NUM;
    config.pin_sccb_scl = SIOC_GPIO_NUM;

    config.pin_pwdn = PWDN_GPIO_NUM;
    config.pin_reset = RESET_GPIO_NUM;

    config.xclk_freq_hz = 20000000;

    config.pixel_format = PIXFORMAT_JPEG;

    // Pengaturan kamera untuk mengurangi FB-OVF
    if (psramFound()) {

        config.frame_size = FRAMESIZE_SVGA;
        config.jpeg_quality = 15;
        config.fb_count = 1;
        config.fb_location = CAMERA_FB_IN_PSRAM;

    } else {

        config.frame_size = FRAMESIZE_VGA;
        config.jpeg_quality = 18;
        config.fb_count = 1;
        config.fb_location = CAMERA_FB_IN_DRAM;
    }

    config.grab_mode = CAMERA_GRAB_WHEN_EMPTY;

    esp_err_t hasil = esp_camera_init(&config);

    if (hasil != ESP_OK) {

        Serial.printf(
            "[KAMERA] Inisialisasi gagal: 0x%x\n",
            hasil
        );

        return false;
    }

    sensor_t* sensor = esp_camera_sensor_get();

    if (sensor != nullptr) {

        if (sensor->id.PID == OV3660_PID) {

            sensor->set_vflip(sensor, 1);
            sensor->set_brightness(sensor, 1);
            sensor->set_saturation(sensor, -2);

            Serial.println("[KAMERA] Sensor OV3660 terdeteksi.");
        }
    }

    Serial.println("[KAMERA] Kamera berhasil diinisialisasi.");

    return true;
}

// ============================================================
// 26. ENDPOINT KAMERA GET /capture
// ============================================================

void handleCapture() {

    if (!kameraSiap) {

        server.send(
            503,
            "application/json",
            "{\"status\":\"camera_not_ready\"}"
        );

        return;
    }

    camera_fb_t* fb = esp_camera_fb_get();

    if (fb == nullptr) {

        server.send(
            500,
            "application/json",
            "{\"status\":\"capture_failed\"}"
        );

        Serial.println("[KAMERA] Gagal mengambil frame.");

        return;
    }

    if (fb->format != PIXFORMAT_JPEG) {

        esp_camera_fb_return(fb);

        server.send(
            500,
            "application/json",
            "{\"status\":\"invalid_image_format\"}"
        );

        return;
    }

    server.sendHeader(
        "Content-Disposition",
        "inline; filename=raidas_capture.jpg"
    );

    server.setContentLength(fb->len);

    server.send(
        200,
        "image/jpeg",
        ""
    );

    server.sendContent(
        (const char*)fb->buf,
        fb->len
    );

    Serial.printf(
        "[KAMERA] Gambar dikirim melalui /capture: %u bytes\n",
        (unsigned int)fb->len
    );

    esp_camera_fb_return(fb);
}

// ============================================================
// 27. INISIALISASI WEB SERVER KAMERA
// ============================================================

void inisialisasiWebServerKamera() {

    server.on(
        "/capture",
        HTTP_GET,
        handleCapture
    );

    server.on(
        "/",
        HTTP_GET,
        []() {

            server.send(
                200,
                "application/json",
                "{\"status\":\"RAIDAS_CAMERA_READY\",\"device_id\":\"esp32-01\"}"
            );
        }
    );

    server.begin();

    Serial.println("[KAMERA] HTTP server aktif pada port 80.");
}

// ============================================================
// 28. MENGIRIM GAMBAR KE CNN
// ============================================================

bool kirimGambarKeCNN(
    const uint8_t* imageData,
    size_t imageLength
) {

    if (imageData == nullptr || imageLength == 0) {
        return false;
    }

    WiFiClient client;
    HTTPClient http;

    const char* boundary =
        "----RAIDASBoundary7MA4YWxkTrZu0gW";

    String bagianAwal;

    bagianAwal += "--";
    bagianAwal += boundary;
    bagianAwal += "\r\n";

    bagianAwal +=
        "Content-Disposition: form-data; name=\"device_id\"\r\n\r\n";

    bagianAwal += DEVICE_ID;
    bagianAwal += "\r\n";

    bagianAwal += "--";
    bagianAwal += boundary;
    bagianAwal += "\r\n";

    bagianAwal +=
        "Content-Disposition: form-data; name=\"file\"; filename=\"raidas_capture.jpg\"\r\n";

    bagianAwal +=
        "Content-Type: image/jpeg\r\n\r\n";

    String bagianAkhir;

    bagianAkhir += "\r\n--";
    bagianAkhir += boundary;
    bagianAkhir += "--\r\n";

    size_t panjangTotal =
        bagianAwal.length() +
        imageLength +
        bagianAkhir.length();

    uint8_t* payload = nullptr;

    bool menggunakanPSRAM = false;

    if (psramFound()) {

        payload = (uint8_t*)heap_caps_malloc(
            panjangTotal,
            MALLOC_CAP_SPIRAM | MALLOC_CAP_8BIT
        );

        if (payload != nullptr) {
            menggunakanPSRAM = true;
        }
    }

    if (payload == nullptr) {

        payload = (uint8_t*)malloc(panjangTotal);
    }

    if (payload == nullptr) {

        Serial.println("[CNN] Gagal mengalokasikan memori payload.");

        return false;
    }

    size_t posisi = 0;

    memcpy(
        payload + posisi,
        bagianAwal.c_str(),
        bagianAwal.length()
    );

    posisi += bagianAwal.length();

    memcpy(
        payload + posisi,
        imageData,
        imageLength
    );

    posisi += imageLength;

    memcpy(
        payload + posisi,
        bagianAkhir.c_str(),
        bagianAkhir.length()
    );

    http.setTimeout(60000);

    if (!http.begin(client, CNN_PREDICT_URL)) {

        if (menggunakanPSRAM) {
            heap_caps_free(payload);
        } else {
            free(payload);
        }

        Serial.println("[CNN] Gagal membuka koneksi.");

        return false;
    }

    http.addHeader(
        "Content-Type",
        String("multipart/form-data; boundary=") + boundary
    );

    Serial.println("[CNN] Mengirim gambar ke layanan klasifikasi...");

    int httpCode = http.POST(
        payload,
        panjangTotal
    );

    if (menggunakanPSRAM) {
        heap_caps_free(payload);
    } else {
        free(payload);
    }

    if (httpCode > 0) {

        String response = http.getString();

        Serial.print("[CNN] HTTP Status: ");
        Serial.println(httpCode);

        Serial.println("[CNN] Respons:");

        Serial.println(response);

        http.end();

        return httpCode >= 200 && httpCode < 300;
    }

    Serial.print("[CNN] Gagal mengirim gambar: ");
    Serial.println(http.errorToString(httpCode));

    http.end();

    return false;
}

// ============================================================
// 29. CAPTURE DAN KIRIM KE CNN
// ============================================================

void captureDanKirimCNN() {

    if (!kameraSiap) {

        Serial.println("[CNN] Kamera belum siap.");

        return;
    }

    Serial.println();
    Serial.println("========================================");
    Serial.println("       PROSES CAPTURE RAIDAS");
    Serial.println("========================================");

    Serial.print("[MEMORI] PSRAM bebas sebelum capture: ");
    Serial.println(ESP.getFreePsram());

    camera_fb_t* fb = esp_camera_fb_get();

    if (fb == nullptr) {

        Serial.println("[KAMERA] Gagal mengambil gambar.");

        return;
    }

    Serial.print("[KAMERA] Ukuran gambar: ");
    Serial.print(fb->len);
    Serial.println(" bytes");

    bool berhasil = kirimGambarKeCNN(
        fb->buf,
        fb->len
    );

    // Kembalikan frame buffer setelah pengiriman selesai
    esp_camera_fb_return(fb);

    Serial.print("[MEMORI] PSRAM bebas setelah capture: ");
    Serial.println(ESP.getFreePsram());

    if (berhasil) {

        Serial.println("[CNN] Gambar berhasil dikirim!");

    } else {

        Serial.println("[CNN] Pengiriman gambar gagal.");
    }
}

// ============================================================
// 30. MEMERIKSA RESPONS POLLING CAPTURE
// ============================================================

bool adaPermintaanCapture(
    const String& response
) {

    DynamicJsonDocument doc(1024);

    DeserializationError error =
        deserializeJson(doc, response);

    if (error) {

        Serial.println("[CNN] Respons polling bukan JSON valid.");

        return false;
    }

    if (doc["capture_requested"].is<bool>()) {
        return doc["capture_requested"].as<bool>();
    }

    if (doc["capture"].is<bool>()) {
        return doc["capture"].as<bool>();
    }

    if (doc["should_capture"].is<bool>()) {
        return doc["should_capture"].as<bool>();
    }

    if (doc["requested"].is<bool>()) {
        return doc["requested"].as<bool>();
    }

    return false;
}

// ============================================================
// 31. POLLING PERMINTAAN CAPTURE DARI BACKEND
// ============================================================

void pollingPermintaanCapture() {

    if (WiFi.status() != WL_CONNECTED) {
        return;
    }

    WiFiClient client;
    HTTPClient http;

    http.setTimeout(10000);

    if (!http.begin(client, CNN_POLL_URL)) {
        return;
    }

    int httpCode = http.GET();

    if (httpCode == 200) {

        String response = http.getString();

        if (adaPermintaanCapture(response)) {

            Serial.println();
            Serial.println("[CNN] Permintaan capture diterima.");

            http.end();

            captureDanKirimCNN();

            return;
        }

    } else if (httpCode > 0) {

        Serial.print("[CNN] Polling HTTP Status: ");
        Serial.println(httpCode);
    }

    http.end();
}

// ============================================================
// 32. INISIALISASI WIFI
// ============================================================

void inisialisasiWiFi() {

    WiFi.mode(WIFI_STA);

    WiFi.setSleep(false);

    WiFi.begin(
        WIFI_SSID,
        WIFI_PASSWORD
    );

    Serial.print("[WIFI] Menghubungkan");

    while (WiFi.status() != WL_CONNECTED) {

        Serial.print(".");

        delay(500);
    }

    Serial.println();

    Serial.println("[WIFI] Berhasil terhubung!");

    Serial.print("[WIFI] IP Address: ");
    Serial.println(WiFi.localIP());

    Serial.print("[WIFI] RSSI: ");
    Serial.println(WiFi.RSSI());
}

// ============================================================
// 33. INISIALISASI FIREBASE
// ============================================================

void inisialisasiFirebase() {

    firebaseConfig.api_key = API_KEY;

    firebaseConfig.database_url = DATABASE_URL;

    auth.user.email = USER_EMAIL;

    auth.user.password = USER_PASSWORD;

    firebaseConfig.token_status_callback =
        tokenStatusCallback;

    Firebase.reconnectWiFi(true);

    Firebase.begin(
        &firebaseConfig,
        &auth
    );

    Serial.println("[FIREBASE] Inisialisasi selesai.");
}

// ============================================================
// 34. INISIALISASI SENSOR
// ============================================================

void inisialisasiSensor() {

    // BH1750
    Wire.begin(
        I2C_SDA_PIN,
        I2C_SCL_PIN
    );

    bh1750Siap = lightMeter.begin(
        BH1750::CONTINUOUS_HIGH_RES_MODE
    );

    if (bh1750Siap) {

        Serial.println("[BH1750] Sensor berhasil diinisialisasi.");

    } else {

        Serial.println("[BH1750] Sensor tidak ditemukan.");
    }

    // AJ-SR04M
    pinMode(TRIG_PIN, OUTPUT);
    pinMode(ECHO_PIN, INPUT);

    digitalWrite(TRIG_PIN, LOW);

    Serial.println("[AJ-SR04M] Pin sensor berhasil dikonfigurasi.");

    // Turbidity
    analogReadResolution(ADC_RESOLUTION);

    analogSetPinAttenuation(
        TURBIDITY_PIN,
        ADC_11db
    );

    pinMode(TURBIDITY_PIN, INPUT);

    Serial.println("[TURBIDITY] ADC berhasil dikonfigurasi.");

    // LED
    pinMode(LED_PIN, OUTPUT);

    aturLED(false);
}

// ============================================================
// 35. INFORMASI MEMORI
// ============================================================

void tampilkanInformasiMemori() {

    Serial.println();
    Serial.println("========== INFORMASI MEMORI ==========");

    Serial.print("PSRAM tersedia : ");
    Serial.println(psramFound() ? "YA" : "TIDAK");

    Serial.print("Total PSRAM    : ");
    Serial.println(ESP.getPsramSize());

    Serial.print("PSRAM bebas    : ");
    Serial.println(ESP.getFreePsram());

    Serial.print("Total Heap     : ");
    Serial.println(ESP.getHeapSize());

    Serial.print("Heap bebas     : ");
    Serial.println(ESP.getFreeHeap());

    Serial.println("======================================");
}

// ============================================================
// 36. SETUP UTAMA
// ============================================================

void setup() {

    Serial.begin(115200);

    delay(1000);

    Serial.println();
    Serial.println("================================================");
    Serial.println("          SISTEM RAIDAS - ESP32-S3-CAM");
    Serial.println("================================================");

    tampilkanInformasiMemori();

    Serial.println("[SISTEM] Memulai inisialisasi perangkat...");

    // WIFI
    inisialisasiWiFi();

    // FIREBASE
    inisialisasiFirebase();

    // SENSOR
    inisialisasiSensor();

    // KALIBRASI TURBIDITY
    if (kalibrasiSiap()) {

        Serial.println("[TURBIDITY] Tabel kalibrasi tersedia.");

    } else {

        Serial.println("[TURBIDITY] Tabel kalibrasi tidak valid.");
    }

    // KAMERA
    kameraSiap = inisialisasiKamera();

    if (kameraSiap) {

        inisialisasiWebServerKamera();

        Serial.print("[KAMERA] Alamat capture: http://");
        Serial.print(WiFi.localIP());
        Serial.println("/capture");

    } else {

        Serial.println("[KAMERA] Kamera tidak tersedia.");
    }

    tampilkanInformasiMemori();

    Serial.println();
    Serial.println("================================================");
    Serial.println("           RAIDAS SIAP BEROPERASI");
    Serial.println("================================================");

    Serial.println("[SISTEM] Sensor berjalan dengan interval 5 detik.");
    Serial.println("[SISTEM] Polling capture berjalan dengan interval 2,5 detik.");
}

// ============================================================
// 37. LOOP UTAMA
// ============================================================

void loop() {

    // Melayani permintaan HTTP kamera
    server.handleClient();

    // Pemeriksaan WiFi
    if (WiFi.status() != WL_CONNECTED) {

        Serial.println("[WIFI] Koneksi terputus!");

        WiFi.reconnect();

        delay(100);

        return;
    }

    unsigned long sekarang = millis();

    // ========================================================
    // KONTROL LED
    // ========================================================

    if (sekarang - waktuKontrolTerakhir >= INTERVAL_KONTROL_LED) {

        waktuKontrolTerakhir = sekarang;

        kontrolLED();
    }

    // ========================================================
    // POLLING CAPTURE CNN
    // ========================================================

    if (sekarang - waktuPollCaptureTerakhir >= INTERVAL_POLL_CAPTURE) {

        waktuPollCaptureTerakhir = sekarang;

        pollingPermintaanCapture();
    }

    // ========================================================
    // PEMBACAAN SELURUH SENSOR
    // ========================================================

    if (sekarang - waktuSensorTerakhir >= INTERVAL_SENSOR) {

        waktuSensorTerakhir = sekarang;

        Serial.println();
        Serial.println("################################################");
        Serial.println("          PEMBACAAN SENSOR RAIDAS");
        Serial.println("################################################");

        // 1. BH1750
        bacaSensorCahaya();

        // 2. Baca mode terbaru
        modeLampu = bacaModeLED();

        // 3. Kontrol LED otomatis
        if (modeLampu == "auto") {
            kontrolLED();
        }

        // 4. Tampilkan data cahaya
        Serial.println();
        Serial.println("--- SENSOR CAHAYA ---");

        Serial.print("Intensitas Cahaya : ");
        Serial.print(intensitasCahaya, 2);
        Serial.println(" lux");

        Serial.print("Status Cahaya     : ");
        Serial.println(statusCahaya);

        Serial.print("Mode Lampu        : ");
        Serial.println(modeLampu);

        Serial.print("Status Lampu      : ");
        Serial.println(statusLampu ? "ON" : "OFF");

        kirimDataCahaya();

        // 5. AJ-SR04M
        bacaSensorKetinggianAir();

        // 6. Turbidity
        kirimDataTurbidity();

        Serial.println();
        Serial.println("################################################");
        Serial.println("        PEMBACAAN SENSOR SELESAI");
        Serial.println("################################################");
    }

    delay(5);
}
