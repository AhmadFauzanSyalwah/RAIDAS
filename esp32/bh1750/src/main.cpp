
#include <Arduino.h>
#include <Wire.h>
#include <BH1750.h>

#define SDA_PIN 1
#define SCL_PIN 2

BH1750 lightMeter;

void setup() {
  Serial.begin(115200);
  delay(2000);

  Serial.println();
  Serial.println("================================");
  Serial.println("       TEST SENSOR BH1750");
  Serial.println("================================");

  Wire.begin(SDA_PIN, SCL_PIN);
  Wire.setClock(100000);
  Wire.setTimeOut(50);

  delay(100);

  if (lightMeter.begin(BH1750::CONTINUOUS_HIGH_RES_MODE)) {
    Serial.println("BH1750: TERDETEKSI");
  } else {
    Serial.println("BH1750: TIDAK TERDETEKSI");
    while (true) {
      delay(1000);
    }
  }

  Serial.println("Pengujian dimulai...");
}

void loop() {
  float lux = lightMeter.readLightLevel();

  if (lux >= 0) {
    Serial.print("Intensitas Cahaya: ");
    Serial.print(lux);
    Serial.println(" lux");
  } else {
    Serial.println("Gagal membaca sensor");
  }

  delay(1333);
}
