
#include <Arduino.h>
#include <WiFi.h>
#include <Wire.h>
#include <BH1750.h>
#include "esp_camera.h"
#include "board_config.h"

#include <Firebase_ESP_Client.h>
#include "secrets.h"
#include <addons/TokenHelper.h>

#include <freertos/FreeRTOS.h>
#include <freertos/semphr.h>

// Konfigurasi pin
#define SDA_PIN 1
#define SCL_PIN 2
#define LED_PIN 42

// Ambang cahaya
#define BATAS_CAHAYA 20.0

// Interval pengiriman Firebase
const unsigned long INTERVAL_KIRIM = 5000;
unsigned long waktuTerakhir = 0;

// Objek sensor
BH1750 lightMeter;
SemaphoreHandle_t i2cMutex = nullptr;

// Objek Firebase
FirebaseData fbdo;
FirebaseAuth auth;
FirebaseConfig firebaseConfig;

// Fungsi HTTP server
void startCameraServer();

// Fungsi kontrol pencahayaan
void prepareLightForCapture();
void finishLightForCapture();

// Membaca BH1750 dengan perlindungan mutex
float readLightLevelSafe() {
    if (xSemaphoreTake(i2cMutex, pdMS_TO_TICKS(1000)) != pdTRUE) {
        Serial.println("Gagal mendapatkan akses I2C!");
        return -1;
    }

    float lux = lightMeter.readLightLevel();

    xSemaphoreGive(i2cMutex);

    return lux;
}

// Persiapan LED sebelum kamera mengambil gambar
void prepareLightForCapture() {
    digitalWrite(LED_PIN, LOW);

    float lux = readLightLevelSafe();

    Serial.println("\n--- PEMERIKSAAN CAHAYA SEBELUM CAPTURE ---");

    if (lux < 0) {
        Serial.println("Gagal membaca BH1750!");
        Serial.println("LED tetap mati. Capture dilanjutkan.");
        return;
    }

    Serial.printf("Intensitas cahaya: %.2f lux\n", lux);

    if (lux < BATAS_CAHAYA) {
        digitalWrite(LED_PIN, HIGH);

        Serial.println("Kondisi: GELAP");
        Serial.println("LED GPIO42: MENYALA");

        // Tunggu pencahayaan sebelum mengambil gambar
        delay(1500);
    } else {
        digitalWrite(LED_PIN, LOW);

        Serial.println("Kondisi: TERANG");
        Serial.println("LED GPIO42: MATI");
    }
}

// Mematikan LED setelah kamera mengambil gambar
void finishLightForCapture() {
    digitalWrite(LED_PIN, LOW);
    Serial.println("LED GPIO42: MATI");
}

void setup() {
    Serial.begin(115200);
    Serial.setDebugOutput(true);
    delay(2000);

    Serial.println();
    Serial.println("================================");
    Serial.println("       RAIDAS INTEGRATED");
    Serial.println("================================");

    // Inisialisasi LED
    pinMode(LED_PIN, OUTPUT);
    digitalWrite(LED_PIN, LOW);

    // Inisialisasi I2C
    Wire.begin(SDA_PIN, SCL_PIN);

    i2cMutex = xSemaphoreCreateMutex();

    if (i2cMutex == nullptr) {
        Serial.println("Gagal membuat I2C mutex!");
        while (true) delay(1000);
    }

    // Inisialisasi BH1750
    if (!lightMeter.begin(BH1750::CONTINUOUS_HIGH_RES_MODE)) {
        Serial.println("Gagal menginisialisasi BH1750!");
        while (true) delay(1000);
    }

    Serial.println("BH1750 berhasil diinisialisasi!");

    // Konfigurasi kamera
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
    cameraConfig.frame_size = FRAMESIZE_QVGA;
    cameraConfig.jpeg_quality = 12;

    if (psramFound()) {
        cameraConfig.fb_location = CAMERA_FB_IN_PSRAM;
        cameraConfig.fb_count = 2;
        cameraConfig.grab_mode = CAMERA_GRAB_LATEST;
    } else {
        cameraConfig.fb_location = CAMERA_FB_IN_DRAM;
        cameraConfig.fb_count = 1;
        cameraConfig.grab_mode = CAMERA_GRAB_WHEN_EMPTY;
    }

    // Inisialisasi kamera
    esp_err_t err = esp_camera_init(&cameraConfig);

    if (err != ESP_OK) {
        Serial.printf("Camera init failed: 0x%x\n", err);

        while (true) delay(1000);
    }

    Serial.println("Kamera berhasil diinisialisasi!");

    // Pengaturan sensor OV3660
    sensor_t *sensor = esp_camera_sensor_get();

    if (sensor->id.PID == OV3660_PID) {
        sensor->set_vflip(sensor, 1);
        sensor->set_brightness(sensor, 1);
        sensor->set_saturation(sensor, -2);
    }

    // Koneksi Wi-Fi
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

    // Inisialisasi Firebase
    firebaseConfig.api_key = API_KEY;
    firebaseConfig.database_url = DATABASE_URL;

    auth.user.email = USER_EMAIL;
    auth.user.password = USER_PASSWORD;

    firebaseConfig.token_status_callback = tokenStatusCallback;

    Firebase.begin(&firebaseConfig, &auth);
    Firebase.reconnectWiFi(true);

    Serial.println("Firebase diinisialisasi!");

    // Jalankan HTTP camera server
    startCameraServer();

    Serial.println("Camera server started!");
    Serial.println("Endpoint capture: /capture");

    Serial.println("\nRAIDAS siap beroperasi!");
}

void loop() {
    if (millis() - waktuTerakhir >= INTERVAL_KIRIM) {
        waktuTerakhir = millis();

        float lux = readLightLevelSafe();

        if (lux < 0) {
            Serial.println("Gagal membaca sensor BH1750!");
            return;
        }

        String statusCahaya =
            (lux < BATAS_CAHAYA) ? "GELAP" : "TERANG";

        // LED hanya aktif ketika ada permintaan capture
        String statusLampu =
            (digitalRead(LED_PIN) == HIGH) ? "MENYALA" : "MATI";

        Serial.println("\n--- DATA PENCAHAYAAN ---");
        Serial.printf("Intensitas: %.2f lux\n", lux);
        Serial.printf("Status cahaya: %s\n", statusCahaya.c_str());
        Serial.printf("Status lampu: %s\n", statusLampu.c_str());

        if (Firebase.ready()) {
            FirebaseJson json;

            json.set("intensitas_cahaya", lux);
            json.set("status_cahaya", statusCahaya);
            json.set("status_lampu", statusLampu);

            if (Firebase.RTDB.setJSON(
                    &fbdo,
                    "/RAIDAS/pencahayaan",
                    &json
                )) {
                Serial.println("Berhasil mengirim data ke Firebase!");
            } else {
                Serial.println("Gagal mengirim data:");
                Serial.println(fbdo.errorReason());
            }
        } else {
            Serial.println("Firebase belum siap!");
        }
    }
}
