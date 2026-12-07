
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
// 2. KONFIGURASI PIN
// ============================================================

#define I2C_SDA_PIN 1
#define I2C_SCL_PIN 2

#define LED_PIN 42

#define TRIG_PIN 14
#define ECHO_PIN 21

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
// 4. INTERVAL SISTEM
// ============================================================

const unsigned long INTERVAL_SENSOR = 5000;
const unsigned long INTERVAL_KONTROL_LED = 1500;

unsigned long waktuSensorTerakhir = 0;
unsigned long waktuKontrolTerakhir = 0;

// ============================================================
// 5. KONFIGURASI BH1750
// ============================================================

BH1750 lightMeter;

const float BATAS_CAHAYA_GELAP = 15.0;
const float BATAS_CAHAYA_TERANG = 25.0;

float intensitasCahaya = 0;

String statusCahaya = "BELUM_TERBACA";
String modeLampu = "manual";

bool statusLampu = false;

// ============================================================
// 6. KONFIGURASI AJ-SR04M
// ============================================================

#define SOUND_SPEED 0.0343

const float JARAK_SENSOR_KE_DASAR = 60.0;
const float TINGGI_MAKSIMUM_AIR = 40.0;

const float JARAK_MINIMUM_SENSOR = 20.0;
const float JARAK_MAKSIMUM_SENSOR = 60.0;

// ============================================================
// 7. KONFIGURASI TURBIDITY
// ============================================================

#define ADC_RESOLUTION 12
#define ADC_MAX_VALUE 4095

#define JUMLAH_SAMPEL 50
#define JEDA_SAMPEL 10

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
// 8. OBJEK SERVER DAN STATUS PERANGKAT
// ============================================================

WebServer server(80);

bool kameraSiap = false;
bool bh1750Siap = false;

// ============================================================
// 9. STRUKTUR DATA TURBIDITY
// ============================================================

struct DataTurbidity {
    float adc;
    float tegangan;
    int adcMinimum;
    int adcMaksimum;
};

// ============================================================
// 10. KONTROL LED
// ============================================================

void aturLED(bool kondisi) {

    statusLampu = kondisi;

    digitalWrite(
        LED_PIN,
        kondisi ? HIGH : LOW
    );
}

// ============================================================
// 11. MEMBACA KONTROL LED FIREBASE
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
// 12. MEMBACA MODE LED FIREBASE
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
// 13. LOGIKA KONTROL LED
// ============================================================

void kontrolLED() {

    if (!Firebase.ready()) {
        return;
    }

    modeLampu = bacaModeLED();

    // MODE MANUAL
    if (modeLampu == "manual") {

        bool perintahLED = bacaKontrolLED();

        aturLED(perintahLED);

        Serial.println("[LED] Mode MANUAL");
    }

    // MODE OTOMATIS
    else if (modeLampu == "auto") {

        if (bh1750Siap) {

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
// 14. MEMBACA SENSOR BH1750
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
// 15. MENGIRIM DATA CAHAYA KE FIREBASE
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
// 16. MEMBACA SENSOR AJ-SR04M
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

    if (tinggiAir < 0) {
        tinggiAir = 0;
    }

    if (tinggiAir > TINGGI_MAKSIMUM_AIR) {
        tinggiAir = TINGGI_MAKSIMUM_AIR;
    }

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
// 17. VALIDASI TABEL KALIBRASI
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
// 18. MEMBACA SENSOR TURBIDITY
// ============================================================

DataTurbidity bacaSensorTurbidity() {

    unsigned long totalADC = 0;
    unsigned long totalMilliVolt = 0;

    int adcMinimum = ADC_MAX_VALUE;
    int adcMaksimum = 0;

    for (int i = 0; i < JUMLAH_SAMPEL; i++) {

        // Tetap layani permintaan kamera selama sampling
        server.handleClient();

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
// 19. MENGHITUNG NTU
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
// 20. MENENTUKAN STATUS KEKERUHAN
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
// 21. MENGIRIM STATUS TURBIDITY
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
// 22. MEMBACA DAN MENGIRIM DATA TURBIDITY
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
// 23. INISIALISASI KAMERA OV3660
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

    if (psramFound()) {

        config.frame_size = FRAMESIZE_UXGA;
        config.jpeg_quality = 12;
        config.fb_count = 2;
        config.fb_location = CAMERA_FB_IN_PSRAM;

    } else {

        config.frame_size = FRAMESIZE_VGA;
        config.jpeg_quality = 15;
        config.fb_count = 1;
        config.fb_location = CAMERA_FB_IN_DRAM;
    }

    config.grab_mode = CAMERA_GRAB_LATEST;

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
        }
    }

    Serial.println("[KAMERA] OV3660 berhasil diinisialisasi.");

    return true;
}

// ============================================================
// 24. ENDPOINT GET /capture
// ============================================================

void handleCapture() {

    Serial.println();
    Serial.println("========================================");
    Serial.println("[KAMERA] PERMINTAAN GET /capture DITERIMA");
    Serial.println("========================================");

    if (!kameraSiap) {

        Serial.println("[KAMERA] ERROR: Kamera belum siap.");

        server.send(
            503,
            "application/json",
            "{\"status\":\"camera_not_ready\"}"
        );

        return;
    }

    // Mengambil gambar dari kamera
    Serial.println("[KAMERA] Memulai pengambilan frame...");

    unsigned long waktuMulai = millis();

    camera_fb_t* fb = esp_camera_fb_get();

    Serial.print("[KAMERA] Durasi capture: ");
    Serial.print(millis() - waktuMulai);
    Serial.println(" ms");

    if (fb == nullptr) {

        Serial.println("[KAMERA] ERROR: Frame NULL.");

        server.send(
            500,
            "application/json",
            "{\"status\":\"capture_failed\"}"
        );

        return;
    }

    Serial.print("[KAMERA] Ukuran JPEG: ");
    Serial.print(fb->len);
    Serial.println(" bytes");

    // Validasi format
    if (fb->format != PIXFORMAT_JPEG) {

        Serial.println("[KAMERA] ERROR: Format bukan JPEG.");

        esp_camera_fb_return(fb);

        server.send(
            500,
            "application/json",
            "{\"status\":\"invalid_image_format\"}"
        );

        return;
    }

    // Mengirim header
    Serial.println("[KAMERA] Mengirim header HTTP...");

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

    Serial.println("[KAMERA] Header HTTP dikirim.");

    // Mengirim gambar
    Serial.println("[KAMERA] Mengirim data JPEG...");

    unsigned long waktuKirimMulai = millis();

    server.sendContent(
        (const char*)fb->buf,
        fb->len
    );

    Serial.print("[KAMERA] Durasi pengiriman: ");
    Serial.print(millis() - waktuKirimMulai);
    Serial.println(" ms");

    // Melepaskan frame
    esp_camera_fb_return(fb);

    Serial.println("[KAMERA] Frame dikembalikan.");
    Serial.println("[KAMERA] CAPTURE SELESAI.");
    Serial.println("========================================");
}

// ============================================================
// 25. INISIALISASI WEB SERVER KAMERA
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
// 26. INISIALISASI WIFI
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
// 27. INISIALISASI FIREBASE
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
// 28. INISIALISASI SENSOR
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

    Serial.println("[AJ-SR04M] Pin berhasil dikonfigurasi.");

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
// 29. SETUP
// ============================================================

void setup() {

    Serial.begin(115200);

    delay(1000);

    Serial.println();
    Serial.println("================================================");
    Serial.println("          SISTEM RAIDAS - ESP32-S3-CAM");
    Serial.println("================================================");

    Serial.println("[SISTEM] Memulai inisialisasi perangkat...");

    // 1. WIFI
    inisialisasiWiFi();

    // 2. FIREBASE
    inisialisasiFirebase();

    // 3. SENSOR
    inisialisasiSensor();

    // 4. KALIBRASI TURBIDITY
    if (kalibrasiSiap()) {
        Serial.println("[TURBIDITY] Tabel kalibrasi tersedia.");
    } else {
        Serial.println("[TURBIDITY] Tabel kalibrasi tidak valid.");
    }

    // 5. KAMERA
    kameraSiap = inisialisasiKamera();

    if (kameraSiap) {

        inisialisasiWebServerKamera();

        Serial.print("[KAMERA] Alamat capture: http://");
        Serial.print(WiFi.localIP());
        Serial.println("/capture");

    } else {

        Serial.println("[KAMERA] Kamera tidak tersedia.");
    }

    Serial.println();
    Serial.println("================================================");
    Serial.println("           RAIDAS SIAP BEROPERASI");
    Serial.println("================================================");

    Serial.println("[SISTEM] Sensor berjalan dengan interval 5 detik.");
    Serial.println("[SISTEM] Menunggu permintaan capture dari backend.");
}

// ============================================================
// 30. LOOP UTAMA
// ============================================================

void loop() {

    // Layani permintaan HTTP kamera terlebih dahulu
    server.handleClient();

    // Pemeriksaan koneksi WiFi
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
    // PEMBACAAN SENSOR
    // ========================================================

    if (sekarang - waktuSensorTerakhir >= INTERVAL_SENSOR) {

        waktuSensorTerakhir = sekarang;

        Serial.println();
        Serial.println("################################################");
        Serial.println("          PEMBACAAN SENSOR RAIDAS");
        Serial.println("################################################");

        // 1. BH1750
        bacaSensorCahaya();

        // 2. Perbarui LED otomatis setelah membaca cahaya
        if (modeLampu == "auto") {
            kontrolLED();
        }

        // 3. Informasi cahaya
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

        // Layani HTTP setelah operasi Firebase
        server.handleClient();

        // 4. AJ-SR04M
        bacaSensorKetinggianAir();

        server.handleClient();

        // 5. Turbidity
        kirimDataTurbidity();

        server.handleClient();

        Serial.println();
        Serial.println("################################################");
        Serial.println("        PEMBACAAN SENSOR SELESAI");
        Serial.println("################################################");
    }

    // Layani HTTP lagi sebelum iterasi berikutnya
    server.handleClient();

    delay(5);
}