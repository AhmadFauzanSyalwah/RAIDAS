
#include <Arduino.h>

// Pin sensor AJ-SR04M
#define TRIG_PIN 14
#define ECHO_PIN 21

// Kecepatan suara (cm/mikrodetik)
#define SOUND_SPEED 0.0343

// Konfigurasi pengukuran RAIDAS
const float JARAK_SENSOR_KE_DASAR = 60.0;
const float TINGGI_MAKSIMUM_AIR = 40.0;

const float JARAK_MINIMUM_SENSOR = 20.0;
const float JARAK_MAKSIMUM_AIR = 60.0;

void setup() {
  Serial.begin(115200);
  delay(2000);

  pinMode(TRIG_PIN, OUTPUT);
  pinMode(ECHO_PIN, INPUT);

  digitalWrite(TRIG_PIN, LOW);

  Serial.println();
  Serial.println("==================================");
  Serial.println("       RAIDAS - WATER LEVEL");
  Serial.println("==================================");
}

void loop() {
  // Mengirim sinyal ultrasonik
  digitalWrite(TRIG_PIN, LOW);
  delayMicroseconds(2);

  digitalWrite(TRIG_PIN, HIGH);
  delayMicroseconds(10);
  digitalWrite(TRIG_PIN, LOW);

  // Membaca pantulan sensor
  unsigned long duration = pulseIn(ECHO_PIN, HIGH, 30000);

  Serial.println();
  Serial.println("---------- HASIL MONITORING ----------");

  if (duration == 0) {
    Serial.println("Status Sensor : GAGAL MEMBACA");
  } 
  else {
    // Menghitung jarak sensor ke permukaan air
    float jarak = duration * SOUND_SPEED / 2.0;

    Serial.print("Jarak Sensor ke Air : ");
    Serial.print(jarak, 2);
    Serial.println(" cm");

    // Memeriksa jarak minimum sensor
    if (jarak < JARAK_MINIMUM_SENSOR) {
      Serial.println("Status Sensor : DI BAWAH BATAS MINIMUM");
    }

    // Memeriksa apakah permukaan berada di luar area pemantauan
    else if (jarak > JARAK_MAKSIMUM_AIR) {
      Serial.println("Status Sensor : DI LUAR AREA PEMANTAUAN");
    }

    else {
      // Menghitung tinggi air
      float tinggiAir = JARAK_SENSOR_KE_DASAR - jarak;

      // Menghitung persentase ketinggian air
      float persentase =
          (tinggiAir / TINGGI_MAKSIMUM_AIR) * 100.0;

      Serial.print("Tinggi Air : ");
      Serial.print(tinggiAir, 2);
      Serial.println(" cm");

      Serial.print("Persentase : ");
      Serial.print(persentase, 1);
      Serial.println(" %");

      // Menentukan status air
      if (persentase <= 30.0) {
        Serial.println("Status Air : NORMAL");
      }
      else if (persentase <= 60.0) {
        Serial.println("Status Air : WASPADA");
      }
      else if (persentase <= 80.0) {
        Serial.println("Status Air : SIAGA");
      }
      else {
        Serial.println("Status Air : BAHAYA");
      }
    }
  }

  Serial.println("--------------------------------------");

  delay(1000);
}
